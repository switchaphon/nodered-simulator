# Command WATER_PROPULSION - Logic & Scenarios Documentation

**Version:** v1.0-WATER-PROPULSION-2026-03-12
**File:** [functions/command-water-propulsion.js](../../functions/command-water-propulsion.js)

---

## Overview

The Command WATER_PROPULSION function simulates a realistic water propulsion device control system with various operation modes, error handling, and acknowledgment patterns. It processes commands to turn water propulsion units ON/OFF and responds with a sequence of acknowledgment messages over time.

The logic is functionally identical to WATER_PUMP. The key distinction is the MQTT topic and measurement field: both use `propulsion` (not `water_propulsion`).

---

## Core Concepts

### 1. **Execution Flow Context**
- **Context Prefix:** `prev_{serial}` (e.g., `prev_STATION999-001-PROPULSION`)
- **Execution ID:** `{msg.payload.id}_{timestamp}` for tracking individual command executions
- **Timing:** Uses `setTimeout` for realistic 3-second intervals between messages

### 2. **Key Flow Variables**

| Variable | Type | Purpose |
|----------|------|---------|
| `{ctxPrefix}_MODE` | String | Operating mode (NORMAL, ERROR1, ERROR2, TIMEOUT1, TIMEOUT2, INTERRUPT1, INTERRUPT2, DISCARDED) |
| `{ctxPrefix}_ERROR` | Number | Error flag (0 = no error, 1 = error present) - used with NORMAL mode for implicit ERROR2 |
| `{ctxPrefix}_STATUS_PUMP_ON` | Number | Device state (0 = OFF, 1 = ON) |

### 3. **Message Structure**

#### Input Command (data_command topic)
```json
{
  "id": "cmd-12345",
  "status": "CREATED",
  "serial": "STATION999-001-PROPULSION",
  "stationCode": "STATION999",
  "measurement": "PROPULSION",
  "switch_on": 1
}
```

#### Output Acknowledgment (data_ack topic)
```json
{
  "id": "cmd-12345",
  "status_command": "KEEPALIVE|INITIATED|SUCCESS|ERROR|...",
  "serial": "STATION999-001-PROPULSION",
  "stationCode": "STATION999",
  "measurement": "PROPULSION",
  "timestamp": 1730000000000,
  "switch_on": 1,
  "_debug_execution_id": "cmd-12345_1730000000000"
}
```

> **Note on measurement field:** The measurement is `PROPULSION`, not `WATER_PROPULSION`. The template name is `water_propulsion_v1` but the MQTT measurement and topic segment both use `propulsion`.

---

## Validation & Error Handling

### Pre-Processing Validations

#### 1. **Duplicate Detection**
```javascript
const isCommandProcessed = global.get("cmd_isCommandProcessed");
if (isCommandProcessed && isCommandProcessed(flow, node, msg.payload.id, msg.payload.serial)) {
    return null; // Silent ignore - no ack sent
}
```
- **Purpose:** Prevent duplicate command processing (v4.5.0)
- **Behavior:** Silently ignores already-processed commands (concurrent duplicates, MQTT retained messages)
- **Registry:** Uses `_command_registry` flow variable with 7-day TTL

#### 2. **Device Busy Check - FIFO Queue**
```javascript
const registry = flow.get('_command_registry') || {};
const serialCommands = registry[msg.payload.serial] || {};

for (const cmdId in serialCommands) {
    if (!entry.completedTime) {
        // Device busy - send ERROR ACK
        return null;
    }
}
```
- **Purpose:** Prevent concurrent commands to the same device (v4.6.0)
- **Behavior:** First In, First Serve (FIFO) - first command wins, subsequent rejected with ERROR
- **Response:** `ERROR` with message "Device is busy with command {cmdId}"
- **Critical:** Only ONE in-progress command per device serial at a time

#### 3. **Station Configuration Validation**
```javascript
if (!stationConfig) {
    sendAck('STATION_NOT_FOUND', 0, executionId);
    return null;
}
```
- **Response:** `STATION_NOT_FOUND` (immediate)
- **Checks:** Station exists in `_stations` flow variable

#### 4. **Device/Machine Validation**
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

### **Phase 1: Initial KEEPALIVEs**
- **Duration:** Currently **DISABLED** (phase1Count = 0)
- **Original Design:** Random 1-3 KEEPALIVEs x 3 seconds = 3-9 seconds
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Purpose:** Simulate command processing startup
- **End Time:** `phase1End = phase1Count * 3000`

### **Phase 2: Post-INITIATED KEEPALIVEs**
- **Duration:** Currently **DISABLED** (phase2Count = 0)
- **Original Design:** Random 1-3 KEEPALIVEs x 3 seconds = 3-9 seconds
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Preceded by:** `INITIATED` message
- **Purpose:** Simulate device operation in progress
- **End Time:** `phase2End = phase1End + 3000 + (phase2Count * 3000)`

### **Phase 3: Final Status**
- **Timing:** `phase2End + 3000` milliseconds
- **Actions:**
  1. **Registry Completion:** Mark command complete IMMEDIATELY (v4.5.1 critical fix)
  2. Trigger `data_stream` publish (1s delay)
  3. Send final ACK (2s delay, 1s after data_stream)
- **Purpose:** Report final device state and command result
- **Critical:** Registry completion must happen BEFORE setTimeout to prevent race conditions with subsequent commands

---

## Operating Modes & Scenarios

### **Checkpoint 1: Before INITIATED**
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
- **Use Case:** Command times out before device initiation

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
- **Use Case:** Error detected before device initiation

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

### **Checkpoint 2: After INITIATED**
Complex modes that proceed to Phase 2 and may update device state.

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
- **State Changes:** None (device state unchanged)
- **data_stream:** Triggered with **current** values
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
- **State Changes:** None (device state unchanged)
- **data_stream:** Triggered with **current** values
- **Use Case:** Command times out after initiation

#### Mode: **ERROR2** (Explicit)
- **When:** MODE = 'ERROR2'
- **Timeline:** (with Phase 1/2 disabled: phase1Count=0, phase2Count=0)
  ```
  t=0s      → Command received
  t=0s      → INITIATED (no Phase 1 KEEPALIVEs)
  t=3s      → data_stream (current state)
  t=4s      → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:** None (device state **NOT** updated)
- **data_stream:** Triggered with **current** values
- **Use Case:** Testing error scenarios after INITIATED phase

#### Mode: **NORMAL** + **ERROR** Flag (Implicit ERROR2)
- **When:** MODE = 'NORMAL' AND `{ctxPrefix}_ERROR` = 1
- **Timeline:** (with Phase 1/2 disabled: phase1Count=0, phase2Count=0)
  ```
  t=0s      → Command received
  t=0s      → INITIATED (no Phase 1 KEEPALIVEs)
  t=3s      → data_stream (current state)
  t=4s      → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:** None (device state **NOT** updated)
- **data_stream:** Triggered with **current** values
- **Use Case:** Real error condition detected during operation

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
- **data_stream:** Triggered with **updated** values
- **Use Case:** Successful device ON/OFF operation

---

## State Update Logic

### Successful Operation (SUCCESS)
```javascript
// Update device state FIRST
flow.set(`${ctxPrefix}_STATUS_PUMP_ON`, msg.payload.switch_on);

// Then trigger data_stream with NEW state
triggerDataStreamPublish(...);

// Finally send SUCCESS acknowledgment
sendAck('SUCCESS', 2000, executionId);
```

### Failed Operations (ERROR, TIMEOUT, INTERRUPT)
```javascript
// NO state update - device remains in current state

// Trigger data_stream with CURRENT state
triggerDataStreamPublish(...);

// Send failure acknowledgment
sendAck('ERROR|TIMEOUT|INTERRUPT', 2000, executionId);
```

---

## Helper Functions

### **sendAck(status, delayMs, execId)**
Sends acknowledgment messages to `data_ack/{stationCode}/PROPULSION` topic.

**Parameters:**
- `status` - Status command (KEEPALIVE, INITIATED, SUCCESS, ERROR, etc.)
- `delayMs` - Delay in milliseconds before sending
- `execId` - Execution ID for tracking

**Behavior:**
- Uses factory function `createAck()` to generate timestamp at send time (v4.8 TIMESTAMP-FIX pattern)
- **Registry Completion:** Marks command as complete IMMEDIATELY if final status (v4.5.1 critical fix)
- Uses `setTimeout` if delay specified (only for ACK sending, NOT for registry completion)
- Includes `switch_on` value from original command

**Critical v4.5.1 Fix:**
```javascript
// Mark as complete IMMEDIATELY (before setTimeout)
if (isFinal) {
    completeCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, status);
}

// Only ACK sending is delayed
setTimeout(() => {
    const ack = createAck();  // Timestamp captured at send time
    node.send([ackMsg, null]);
}, delayMs);
```

**Final Statuses:**
- SUCCESS, ERROR, ERROR1, ERROR2
- TIMEOUT, TIMEOUT1, TIMEOUT2
- INTERRUPT, INTERRUPT1, INTERRUPT2
- DISCARDED, STATION_NOT_FOUND, MACHINE_NOT_FOUND

### **triggerDataStreamPublish(...)**
Triggers data_stream publish by sending a message to simulation nodes.

**Behavior:**
- Looks up device configuration from `_stations` flow variable
- Builds sensor payload from device template + overrides
- Excludes offline sensors
- Sends trigger message via output port 2
- Respects `simulate_mode` setting

---

## Timing Examples

### Example 1: NORMAL Success (Current Implementation - Phase 1/2 Disabled)
```
t=0ms    → Command received
t=0ms    → INITIATED (no Phase 1 KEEPALIVEs)
t=3000ms → Update device state
t=4000ms → data_stream trigger
t=5000ms → SUCCESS
Total: ~5 seconds
```

### Example 2: NORMAL Success (Original Design with Random KEEPALIVEs - Currently Disabled)
```
t=0ms     → Command received
t=0ms     → KEEPALIVE #1
t=3000ms  → KEEPALIVE #2
t=6000ms  → KEEPALIVE #3
t=9000ms  → INITIATED
t=9000ms  → KEEPALIVE #1
t=12000ms → KEEPALIVE #2
t=15000ms → KEEPALIVE #3
t=18000ms → Update device state
t=19000ms → data_stream trigger
t=20000ms → SUCCESS
Total: ~20 seconds
NOTE: To enable, change phase1Count and phase2Count to random values.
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

### Scenario 1: Basic Propulsion ON Command
```javascript
// Setup
flow.set('prev_STATION999-001-PROPULSION_MODE', 'NORMAL');
flow.set('prev_STATION999-001-PROPULSION_ERROR', 0);
flow.set('prev_STATION999-001-PROPULSION_STATUS_PUMP_ON', 0);

// Command
{
  "id": "cmd-001",
  "status": "CREATED",
  "serial": "STATION999-001-PROPULSION",
  "stationCode": "STATION999",
  "measurement": "PROPULSION",
  "switch_on": 1
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_PUMP_ON updated to 1
// - data_stream triggered with device ON
// - SUCCESS sent
```

### Scenario 2: Propulsion OFF with Error (Implicit ERROR2)
```javascript
// Setup
flow.set('prev_STATION999-001-PROPULSION_MODE', 'NORMAL');
flow.set('prev_STATION999-001-PROPULSION_ERROR', 1);
flow.set('prev_STATION999-001-PROPULSION_STATUS_PUMP_ON', 1);

// Command
{
  "id": "cmd-002",
  "status": "CREATED",
  "serial": "STATION999-001-PROPULSION",
  "stationCode": "STATION999",
  "measurement": "PROPULSION",
  "switch_on": 0
}

// Expected Result
// - INITIATED sent
// - STATUS_PUMP_ON NOT updated (stays 1)
// - data_stream triggered with device still ON
// - ERROR sent
```

### Scenario 3: Early Timeout
```javascript
// Setup
flow.set('prev_STATION999-001-PROPULSION_MODE', 'TIMEOUT1');
flow.set('prev_STATION999-001-PROPULSION_ERROR', 0);
flow.set('prev_STATION999-001-PROPULSION_STATUS_PUMP_ON', 0);

// Command
{
  "id": "cmd-003",
  "status": "CREATED",
  "serial": "STATION999-001-PROPULSION",
  "stationCode": "STATION999",
  "measurement": "PROPULSION",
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
  "serial": "STATION999-999-PROPULSION",
  "stationCode": "STATION999",
  "measurement": "PROPULSION",
  "switch_on": 1
}

// Expected Result
// - MACHINE_NOT_FOUND sent immediately
// - NO KEEPALIVEs
// - NO state changes
```

---

## MQTT Topics

| Direction | Topic pattern                                  | Example                              |
| --------- | ---------------------------------------------- | ------------------------------------ |
| Input     | `data_command/{stationCode}/propulsion`        | `data_command/station999/propulsion` |
| ACK out   | `data_ack/{stationCode}/PROPULSION`            | `data_ack/STATION999/PROPULSION`     |
| Stream    | Simulation trigger (output port 2)             | —                                    |

> **Note:** The topic segment is `propulsion` (lowercase). The `measurement` field in the payload is `PROPULSION` (uppercase). Do not use `water_propulsion` in either location.

---

## Sensors

WATER_PROPULSION shares the same 11-sensor set as MOBILE_PUMP:

| Sensor              | Description                     |
| ------------------- | ------------------------------- |
| engine_temp         | Engine temperature               |
| coolant_temp        | Coolant temperature              |
| rpm                 | Engine RPM                       |
| oil_pressure        | Oil pressure                     |
| battery_voltage     | Battery voltage                  |
| fuel_level          | Fuel level                       |
| gps_lat / gps_lng   | GPS coordinates                  |
| STATUS_PUMP_ON      | Device on/off state              |
| SELECTOR            | Mode selector position           |
| TURN_OFF            | Turn-off signal                  |

---

## Dependencies

### Flow Variables
- `_stations` - Station configuration map
- `_device_templates` - Device template definitions

### Input Topics
- `data_command/{stationCode}/propulsion` - Command input

### Output Topics
- `data_ack/{stationCode}/PROPULSION` - Acknowledgment output (port 1)
- Simulation trigger (port 2) - Triggers data_stream publish

---

## Summary

The Command WATER_PROPULSION function is functionally identical to WATER_PUMP but applies to water propulsion devices. It uses the same two-checkpoint design (before/after INITIATED), the same FIFO queue and duplicate detection from v4.5.0/v4.6.0, and the same registry completion timing fix from v4.5.1.

**Key Characteristics:**
- Measurement field: `PROPULSION` (not `WATER_PROPULSION`)
- MQTT topic segment: `propulsion`
- Template name: `water_propulsion_v1`
- Realistic timing (currently fast mode with Phase 1/2 disabled)
- Comprehensive error handling (8 failure modes including STATION_NOT_FOUND, MACHINE_NOT_FOUND)
- Dual ERROR2 triggering: Explicit mode for testing + Implicit via ERROR flag for real errors
- State isolation per device via context prefix
- data_stream synchronization
- Debug tracking with execution IDs
- Duplicate command prevention (v4.5.0) - 7-day TTL registry
- FIFO queue protection (v4.6.0) - Only one in-progress command per device
- Registry completion timing fix (v4.5.1) - Immediate completion, delayed ACK sending
