#!/bin/bash

# Water Gate Abort Feature - Automated Test Suite
# Version: 1.0
# Date: 2025-11-22

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
MQTT_HOST="dev.rpro.digitalsmart.city"
MQTT_PORT="1883"
STATION="station888"
SERIAL="STATION888-001-WATERGATE"
STATION_CODE="'"$STATION"'"
NODERED_DIR="/Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator"
RESULTS_FILE="/tmp/abort-test-results-$(date +%s).log"

# Test counters
TESTS_PASSED=0
TESTS_FAILED=0
TESTS_TOTAL=0

# Logging functions
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[PASS]${NC} $1"
}

log_error() {
    echo -e "${RED}[FAIL]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

# Check if Node-RED is running
check_nodered() {
    if pgrep -f "node-red" > /dev/null; then
        log_info "Node-RED is already running"
        return 0
    else
        log_warning "Node-RED is not running"
        return 1
    fi
}

# Start Node-RED
start_nodered() {
    log_info "Starting Node-RED in background..."
    cd "$NODERED_DIR"
    nohup node-red --userDir . > /tmp/nodered-test.log 2>&1 &
    NODERED_PID=$!

    log_info "Waiting for Node-RED to start (PID: $NODERED_PID)..."
    sleep 10

    if pgrep -f "node-red.*$NODERED_DIR" > /dev/null; then
        log_success "Node-RED started successfully"
        return 0
    else
        log_error "Failed to start Node-RED"
        return 1
    fi
}

# Stop Node-RED (cleanup)
stop_nodered() {
    log_info "Stopping Node-RED..."
    pkill -f "node-red.*$NODERED_DIR" || true
    sleep 2
}

# Wait for command to reach final status (instead of blind sleep)
wait_for_final_ack() {
    local cmd_id="$1"
    local timeout_sec="${2:-30}"
    local capture_file="$3"

    local elapsed=0
    while [ $elapsed -lt $timeout_sec ]; do
        sleep 1
        elapsed=$((elapsed + 1))

        # Check if any final status is present (SUCCESS, ERROR, ABORT, TIMEOUT, INTERRUPT, DISCARDED)
        if grep -qE "\"id\":\"$cmd_id\"" "$capture_file" && \
           grep -qE "\"id\":\"$cmd_id\".*\"status_command\":(\"SUCCESS\"|\"ERROR\"|\"ABORT\"|\"TIMEOUT\"|\"INTERRUPT\"|\"DISCARDED\")" "$capture_file"; then
            log_success "$cmd_id reached final status"
            return 0
        fi
    done

    log_warning "$cmd_id did not reach final status within ${timeout_sec}s"
    # Show what messages we DID receive for this command
    if grep -q "\"id\":\"$cmd_id\"" "$capture_file"; then
        log_info "Messages received for $cmd_id:"
        grep "\"id\":\"$cmd_id\"" "$capture_file" | head -3 | while read line; do
            log_info "  $line"
        done
    else
        log_warning "No messages at all received for $cmd_id"
    fi
    return 1
}

# Reset flow context for next test (clean gate state)
reset_flow_context() {
    log_info "Resetting flow context for $SERIAL..."

    # Note: This would require a dedicated reset endpoint in Node-RED
    # For now, we just wait to let previous timers complete
    sleep 2
}

# Send MQTT command (Node-RED expects array format with timestamp)
send_command() {
    local cmd_id="$1"
    local payload="$2"

    # Add timestamp to payload (insert before closing brace)
    local timestamp=$(date +%s)000  # milliseconds
    if [[ ! "$payload" =~ "timestamp" ]]; then
        payload=$(echo "$payload" | sed "s/}$/,\"timestamp\":$timestamp}/")
    fi

    # Wrap payload in array brackets if not already wrapped
    if [[ ! "$payload" =~ ^\[.*\]$ ]]; then
        payload="[$payload]"
    fi

    mosquitto_pub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_command/$STATION/water_gate" \
        -m "$payload"
}

# Subscribe to MQTT and capture messages
capture_mqtt() {
    local duration="$1"
    local output_file="$2"

    timeout "$duration" mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$output_file" 2>&1 || true
}

# Check if message contains expected status
check_status() {
    local file="$1"
    local cmd_id="$2"
    local expected_status="$3"

    if grep -q "\"id\":\"$cmd_id\"" "$file" && grep -q "\"status_command\":\"$expected_status\"" "$file"; then
        return 0
    else
        return 1
    fi
}

# Wait for specific ACK status
wait_for_ack() {
    local cmd_id="$1"
    local expected_status="$2"
    local timeout_sec="$3"
    local capture_file="/tmp/mqtt_capture_${cmd_id}.log"

    log_info "Waiting for $cmd_id to receive $expected_status (timeout: ${timeout_sec}s)..."

    # Start capturing in background
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!

    # Wait and check periodically
    local elapsed=0
    while [ $elapsed -lt $timeout_sec ]; do
        sleep 1
        elapsed=$((elapsed + 1))

        if check_status "$capture_file" "$cmd_id" "$expected_status"; then
            kill $sub_pid 2>/dev/null || true
            log_success "$cmd_id received $expected_status"
            return 0
        fi
    done

    kill $sub_pid 2>/dev/null || true
    log_error "$cmd_id did not receive $expected_status within ${timeout_sec}s"
    cat "$capture_file" >> "$RESULTS_FILE"
    return 1
}

# Test result tracking
record_result() {
    local test_name="$1"
    local passed="$2"

    TESTS_TOTAL=$((TESTS_TOTAL + 1))

    if [ "$passed" = "true" ]; then
        TESTS_PASSED=$((TESTS_PASSED + 1))
        log_success "Test $TESTS_TOTAL: $test_name - PASSED"
        echo "PASS: $test_name" >> "$RESULTS_FILE"
    else
        TESTS_FAILED=$((TESTS_FAILED + 1))
        log_error "Test $TESTS_TOTAL: $test_name - FAILED"
        echo "FAIL: $test_name" >> "$RESULTS_FILE"
    fi
}

# ============================================
# TEST SCENARIOS
# ============================================

test_scenario_a() {
    echo ""
    log_info "========================================="
    log_info "Test A: Successful Abort During Movement"
    log_info "========================================="

    # Start MQTT capture BEFORE sending commands
    local capture_file="/tmp/test_a_capture.log"
    rm -f "$capture_file"
    touch "$capture_file"

    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2  # Wait for subscription to be ready

    # Step 1: Send normal command
    log_info "Sending normal command to move gate to 100cm..."
    send_command "test-cmd-001" '{
        "id":"test-cmd-001",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "target_door_level":100
    }'

    # Step 2: Wait for gate to start moving (shorter wait to catch it mid-movement)
    log_info "Waiting 5 seconds for gate to start moving..."
    sleep 5

    # Step 3: Send abort command
    log_info "Sending abort command..."
    send_command "test-abort-001" '{
        "id":"test-abort-001",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "is_abort":1
    }'

    # Step 4: Wait for commands to complete (smart wait instead of blind sleep)
    log_info "Waiting for abort command to complete..."
    wait_for_final_ack "test-abort-001" 45 "$capture_file"

    log_info "Waiting for original command to complete..."
    wait_for_final_ack "test-cmd-001" 45 "$capture_file"

    sleep 1  # Allow last messages to be written

    # Stop capture
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "test-abort-001" "SUCCESS"; then
        log_success "✓ Abort command returned SUCCESS"
    else
        log_error "✗ Abort command did not return SUCCESS"
        test_passed=false
    fi

    if check_status "$capture_file" "test-cmd-001" "ABORT"; then
        log_success "✓ Original command returned ABORT"
    else
        log_error "✗ Original command did not return ABORT"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Scenario A - Successful Abort" "$test_passed"

    # Cleanup: reset state before next test
    reset_flow_context
}

test_scenario_b() {
    echo ""
    log_info "========================================"
    log_info "Test B: Abort Failed (Gate Idle)"
    log_info "========================================"

    # Start MQTT capture BEFORE sending commands
    local capture_file="/tmp/test_b_capture.log"
    rm -f "$capture_file"
    touch "$capture_file"

    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2  # Wait for subscription to be ready

    # Send abort when gate is idle
    log_info "Sending abort command (gate should be idle)..."
    send_command "test-abort-002" '{
        "id":"test-abort-002",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "is_abort":1
    }'

    # Wait for response
    log_info "Waiting for abort command to complete..."
    wait_for_final_ack "test-abort-002" 30 "$capture_file"

    sleep 1  # Allow last messages to be written

    # Stop capture
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "test-abort-002" "ERROR"; then
        log_success "✓ Abort command returned ERROR (gate not moving)"
    else
        log_error "✗ Abort command did not return ERROR"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Scenario B - Abort Failed (Idle)" "$test_passed"

    # Cleanup: reset state before next test
    reset_flow_context
}

test_scenario_c() {
    echo ""
    log_info "================================================"
    log_info "Test C: Abort Too Late (Command Completed)"
    log_info "================================================"

    # Start MQTT capture BEFORE sending commands
    local capture_file="/tmp/test_c_capture.log"
    rm -f "$capture_file"
    touch "$capture_file"

    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2  # Wait for subscription to be ready

    # Send short command (2cm)
    log_info "Sending command to move gate 2cm..."
    send_command "test-cmd-003" '{
        "id":"test-cmd-003",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "target_door_level":2
    }'

    # Wait for original command to complete
    log_info "Waiting for original command to complete..."
    wait_for_final_ack "test-cmd-003" 45 "$capture_file"

    # Now send abort (should be too late)
    log_info "Sending abort command (should be too late)..."
    send_command "test-abort-003" '{
        "id":"test-abort-003",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "is_abort":1
    }'

    log_info "Waiting for abort command to complete..."
    wait_for_final_ack "test-abort-003" 45 "$capture_file"

    sleep 1  # Allow last messages to be written

    # Stop capture
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "test-cmd-003" "SUCCESS"; then
        log_success "✓ Normal command returned SUCCESS"
    else
        log_error "✗ Normal command did not return SUCCESS"
        test_passed=false
    fi

    if check_status "$capture_file" "test-abort-003" "ERROR"; then
        log_success "✓ Abort command returned ERROR (too late)"
    else
        log_error "✗ Abort command did not return ERROR"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Scenario C - Abort Too Late" "$test_passed"

    # Cleanup: reset state before next test
    reset_flow_context
}

test_scenario_d() {
    echo ""
    log_info "============================================"
    log_info "Test D: Concurrent Commands (FIFO)"
    log_info "============================================"

    # Start MQTT capture BEFORE sending commands
    local capture_file="/tmp/test_d_capture.log"
    rm -f "$capture_file"
    touch "$capture_file"

    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2  # Wait for subscription to be ready

    # Send Cmd1
    log_info "Sending Cmd1 (move to 100cm)..."
    send_command "test-cmd-004" '{
        "id":"test-cmd-004",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "target_door_level":100
    }'

    # Immediately send Cmd2 (should be rejected)
    sleep 0.5
    log_info "Sending Cmd2 (move to 50cm - should be rejected)..."
    send_command "test-cmd-005" '{
        "id":"test-cmd-005",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "target_door_level":50
    }'

    # Wait for Cmd2 to be rejected (should be immediate)
    log_info "Waiting for Cmd2 to be rejected..."
    wait_for_final_ack "test-cmd-005" 5 "$capture_file"

    # Wait for Cmd1 to complete
    log_info "Waiting for Cmd1 to complete..."
    wait_for_final_ack "test-cmd-004" 45 "$capture_file"

    sleep 1  # Allow last messages to be written

    # Stop capture
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "test-cmd-005" "ERROR"; then
        log_success "✓ Cmd2 rejected with ERROR (device busy)"
    else
        log_error "✗ Cmd2 was not rejected"
        test_passed=false
    fi

    if grep -q "Device is busy" "$capture_file"; then
        log_success "✓ Error message contains 'Device is busy'"
    else
        log_error "✗ Error message does not mention device busy"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Scenario D - FIFO Busy Check" "$test_passed"

    # Cleanup: reset state before next test
    reset_flow_context
}

test_scenario_e() {
    echo ""
    log_info "============================================"
    log_info "Test E: Duplicate Commands (Same ID)"
    log_info "============================================"

    # Start MQTT capture BEFORE sending commands
    local capture_file="/tmp/test_e_capture.log"
    rm -f "$capture_file"
    touch "$capture_file"

    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2  # Wait for subscription to be ready

    # Send Cmd1
    log_info "Sending Cmd1 (test-cmd-006)..."
    send_command "test-cmd-006" '{
        "id":"test-cmd-006",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "target_door_level":50
    }'

    # Immediately send duplicate
    sleep 0.5
    log_info "Sending duplicate (test-cmd-006 again - should be ignored)..."
    send_command "test-cmd-006" '{
        "id":"test-cmd-006",
        "status":"CREATED",
        "serial":"'"$SERIAL"'",
        "stationCode":"'"$STATION"'",
        "measurement":"WATER_GATE",
        "target_door_level":50
    }'

    # Wait for original command to complete
    log_info "Waiting for original command to complete..."
    wait_for_final_ack "test-cmd-006" 45 "$capture_file"

    sleep 1  # Allow last messages to be written

    # Stop capture
    kill $sub_pid 2>/dev/null || true

    # Verify results - count ACKs for test-cmd-006
    local ack_count=$(grep -c "\"id\":\"test-cmd-006\"" "$capture_file" || echo "0")
    local test_passed=true

    # Should have multiple ACKs for first execution (KEEPALIVE, INITIATED, etc.)
    # But NOT doubled (no ACKs for duplicate)
    if [ "$ack_count" -lt 20 ]; then
        log_success "✓ Duplicate was silently ignored (ACK count: $ack_count, not doubled)"
    else
        log_error "✗ Duplicate may have been processed (ACK count: $ack_count)"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Scenario E - Duplicate Detection" "$test_passed"

    # Cleanup: reset state (though this is the last test)
    reset_flow_context
}

# ============================================
# MAIN EXECUTION
# ============================================

main() {
    echo ""
    log_info "========================================="
    log_info "Water Gate Abort - Automated Test Suite"
    log_info "========================================="
    echo ""

    # Initialize results file
    echo "Test Results - $(date)" > "$RESULTS_FILE"
    echo "========================================" >> "$RESULTS_FILE"

    # Check/Start Node-RED
    if ! check_nodered; then
        log_warning "Node-RED is not running. Start it manually and re-run tests."
        log_info "To start: node-red --userDir $NODERED_DIR"
        exit 1
    fi

    # Run test scenarios
    test_scenario_a
    test_scenario_b
    test_scenario_c
    test_scenario_d
    test_scenario_e

    # Summary
    echo ""
    log_info "========================================="
    log_info "TEST SUMMARY"
    log_info "========================================="
    log_info "Total Tests: $TESTS_TOTAL"
    log_success "Passed: $TESTS_PASSED"
    log_error "Failed: $TESTS_FAILED"
    echo ""

    if [ $TESTS_FAILED -eq 0 ]; then
        log_success "All tests PASSED! ✓"
        log_info "Results saved to: $RESULTS_FILE"
        exit 0
    else
        log_error "Some tests FAILED!"
        log_info "Results saved to: $RESULTS_FILE"
        exit 1
    fi
}

# Run main
main
