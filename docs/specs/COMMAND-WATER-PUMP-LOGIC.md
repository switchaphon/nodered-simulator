# Command WATER_PUMP - Logic & Scenarios Documentation

**Version:** v4.5-EXPLICIT-ERROR2-MODE-2025-11-05
**Node ID:** 1f42d26df5a01e57
**File:** [functions/command-water-pump.js](functions/command-water-pump.js)

---

## Overview

The Command WATER_PUMP function simulates a realistic water pump control system with various operation modes, error handling, and acknowledgment patterns. It processes commands to turn water pumps ON/OFF and responds with a sequence of acknowledgment messages over time.

---

## Core Concepts

### 1. **Execution Flow Context**
- **Context Prefix:** `prev_{serial}` (e.g., `prev_STATION888-001-WATERPUMP`)
- **Execution ID:** `{msg.payload.id}_{timestamp}` for tracking individual command executions
- **Timing:** Uses `setTimeout` for realistic 3-second intervals between messages

### 2. **Key Flow Variables**

| Variable | Type | Purpose |
|----------|------|---------|
| `{ctxPrefix}_MODE` | String | Operating mode (NORMAL, ERROR1, **ERROR2**, TIMEOUT1, TIMEOUT2, INTERRUPT1, INTERRUPT2, DISCARDED) |
| `{ctxPrefix}_ERROR` | Number | Error flag (0 = no error, 1 = error present) - **Used with NORMAL mode for implicit ERROR2** |
| `{ctxPrefix}_STATUS_PUMP_ON` | Number | Pump state (0 = OFF, 1 = ON) |

### 3. **Message Structure**

#### Input Command (data_command topic)
```json
{
  "id": "cmd-12345",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 1
}
```

#### Output Acknowledgment (data_ack topic)
```json
{
  "id": "cmd-12345",
  "status_command": "KEEPALIVE|INITIATED|SUCCESS|ERROR|...",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "timestamp": 1730000000000,
  "switch_on": 1,
  "_debug_execution_id": "cmd-12345_1730000000000"
}
```

---

## Validation & Error Handling

### Pre-Processing Validations

#### 1. **Station Filtering** (Lines 154-164)
```javascript
const ALLOWED_STATIONS = ["STATION888"];
```
- **Purpose:** Testing filter to limit which stations respond
- **Behavior:** Commands from non-allowed stations are silently ignored (no ACK)
- **TODO:** Remove or update before production deployment

#### 2. **Status Validation** (Lines 171-176)
```javascript
if (msg.payload.status !== 'CREATED') {
    sendAck('WRONG_COMMAND', 0, executionId);
    return null;
}
```
- **Response:** `WRONG_COMMAND` (immediate)
- **No state changes**

#### 3. **Station Configuration Validation** (Lines 180-187)
```javascript
if (!stationConfig) {
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}
```
- **Response:** `MACHINE_NOT_FOUND` (immediate)
- **Checks:** Station exists in `_stations` flow variable

#### 4. **Device/Machine Validation** (Lines 189-206)
```javascript
if (!deviceExists) {
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}
```
- **Response:** `MACHINE_NOT_FOUND` (immediate)
- **Checks:** Device with matching `commu_id` exists in station

---

## Execution Phases

### **Phase 1: Initial KEEPALIVEs** (Lines 231-240)
- **Duration:** Random 1-3 KEEPALIVEs × 3 seconds = 3-9 seconds
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Purpose:** Simulate command processing startup
- **End Time:** `phase1End = phase1Count * 3000`

### **Phase 2: Post-INITIATED KEEPALIVEs** (Lines 277-289)
- **Duration:** Random 1-3 KEEPALIVEs × 3 seconds = 3-9 seconds
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Preceded by:** `INITIATED` message
- **Purpose:** Simulate pump operation in progress
- **End Time:** `phase2End = phase1End + 3000 + (phase2Count * 3000)`

### **Phase 3: Final Status** (Lines 292-350)
- **Timing:** `phase2End + 3000` milliseconds
- **Actions:**
  1. Trigger `data_stream` publish (1s delay)
  2. Send final ACK (2s delay, 1s after data_stream)
- **Purpose:** Report final pump state and command result

---

## Operating Modes & Scenarios

### **Checkpoint 1: Before INITIATED** (Lines 242-269)
Early termination modes that stop execution before sending `INITIATED`.

#### Mode: **INTERRUPT1**
- **When:** MODE = 'INTERRUPT1'
- **Timeline:**
  ```
  t=0s     → Command received
  t=3-9s   → KEEPALIVEs (Phase 1)
  t=6-12s  → INTERRUPT (final)
  ```
- **Response:** `INTERRUPT`
- **State Changes:** None
- **data_stream:** Not triggered
- **Use Case:** Command cancelled during initial processing

#### Mode: **TIMEOUT1**
- **When:** MODE = 'TIMEOUT1'
- **Timeline:**
  ```
  t=0s     → Command received
  t=3-9s   → KEEPALIVEs (Phase 1)
  t=6-12s  → TIMEOUT (final)
  ```
- **Response:** `TIMEOUT`
- **State Changes:** None
- **data_stream:** Not triggered
- **Use Case:** Command times out before pump initiation

#### Mode: **ERROR1**
- **When:** MODE = 'ERROR1'
- **Timeline:**
  ```
  t=0s     → Command received
  t=3-9s   → KEEPALIVEs (Phase 1)
  t=6-12s  → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:** None
- **data_stream:** Not triggered
- **Use Case:** Error detected before pump initiation

#### Mode: **DISCARDED**
- **When:** MODE = 'DISCARDED'
- **Timeline:**
  ```
  t=0s     → Command received
  t=3-9s   → KEEPALIVEs (Phase 1)
  t=6-12s  → DISCARDED (final)
  ```
- **Response:** `DISCARDED`
- **State Changes:** None
- **data_stream:** Not triggered
- **Use Case:** Command explicitly discarded/rejected

---

### **Checkpoint 2: After INITIATED** (Lines 292-350)
Complex modes that proceed to Phase 2 and may update pump state.

#### Mode: **INTERRUPT2**
- **When:** MODE = 'INTERRUPT2'
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=13-25s  → data_stream (current state)
  t=14-26s  → INTERRUPT (final)
  ```
- **Response:** `INTERRUPT`
- **State Changes:** None (pump state unchanged)
- **data_stream:** Triggered with **current** pump values
- **Use Case:** Command interrupted after initiation

#### Mode: **TIMEOUT2**
- **When:** MODE = 'TIMEOUT2'
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=13-25s  → data_stream (current state)
  t=14-26s  → TIMEOUT (final)
  ```
- **Response:** `TIMEOUT`
- **State Changes:** None (pump state unchanged)
- **data_stream:** Triggered with **current** pump values
- **Use Case:** Command times out after initiation

#### Mode: **ERROR2** (Explicit)
- **When:** MODE = 'ERROR2'
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=13-25s  → data_stream (current state)
  t=14-26s  → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:** None (pump state **NOT** updated)
- **data_stream:** Triggered with **current** pump values
- **Use Case:** Testing error scenarios after INITIATED phase
- **Note:** This is the **explicit testing mode** for ERROR2 behavior

#### Mode: **NORMAL** + **ERROR** Flag (Implicit ERROR2)
- **When:** MODE = 'NORMAL' AND `{ctxPrefix}_ERROR` = 1
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=13-25s  → data_stream (current state)
  t=14-26s  → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:** None (pump state **NOT** updated)
- **data_stream:** Triggered with **current** pump values
- **Use Case:** Real error condition detected during pump operation (hardware malfunction, sensor error, etc.)
- **Note:** This is the **implicit ERROR2 behavior** - same result as explicit ERROR2 mode

**Important:** ERROR2 can be triggered in two ways:
1. **Explicit (for testing):** Set `MODE = 'ERROR2'` - easier for testers to simulate error scenarios
2. **Implicit (real errors):** Set `MODE = 'NORMAL'` + `ERROR = 1` - represents actual device errors

#### Mode: **NORMAL** + **No ERROR**
- **When:** MODE = 'NORMAL' AND `{ctxPrefix}_ERROR` = 0
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=12-24s  → Update {ctxPrefix}_STATUS_PUMP_ON
  t=13-25s  → data_stream (NEW state)
  t=14-26s  → SUCCESS (final)
  ```
- **Response:** `SUCCESS`
- **State Changes:** `{ctxPrefix}_STATUS_PUMP_ON` = `msg.payload.switch_on`
- **data_stream:** Triggered with **updated** pump values
- **Use Case:** Successful pump ON/OFF operation

---

## State Update Logic

### Successful Operation (SUCCESS)
```javascript
// Update pump state FIRST
flow.set(`${ctxPrefix}_STATUS_PUMP_ON`, msg.payload.switch_on);

// Then trigger data_stream with NEW state
triggerDataStreamPublish(...);

// Finally send SUCCESS acknowledgment
sendAck('SUCCESS', 2000, executionId);
```

### Failed Operations (ERROR, TIMEOUT, INTERRUPT)
```javascript
// NO state update - pump remains in current state

// Trigger data_stream with CURRENT state
triggerDataStreamPublish(...);

// Send failure acknowledgment
sendAck('ERROR|TIMEOUT|INTERRUPT', 2000, executionId);
```

---

## Helper Functions

### **sendAck(status, delayMs, execId)** (Lines 26-52)
Sends acknowledgment messages to `data_ack/{stationCode}/{measurement}` topic.

**Parameters:**
- `status` - Status command (KEEPALIVE, INITIATED, SUCCESS, ERROR, etc.)
- `delayMs` - Delay in milliseconds before sending
- `execId` - Execution ID for tracking

**Behavior:**
- Constructs ACK payload with command details
- Uses `setTimeout` if delay specified
- Includes `switch_on` value from original command
- Sends via output port 1 (data_ack)

### **triggerDataStreamPublish(...)** (Lines 57-136)
Triggers data_stream publish by sending message to simulation nodes.

**Parameters:**
- `stationId` - Station identifier
- `serial` - Device serial number
- `measurement` - Measurement type (WATER_PUMP)
- `delayMs` - Delay before triggering
- `execId` - Execution ID

**Behavior:**
- Looks up device configuration from `_stations` flow variable
- Builds sensor payload from device template + overrides
- Excludes offline sensors
- Sends trigger message via output port 2
- Respects `simulate_mode` setting

---

## Timing Examples

### Example 1: NORMAL Success (Minimum Duration)
```
t=0ms    → Command received
t=0ms    → KEEPALIVE #1
t=3000ms → INITIATED
t=3000ms → KEEPALIVE #1
t=6000ms → Update pump state
t=7000ms → data_stream trigger
t=8000ms → SUCCESS
Total: ~8 seconds
```

### Example 2: NORMAL Success (Maximum Duration)
```
t=0ms     → Command received
t=0ms     → KEEPALIVE #1
t=3000ms  → KEEPALIVE #2
t=6000ms  → KEEPALIVE #3
t=9000ms  → INITIATED
t=9000ms  → KEEPALIVE #1
t=12000ms → KEEPALIVE #2
t=15000ms → KEEPALIVE #3
t=18000ms → Update pump state
t=19000ms → data_stream trigger
t=20000ms → SUCCESS
Total: ~20 seconds
```

### Example 3: ERROR1 (Early Termination)
```
t=0ms    → Command received
t=0ms    → KEEPALIVE #1
t=3000ms → KEEPALIVE #2
t=6000ms → ERROR
Total: ~6 seconds
```

### Example 4: TIMEOUT2 (Late Failure)
```
t=0ms     → Command received
t=0ms     → KEEPALIVE #1
t=3000ms  → KEEPALIVE #2
t=6000ms  → INITIATED
t=6000ms  → KEEPALIVE #1
t=9000ms  → KEEPALIVE #2
t=12000ms → data_stream (current state)
t=13000ms → TIMEOUT
Total: ~13 seconds
```

---

## Testing Scenarios

### Scenario 1: Basic Pump ON Command
```javascript
// Setup
flow.set('prev_STATION888-001-WATERPUMP_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERPUMP_ERROR', 0);
flow.set('prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON', 0);

// Command
{
  "id": "cmd-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 1
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_PUMP_ON updated to 1
// - data_stream triggered with pump ON
// - SUCCESS sent
```

### Scenario 2a: Pump OFF with Error (Implicit ERROR2)
```javascript
// Setup - Using NORMAL mode + ERROR flag
flow.set('prev_STATION888-001-WATERPUMP_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERPUMP_ERROR', 1);
flow.set('prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON', 1);

// Command
{
  "id": "cmd-002",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 0
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_PUMP_ON NOT updated (stays 1)
// - data_stream triggered with pump still ON
// - ERROR sent
```

### Scenario 2b: Pump OFF with Error (Explicit ERROR2)
```javascript
// Setup - Using ERROR2 mode directly (easier for testing)
flow.set('prev_STATION888-001-WATERPUMP_MODE', 'ERROR2');
flow.set('prev_STATION888-001-WATERPUMP_ERROR', 0);  // Error flag not needed
flow.set('prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON', 1);

// Command
{
  "id": "cmd-002b",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 0
}

// Expected Result (SAME as Scenario 2a)
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_PUMP_ON NOT updated (stays 1)
// - data_stream triggered with pump still ON
// - ERROR sent
```

### Scenario 3: Early Timeout
```javascript
// Setup
flow.set('prev_STATION888-001-WATERPUMP_MODE', 'TIMEOUT1');
flow.set('prev_STATION888-001-WATERPUMP_ERROR', 0);
flow.set('prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON', 0);

// Command
{
  "id": "cmd-003",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 1
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - TIMEOUT sent
// - NO INITIATED
// - NO state changes
// - NO data_stream
```

### Scenario 4: Invalid Device
```javascript
// Command with non-existent device
{
  "id": "cmd-004",
  "status": "CREATED",
  "serial": "STATION888-999-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 1
}

// Expected Result
// - MACHINE_NOT_FOUND sent immediately
// - NO KEEPALIVEs
// - NO state changes
```

---

## Future Improvement Areas

### 1. **Station Filtering**
- **Current:** Hardcoded `ALLOWED_STATIONS` array
- **Improvement:** Dynamic station filtering from configuration or remove entirely for production
- **Line Reference:** 154-164

### 2. **Random Timing Predictability**
- **Current:** Random 1-3 KEEPALIVEs per phase
- **Improvement:**
  - Configurable min/max KEEPALIVE counts
  - Deterministic mode for testing
  - Station-specific timing profiles

### 3. **Error Recovery**
- **Current:** Error flag is binary (0 or 1), no recovery mechanism
- **Improvement:**
  - Auto-clear error after timeout
  - Error codes/types for different failures
  - Retry logic for transient errors

### 4. **State Synchronization**
- **Current:** No verification that actual pump matches commanded state
- **Improvement:**
  - Feedback from data_stream to verify pump state
  - Reconciliation loop for state mismatches
  - Warn if pump doesn't respond to command

### 5. **Logging & Monitoring**
- **Current:** DEBUG flag controls all logging
- **Improvement:**
  - Structured logging levels (ERROR, WARN, INFO, DEBUG)
  - Persistent command history
  - Metrics for success/failure rates
  - Execution time tracking

### 6. **Command Queuing**
- **Current:** Commands are processed independently
- **Improvement:**
  - Queue multiple commands per device
  - Prevent conflicting commands
  - Command priority system

### 7. **Mode Transition Logic**
- **Current:** MODE must be set before command received
- **Improvement:**
  - Dynamic mode changes during execution
  - Mode transition rules/validation
  - Mode history tracking

### 8. **Data Stream Coordination**
- **Current:** Fixed 1-second delay before data_stream trigger
- **Improvement:**
  - Wait for data_stream confirmation
  - Retry if data_stream fails
  - Configurable data_stream timing

### 9. **Timeout Configuration**
- **Current:** Hardcoded 3-second intervals
- **Improvement:**
  - Device-specific timeout values
  - Configuration from station/device templates
  - Adaptive timeouts based on historical performance

### 10. **Testing Infrastructure**
- **Current:** Manual testing with flow.set()
- **Improvement:**
  - Automated test suite
  - Mock station/device configurations
  - Scenario-based test runner
  - Performance benchmarks

### 11. **Documentation**
- **Current:** Inline comments
- **Improvement:**
  - OpenAPI/AsyncAPI spec for messages
  - State machine diagrams
  - Sequence diagrams for each mode
  - Integration guide

### 12. **Error Context**
- **Current:** Single ERROR flag, no details
- **Improvement:**
  - Error message/description
  - Error timestamp
  - Error source identification
  - Related sensor readings at error time

---

## Dependencies

### Flow Variables
- `_stations` - Station configuration map
- `_device_templates` - Device template definitions

### Input Topics
- `data_command/{stationCode}/{measurement}` - Command input

### Output Topics
- `data_ack/{stationCode}/{measurement}` - Acknowledgment output (port 1)
- Simulation trigger (port 2) - Triggers data_stream publish

---

## Summary

The Command WATER_PUMP function provides a comprehensive simulation of real-world pump control with realistic timing, multiple operating modes, and robust error handling. The two-checkpoint design (before/after INITIATED) allows fine-grained control over failure scenarios, making it suitable for both testing and production use cases.

**Key Characteristics:**
- ✅ Realistic timing with random KEEPALIVE counts
- ✅ Comprehensive error handling (6 failure modes)
- ✅ **Dual ERROR2 triggering**: Explicit mode for testing + Implicit via ERROR flag for real errors
- ✅ State isolation per device via context prefix
- ✅ data_stream synchronization
- ✅ Debug tracking with execution IDs
- ⚠️ Station filtering requires production update
- ⚠️ Limited error recovery mechanisms
- ⚠️ No command queuing/conflict prevention
