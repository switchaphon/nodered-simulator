#!/bin/bash

# FIFO Queue Processing - Automated Test Suite
# Version: 1.0
# Date: 2025-11-23
# Tests FIFO queue processing for WATER_PUMP, TRASH_SCREEN, and TRASH_CONVEYOR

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
STATION_CODE="$STATION"
NODERED_DIR="/Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator"
RESULTS_FILE="/tmp/fifo-test-results-$(date +%s).log"

# Device serials
PUMP_SERIAL="STATION888-001-WATERPUMP"
SCREEN_SERIAL="STATION888-002-TRASHSCREEN"
CONVEYOR_SERIAL="STATION888-003-TRASHCONVEYOR"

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

# Wait for command to reach final status (SUCCESS, ERROR, etc.)
wait_for_final_ack() {
    local cmd_id="$1"
    local timeout_sec="${2:-30}"
    local capture_file="$3"

    local elapsed=0
    while [ $elapsed -lt $timeout_sec ]; do
        sleep 1
        elapsed=$((elapsed + 1))

        # Check if any final status is present
        if grep -qE "\"id\":\"$cmd_id\"" "$capture_file" && \
           grep -qE "\"id\":\"$cmd_id\".*\"status_command\":(\"SUCCESS\"|\"ERROR\"|\"TIMEOUT\"|\"INTERRUPT\"|\"DISCARDED\")" "$capture_file"; then
            log_success "$cmd_id reached final status"
            return 0
        fi
    done

    log_warning "$cmd_id did not reach final status within ${timeout_sec}s"
    return 1
}

# Reset flow context for next test
reset_flow_context() {
    log_info "Resetting flow context..."
    sleep 3  # Wait for previous timers to complete
}

# Send MQTT command for WATER_PUMP
send_pump_command() {
    local cmd_id="$1"
    local switch_on="$2"

    local timestamp=$(date +%s)000
    local payload='[{
        "id":"'"$cmd_id"'",
        "status":"CREATED",
        "serial":"'"$PUMP_SERIAL"'",
        "stationCode":"'"$STATION_CODE"'",
        "measurement":"WATER_PUMP",
        "switch_on":'"$switch_on"',
        "timestamp":'"$timestamp"'
    }]'

    mosquitto_pub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_command/$STATION/water_pump" \
        -m "$payload"
}

# Send MQTT command for TRASH_SCREEN
send_screen_command() {
    local cmd_id="$1"
    local screen_on="$2"

    local timestamp=$(date +%s)000
    local payload='[{
        "id":"'"$cmd_id"'",
        "status":"CREATED",
        "serial":"'"$SCREEN_SERIAL"'",
        "stationCode":"'"$STATION_CODE"'",
        "measurement":"TRASH_SCREEN",
        "trash_screen_on":'"$screen_on"',
        "timestamp":'"$timestamp"'
    }]'

    mosquitto_pub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_command/$STATION/trash_screen" \
        -m "$payload"
}

# Send MQTT command for TRASH_CONVEYOR
send_conveyor_command() {
    local cmd_id="$1"
    local conveyor_on="$2"

    local timestamp=$(date +%s)000
    local payload='[{
        "id":"'"$cmd_id"'",
        "status":"CREATED",
        "serial":"'"$CONVEYOR_SERIAL"'",
        "stationCode":"'"$STATION_CODE"'",
        "measurement":"TRASH_CONVEYOR",
        "trash_conveyor_on":'"$conveyor_on"',
        "timestamp":'"$timestamp"'
    }]'

    mosquitto_pub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_command/$STATION/trash_conveyor" \
        -m "$payload"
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

test_pump_fifo() {
    echo ""
    log_info "========================================="
    log_info "Test 1: WATER_PUMP - FIFO Queue"
    log_info "========================================="

    local capture_file="/tmp/test_pump_fifo.log"
    rm -f "$capture_file"
    touch "$capture_file"

    # Start MQTT capture
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2

    # Send first command (turn ON)
    log_info "Sending Cmd1 (pump ON)..."
    send_pump_command "pump-cmd-001" 1

    # Immediately send second command (should be rejected)
    sleep 0.5
    log_info "Sending Cmd2 (pump OFF - should be REJECTED)..."
    send_pump_command "pump-cmd-002" 0

    # Wait for second command to be rejected
    log_info "Waiting for Cmd2 rejection..."
    wait_for_final_ack "pump-cmd-002" 10 "$capture_file"

    # Wait for first command to complete
    log_info "Waiting for Cmd1 to complete..."
    wait_for_final_ack "pump-cmd-001" 45 "$capture_file"

    sleep 1
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "pump-cmd-002" "ERROR"; then
        log_success "✓ Cmd2 rejected with ERROR"
    else
        log_error "✗ Cmd2 was not rejected"
        test_passed=false
    fi

    if grep -q "Device is busy with command pump-cmd-001" "$capture_file"; then
        log_success "✓ Error message contains 'Device is busy with command pump-cmd-001'"
    else
        log_error "✗ Error message missing or incorrect"
        test_passed=false
    fi

    if check_status "$capture_file" "pump-cmd-001" "SUCCESS" || check_status "$capture_file" "pump-cmd-001" "ERROR"; then
        log_success "✓ Cmd1 completed with final status"
    else
        log_error "✗ Cmd1 did not complete"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "WATER_PUMP FIFO Queue" "$test_passed"
    reset_flow_context
}

test_screen_fifo() {
    echo ""
    log_info "========================================="
    log_info "Test 2: TRASH_SCREEN - FIFO Queue"
    log_info "========================================="

    local capture_file="/tmp/test_screen_fifo.log"
    rm -f "$capture_file"
    touch "$capture_file"

    # Start MQTT capture
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2

    # Send first command (move UP)
    log_info "Sending Cmd1 (screen UP)..."
    send_screen_command "screen-cmd-001" 1

    # Immediately send second command (should be rejected)
    sleep 0.5
    log_info "Sending Cmd2 (screen DOWN - should be REJECTED)..."
    send_screen_command "screen-cmd-002" 2

    # Wait for second command to be rejected
    log_info "Waiting for Cmd2 rejection..."
    wait_for_final_ack "screen-cmd-002" 10 "$capture_file"

    # Wait for first command to complete
    log_info "Waiting for Cmd1 to complete..."
    wait_for_final_ack "screen-cmd-001" 45 "$capture_file"

    sleep 1
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "screen-cmd-002" "ERROR"; then
        log_success "✓ Cmd2 rejected with ERROR"
    else
        log_error "✗ Cmd2 was not rejected"
        test_passed=false
    fi

    if grep -q "Device is busy with command screen-cmd-001" "$capture_file"; then
        log_success "✓ Error message contains 'Device is busy with command screen-cmd-001'"
    else
        log_error "✗ Error message missing or incorrect"
        test_passed=false
    fi

    if check_status "$capture_file" "screen-cmd-001" "SUCCESS" || check_status "$capture_file" "screen-cmd-001" "ERROR"; then
        log_success "✓ Cmd1 completed with final status"
    else
        log_error "✗ Cmd1 did not complete"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "TRASH_SCREEN FIFO Queue" "$test_passed"
    reset_flow_context
}

test_conveyor_fifo() {
    echo ""
    log_info "========================================="
    log_info "Test 3: TRASH_CONVEYOR - FIFO Queue"
    log_info "========================================="

    local capture_file="/tmp/test_conveyor_fifo.log"
    rm -f "$capture_file"
    touch "$capture_file"

    # Start MQTT capture
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2

    # Send first command (move RIGHT)
    log_info "Sending Cmd1 (conveyor RIGHT)..."
    send_conveyor_command "conveyor-cmd-001" 1

    # Immediately send second command (should be rejected)
    sleep 0.5
    log_info "Sending Cmd2 (conveyor LEFT - should be REJECTED)..."
    send_conveyor_command "conveyor-cmd-002" 2

    # Wait for second command to be rejected
    log_info "Waiting for Cmd2 rejection..."
    wait_for_final_ack "conveyor-cmd-002" 10 "$capture_file"

    # Wait for first command to complete
    log_info "Waiting for Cmd1 to complete..."
    wait_for_final_ack "conveyor-cmd-001" 45 "$capture_file"

    sleep 1
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "conveyor-cmd-002" "ERROR"; then
        log_success "✓ Cmd2 rejected with ERROR"
    else
        log_error "✗ Cmd2 was not rejected"
        test_passed=false
    fi

    if grep -q "Device is busy with command conveyor-cmd-001" "$capture_file"; then
        log_success "✓ Error message contains 'Device is busy with command conveyor-cmd-001'"
    else
        log_error "✗ Error message missing or incorrect"
        test_passed=false
    fi

    if check_status "$capture_file" "conveyor-cmd-001" "SUCCESS" || check_status "$capture_file" "conveyor-cmd-001" "ERROR"; then
        log_success "✓ Cmd1 completed with final status"
    else
        log_error "✗ Cmd1 did not complete"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "TRASH_CONVEYOR FIFO Queue" "$test_passed"
    reset_flow_context
}

test_sequential_commands() {
    echo ""
    log_info "================================================"
    log_info "Test 4: Sequential Commands (After Completion)"
    log_info "================================================"

    local capture_file="/tmp/test_sequential.log"
    rm -f "$capture_file"
    touch "$capture_file"

    # Start MQTT capture
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2

    # Send first command
    log_info "Sending Cmd1 (pump ON)..."
    send_pump_command "seq-cmd-001" 1

    # Wait for completion
    log_info "Waiting for Cmd1 to complete..."
    wait_for_final_ack "seq-cmd-001" 45 "$capture_file"

    # Now send second command (should succeed)
    log_info "Sending Cmd2 (pump OFF - should SUCCEED)..."
    send_pump_command "seq-cmd-002" 0

    # Wait for second command
    log_info "Waiting for Cmd2 to complete..."
    wait_for_final_ack "seq-cmd-002" 45 "$capture_file"

    sleep 1
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "seq-cmd-001" "SUCCESS" || check_status "$capture_file" "seq-cmd-001" "ERROR"; then
        log_success "✓ Cmd1 completed"
    else
        log_error "✗ Cmd1 did not complete"
        test_passed=false
    fi

    if check_status "$capture_file" "seq-cmd-002" "SUCCESS" || check_status "$capture_file" "seq-cmd-002" "ERROR"; then
        log_success "✓ Cmd2 completed (not rejected)"
    else
        log_error "✗ Cmd2 did not complete"
        test_passed=false
    fi

    # Cmd2 should NOT have "Device is busy" error
    if ! grep -q "Device is busy.*seq-cmd-002" "$capture_file"; then
        log_success "✓ Cmd2 was not rejected (no busy error)"
    else
        log_error "✗ Cmd2 was incorrectly rejected"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Sequential Commands (No Rejection)" "$test_passed"
    reset_flow_context
}

test_different_devices() {
    echo ""
    log_info "================================================="
    log_info "Test 5: Concurrent Commands - Different Devices"
    log_info "================================================="

    local capture_file="/tmp/test_different_devices.log"
    rm -f "$capture_file"
    touch "$capture_file"

    # Start MQTT capture
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2

    # Send commands to different devices simultaneously
    log_info "Sending Cmd1 to PUMP..."
    send_pump_command "diff-pump-001" 1

    sleep 0.5

    log_info "Sending Cmd2 to SCREEN..."
    send_screen_command "diff-screen-001" 1

    sleep 0.5

    log_info "Sending Cmd3 to CONVEYOR..."
    send_conveyor_command "diff-conveyor-001" 1

    # Wait for all to complete
    log_info "Waiting for all commands to complete..."
    wait_for_final_ack "diff-pump-001" 45 "$capture_file"
    wait_for_final_ack "diff-screen-001" 45 "$capture_file"
    wait_for_final_ack "diff-conveyor-001" 45 "$capture_file"

    sleep 1
    kill $sub_pid 2>/dev/null || true

    # Verify results - ALL should succeed (different devices)
    local test_passed=true

    if check_status "$capture_file" "diff-pump-001" "SUCCESS" || check_status "$capture_file" "diff-pump-001" "ERROR"; then
        log_success "✓ PUMP command completed"
    else
        log_error "✗ PUMP command did not complete"
        test_passed=false
    fi

    if check_status "$capture_file" "diff-screen-001" "SUCCESS" || check_status "$capture_file" "diff-screen-001" "ERROR"; then
        log_success "✓ SCREEN command completed"
    else
        log_error "✗ SCREEN command did not complete"
        test_passed=false
    fi

    if check_status "$capture_file" "diff-conveyor-001" "SUCCESS" || check_status "$capture_file" "diff-conveyor-001" "ERROR"; then
        log_success "✓ CONVEYOR command completed"
    else
        log_error "✗ CONVEYOR command did not complete"
        test_passed=false
    fi

    # None should have "Device is busy" error
    if ! grep -q "Device is busy" "$capture_file"; then
        log_success "✓ No commands were rejected (different devices)"
    else
        log_error "✗ Some command was incorrectly rejected"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Different Devices (No Rejection)" "$test_passed"
    reset_flow_context
}

test_triple_concurrent() {
    echo ""
    log_info "=================================================="
    log_info "Test 6: Triple Concurrent Commands - Same Device"
    log_info "=================================================="

    local capture_file="/tmp/test_triple.log"
    rm -f "$capture_file"
    touch "$capture_file"

    # Start MQTT capture
    mosquitto_sub -h "$MQTT_HOST" -p "$MQTT_PORT" \
        -t "data_ack/$STATION/#" -v > "$capture_file" 2>&1 &
    local sub_pid=$!
    sleep 2

    # Send three commands rapidly to same device
    log_info "Sending Cmd1 (pump ON)..."
    send_pump_command "triple-cmd-001" 1

    sleep 0.3
    log_info "Sending Cmd2 (pump OFF - should be REJECTED)..."
    send_pump_command "triple-cmd-002" 0

    sleep 0.3
    log_info "Sending Cmd3 (pump ON - should be REJECTED)..."
    send_pump_command "triple-cmd-003" 1

    # Wait for rejections
    log_info "Waiting for Cmd2 and Cmd3 rejections..."
    wait_for_final_ack "triple-cmd-002" 10 "$capture_file"
    wait_for_final_ack "triple-cmd-003" 10 "$capture_file"

    # Wait for first command to complete
    log_info "Waiting for Cmd1 to complete..."
    wait_for_final_ack "triple-cmd-001" 45 "$capture_file"

    sleep 1
    kill $sub_pid 2>/dev/null || true

    # Verify results
    local test_passed=true

    if check_status "$capture_file" "triple-cmd-001" "SUCCESS" || check_status "$capture_file" "triple-cmd-001" "ERROR"; then
        log_success "✓ Cmd1 completed"
    else
        log_error "✗ Cmd1 did not complete"
        test_passed=false
    fi

    if check_status "$capture_file" "triple-cmd-002" "ERROR"; then
        log_success "✓ Cmd2 rejected with ERROR"
    else
        log_error "✗ Cmd2 was not rejected"
        test_passed=false
    fi

    if check_status "$capture_file" "triple-cmd-003" "ERROR"; then
        log_success "✓ Cmd3 rejected with ERROR"
    else
        log_error "✗ Cmd3 was not rejected"
        test_passed=false
    fi

    # Count "Device is busy" errors (should be 2)
    local busy_count=$(grep -c "Device is busy with command triple-cmd-001" "$capture_file" || echo "0")
    if [ "$busy_count" -eq 2 ]; then
        log_success "✓ Both Cmd2 and Cmd3 received 'Device is busy' error"
    else
        log_error "✗ Expected 2 'Device is busy' errors, got $busy_count"
        test_passed=false
    fi

    cat "$capture_file" >> "$RESULTS_FILE"
    record_result "Triple Concurrent (FIFO)" "$test_passed"
    reset_flow_context
}

# ============================================
# MAIN EXECUTION
# ============================================

main() {
    echo ""
    log_info "========================================="
    log_info "FIFO Queue - Automated Test Suite"
    log_info "========================================="
    echo ""

    # Initialize results file
    echo "Test Results - $(date)" > "$RESULTS_FILE"
    echo "========================================" >> "$RESULTS_FILE"

    # Check Node-RED
    if ! check_nodered; then
        log_warning "Node-RED is not running. Start it manually and re-run tests."
        log_info "To start: node-red --userDir $NODERED_DIR"
        exit 1
    fi

    # Run test scenarios
    test_pump_fifo
    test_screen_fifo
    test_conveyor_fifo
    test_sequential_commands
    test_different_devices
    test_triple_concurrent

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
