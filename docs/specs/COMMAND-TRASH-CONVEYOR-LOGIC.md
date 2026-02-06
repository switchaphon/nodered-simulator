# Command TRASH_CONVEYOR - Logic & Scenarios Documentation

**Version:** v1.4-TIMESTAMP-FIX-2025-11-28
**Node ID:** ebbd8d8984aeccf8
**File:** [../../functions/command-trash-conveyor.js](../../functions/command-trash-conveyor.js)

---

## Overview

The Command TRASH_CONVEYOR function simulates a trash conveyor belt control system with bidirectional motor operation, error handling, and acknowledgment patterns. It processes commands to control conveyor movement (STOP/FORWARD/REVERSE) and responds with a sequence of acknowledgment messages over time.

Trash conveyors are belt-driven systems used in water management facilities to transport collected debris away from trash screens for disposal or processing.

---

## Core Concepts

### 1. **Execution Flow Context**
- **Context Prefix:** `prev_{serial}` (e.g., `prev_STATION999-004-TRASHCONVEYOR`)
- **Execution ID:** `{msg.payload.id}_{timestamp}` for tracking individual command executions
- **Timing:** Uses `setTimeout` for realistic 3-second intervals between messages

### 2. **Key Flow Variables**

| Variable | Type | Purpose |
|----------|------|---------|
| `{ctxPrefix}_MODE` | String | Operating mode (NORMAL, ERROR1, ERROR2, TIMEOUT1, TIMEOUT2, INTERRUPT1, INTERRUPT2, DISCARDED) |
| `{ctxPrefix}_ERROR` | Number | Error flag (0 = no error, 1 = error present) |
| `{ctxPrefix}_STATUS_CONVEYOR_ON` | Number | Conveyor belt state (0 = STOP, 1 = MOVING RIGHT/FORWARD, 2 = MOVING LEFT/REVERSE) |

### 3. **Message Structure**

#### Input Command (data_command topic)
```json
{
  "id": "cmd-12345",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 1
}
```

#### Output Acknowledgment (data_ack topic)
```json
{
  "id": "cmd-12345",
  "status_command": "KEEPALIVE|INITIATED|SUCCESS|ERROR|...",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "timestamp": 1730000000000,
  "trash_conveyor_on": 1,
  "_debug_execution_id": "cmd-12345_1730000000000"
}
```

---

## Validation & Error Handling

### Pre-Processing Validations

#### 1. **Duplicate Detection** (Lines 182-189)
```javascript
const isCommandProcessed = global.get("cmd_isCommandProcessed");
if (isCommandProcessed && isCommandProcessed(flow, node, msg.payload.id, msg.payload.serial)) {
    return null; // Silent ignore - no ack sent
}
```
- **Purpose:** Prevent duplicate command processing (v4.5.0)
- **Behavior:** Silently ignores already-processed commands (concurrent duplicates, MQTT retained messages)
- **Registry:** Uses `_command_registry` flow variable with 7-day TTL

#### 2. **Device Busy Check - FIFO Queue** (Lines 191-224)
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
- **Purpose:** Prevent concurrent commands to same device (v4.6.0)
- **Behavior:** First In, First Serve (FIFO) - first command wins, subsequent rejected with ERROR
- **Response:** `ERROR` with message "Device is busy with command {cmdId}"
- **Critical:** Only ONE in-progress command per device serial at a time

#### 3. **Station Filtering** (Lines 236-246, commented out)
```javascript
// Currently commented out - can be enabled for testing
// const ALLOWED_STATIONS = ["STATION999"];
```
- **Purpose:** Testing filter to limit which stations respond
- **Behavior:** Commands from non-allowed stations are silently ignored (no ACK)
- **Status:** Currently disabled (commented out)

#### 4. **Status Validation** (Lines 253-257, commented out)
```javascript
// Currently commented out
// if (msg.payload.status !== 'CREATED') {
//     sendAck('WRONG_COMMAND', 0, executionId);
//     return null;
// }
```
- **Response:** `WRONG_COMMAND` (immediate)
- **Status:** Currently disabled
- **Note:** Can be enabled for strict validation

#### 5. **Station Configuration Validation** (Lines 262-269)
```javascript
if (!stationConfig) {
    sendAck('STATION_NOT_FOUND', 0, executionId);
    return null;
}
```
- **Response:** `STATION_NOT_FOUND` (immediate)
- **Checks:** Station exists in `_stations` flow variable

#### 6. **Device/Machine Validation** (Lines 271-288)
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

### **Phase 1: Initial KEEPALIVEs** (Lines 305-318)
- **Duration:** Random 1-3 KEEPALIVEs × 3 seconds = 3-9 seconds (ENABLED)
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Purpose:** Simulate command processing startup
- **End Time:** `phase1End = phase1Count * 3000`
- **Note:** Lines 306-307 show `Math.floor(Math.random() * 3) + 1` - actively generates random counts

### **Phase 2: Post-INITIATED KEEPALIVEs** (Lines 365-368)
- **Duration:** Random 1-3 KEEPALIVEs × 3 seconds = 3-9 seconds (ENABLED)
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Preceded by:** `INITIATED` message
- **Purpose:** Simulate conveyor belt motor operation in progress
- **End Time:** `phase2End = phase1End + 3000 + (phase2Count * 3000)`

### **Phase 3: Final Status** (Lines 377-449)
- **Timing:** `phase2End + 3000` milliseconds
- **Actions:**
  1. **Registry Completion:** Mark command complete IMMEDIATELY (v4.5.1 critical fix)
  2. Trigger `data_stream` publish (1s delay)
  3. Send final ACK (2s delay, 1s after data_stream)
- **Purpose:** Report final conveyor state and command result
- **Critical:** Registry completion must happen BEFORE setTimeout to prevent race conditions

---

## Operating Modes & Scenarios

### **Checkpoint 1: Before INITIATED** (Lines 247-274)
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
- **Use Case:** Command cancelled during initial processing (emergency stop initiated)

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
- **Use Case:** Command times out before conveyor motor initiation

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
- **Use Case:** Error detected before conveyor motor initiation (power failure, motor offline, VFD fault, etc.)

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

### **Checkpoint 2: After INITIATED** (Lines 297-355)
Complex modes that proceed to Phase 2 and may update conveyor motor state.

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
- **State Changes:** None (conveyor motor state unchanged)
- **data_stream:** Triggered with **current** conveyor values
- **Use Case:** Command interrupted after initiation (safety stop, obstruction detected)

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
- **State Changes:** None (conveyor motor state unchanged)
- **data_stream:** Triggered with **current** conveyor values
- **Use Case:** Command times out after initiation (motor not responding, VFD timeout)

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
- **State Changes:** None (conveyor motor state **NOT** updated)
- **data_stream:** Triggered with **current** conveyor values
- **Use Case:** Testing error scenarios after INITIATED phase
- **Note:** Explicit mode for easier testing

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
- **State Changes:** None (conveyor motor state **NOT** updated)
- **data_stream:** Triggered with **current** conveyor values
- **Use Case:** Real error condition detected during conveyor operation (belt slip, motor overload, material jam, bearing failure, etc.)
- **Note:** Implicit ERROR2 behavior - same result as explicit ERROR2 mode

**Important:** ERROR2 can be triggered in two ways:
1. **Explicit (for testing):** Set `MODE = 'ERROR2'` - easier for testers to simulate error scenarios
2. **Implicit (real errors):** Set `MODE = 'NORMAL'` + `ERROR = 1` - represents actual device errors

#### Mode: **NORMAL** + **No ERROR** (SUCCESS)
- **When:** MODE = 'NORMAL' AND `{ctxPrefix}_ERROR` = 0
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=12-24s  → Update {ctxPrefix}_STATUS_CONVEYOR_ON
  t=13-25s  → data_stream (NEW state)
  t=14-26s  → SUCCESS (final)
  ```
- **Response:** `SUCCESS`
- **State Changes:** `{ctxPrefix}_STATUS_CONVEYOR_ON` = `msg.payload.trash_conveyor_on`
- **data_stream:** Triggered with **updated** conveyor motor values
- **Use Case:** Successful trash conveyor operation (STOP/FORWARD/REVERSE)

---

## State Update Logic

### Successful Operation (SUCCESS)
```javascript
// Update conveyor motor state FIRST
flow.set(`${ctxPrefix}_STATUS_CONVEYOR_ON`, msg.payload.trash_conveyor_on);

// Then trigger data_stream with NEW state
triggerDataStreamPublish(...);

// Finally send SUCCESS acknowledgment
sendAck('SUCCESS', 2000, executionId);
```

**State Values:**
- `0` = STOP (conveyor belt stopped)
- `1` = MOVING RIGHT/FORWARD (debris transport direction)
- `2` = MOVING LEFT/REVERSE (return/reverse direction)

### Failed Operations (ERROR, TIMEOUT, INTERRUPT)
```javascript
// NO state update - conveyor motor remains in current state

// Trigger data_stream with CURRENT state
triggerDataStreamPublish(...);

// Send failure acknowledgment
sendAck('ERROR|TIMEOUT|INTERRUPT', 2000, executionId);
```

---

## Helper Functions

### **sendAck(status, delayMs, execId)** (Lines 31-84)
Sends acknowledgment messages to `data_ack/{stationCode}/{measurement}` topic.

**Parameters:**
- `status` - Status command (KEEPALIVE, INITIATED, SUCCESS, ERROR, etc.)
- `delayMs` - Delay in milliseconds before sending
- `execId` - Execution ID for tracking

**Behavior:**
- Uses **factory function** `createAck()` to generate timestamp at send time (v1.4 TIMESTAMP-FIX)
- Constructs ACK payload with command details
- **Registry Completion:** Marks command as complete IMMEDIATELY if final status (v4.5.1 critical fix)
- Uses `setTimeout` if delay specified (only for ACK sending, NOT for registry completion)
- Includes `trash_conveyor_on` value (lowercase in command/ACK, uppercase in flow context) from original command
- Sends via output port 1 (data_ack)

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

**Payload Structure:**
```javascript
{
    id: msg.payload.id,
    status_command: status,
    serial: msg.payload.serial,
    stationCode: msg.payload.stationCode,
    measurement: "TRASH_CONVEYOR",
    timestamp: Date.now(),
    trash_conveyor_on: msg.payload.trash_conveyor_on,
    _debug_execution_id: execId
}
```

### **triggerDataStreamPublish(...)** (Lines 62-141)
Triggers data_stream publish by sending message to simulation nodes.

**Parameters:**
- `stationId` - Station identifier
- `serial` - Device serial number
- `measurement` - Measurement type (TRASH_CONVEYOR)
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

### Example 1: NORMAL Success - Start Conveyor FORWARD (Minimum Duration)
```
t=0ms    → Command received (trash_conveyor_on: 1)
t=0ms    → KEEPALIVE #1
t=3000ms → INITIATED
t=3000ms → KEEPALIVE #1
t=6000ms → Update conveyor motor state (STATUS_CONVEYOR_ON = 1)
t=7000ms → data_stream trigger
t=8000ms → SUCCESS
Total: ~8 seconds
```

### Example 2: NORMAL Success - Stop Conveyor (Maximum Duration)
```
t=0ms     → Command received (trash_conveyor_on: 0)
t=0ms     → KEEPALIVE #1
t=3000ms  → KEEPALIVE #2
t=6000ms  → KEEPALIVE #3
t=9000ms  → INITIATED
t=9000ms  → KEEPALIVE #1
t=12000ms → KEEPALIVE #2
t=15000ms → KEEPALIVE #3
t=18000ms → Update conveyor motor state (STATUS_CONVEYOR_ON = 0)
t=19000ms → data_stream trigger
t=20000ms → SUCCESS
Total: ~20 seconds
```

### Example 3: ERROR1 (Early Termination)
```
t=0ms    → Command received (trash_conveyor_on: 2)
t=0ms    → KEEPALIVE #1
t=3000ms → KEEPALIVE #2
t=6000ms → ERROR
Total: ~6 seconds
```

### Example 4: TIMEOUT2 (Late Failure)
```
t=0ms     → Command received (trash_conveyor_on: 1)
t=0ms     → KEEPALIVE #1
t=3000ms  → KEEPALIVE #2
t=6000ms  → INITIATED
t=6000ms  → KEEPALIVE #1
t=9000ms  → KEEPALIVE #2
t=12000ms → data_stream (current state: STATUS_CONVEYOR_ON unchanged)
t=13000ms → TIMEOUT
Total: ~13 seconds
```

### Example 5: ERROR2 with Belt Jam
```
t=0ms     → Command received (trash_conveyor_on: 1)
t=0ms     → KEEPALIVE #1
t=3000ms  → INITIATED
t=3000ms  → KEEPALIVE #1
t=6000ms  → KEEPALIVE #2
t=9000ms  → data_stream (current state: motor stopped due to jam)
t=10000ms → ERROR
Total: ~10 seconds
```

---

## Registry Features (v4.5.0 - v4.6.0)

### Duplicate Command Detection (v4.5.0)

**Purpose:** Prevent processing the same command twice (concurrent duplicates, MQTT retained messages)

**How It Works:**
```javascript
const isCommandProcessed = global.get("cmd_isCommandProcessed");
if (isCommandProcessed && isCommandProcessed(flow, node, msg.payload.id, msg.payload.serial)) {
    return null; // Silent ignore - no ack sent
}
```

**Registry Architecture:**
```javascript
// Flow context: _command_registry
{
  "STATION999-004-TRASHCONVEYOR": {
    "cmd123": {
      "executionId": "cmd123_1699012345678",
      "startTime": 1699012345678,
      "completedTime": 1699012365678,  // null if in-progress
      "finalStatus": "SUCCESS"          // null if in-progress
    }
  }
}
```

**Behavior:**
- Silently ignores already-processed commands (no ACK sent)
- Uses 7-day TTL for completed commands
- Indefinite TTL for in-progress commands

**Test Scenario - Duplicate Suppression:**
```javascript
// Send same command twice within 1 second
const cmd = {
    "id": "cmd-dup-001",
    "status": "CREATED",
    "serial": "STATION999-004-TRASHCONVEYOR",
    "stationCode": "STATION999",
    "measurement": "TRASH_CONVEYOR",
    "trash_conveyor_on": 1
};

// First send - processed normally
// Second send (duplicate) - silently ignored, no ACK

// Expected Result:
// - Only ONE SUCCESS ACK received
// - Registry shows command processed once
// - No phantom messages or duplicate state changes
```

### FIFO Queue Processing (v4.6.0)

**Purpose:** Prevent concurrent commands to the same device (First In, First Serve)

**Device Busy Check:**
```javascript
const registry = flow.get('_command_registry') || {};
const serialCommands = registry[msg.payload.serial] || {};

for (const cmdId in serialCommands) {
    if (!serialCommands[cmdId].completedTime) {
        // Device busy - send ERROR ACK
        sendErrorAck(`Device is busy with command ${cmdId}`);
        return null;
    }
}
```

**Behavior:**
- Only ONE in-progress command per device serial at a time
- First command to arrive wins
- Subsequent commands rejected with ERROR status
- Error message includes blocking command ID

**Test Scenario - FIFO Queue Rejection:**
```javascript
// Command 1 - Starts operation
{
  "id": "cmd-fifo-001",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 1
}
// Result: Processing starts, KEEPALIVE messages begin

// Command 2 (sent immediately after Cmd1)
{
  "id": "cmd-fifo-002",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",  // Same device!
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 0
}

// Expected Result:
// - Cmd1: Continues normally, receives SUCCESS
// - Cmd2: Receives ERROR immediately (before Phase 1)
// - Error message: "Device is busy with command cmd-fifo-001"
// - Cmd2 does NOT update conveyor state
// - Cmd2 does NOT trigger data_stream
```

### Registry Completion Timing (v4.5.1 Critical Fix)

**Purpose:** Mark commands complete IMMEDIATELY when final status determined, not after delay

**Critical Pattern:**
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

**Why This Matters:**
- Prevents race conditions with rapid-fire commands
- Ensures FIFO queue sees command as complete
- Allows next command to start immediately after registry completion
- NOT waiting for ACK sending delay

**Test Scenario - Registry Timing:**
```javascript
// Command 1 - Slow success path
const cmd1 = {
  "id": "cmd-timing-001",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 1
};
// Cmd1 processing: t=0s, will complete at t=12s with 2s delay for ACK

// At t=8s (before Cmd1 ACK sent, but registry marked complete):
const cmd2 = {
  "id": "cmd-timing-002",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 0
};

// Expected Result:
// - Cmd1: Registry marked complete at t=10s (immediately when status determined)
// - Cmd1: ACK sent at t=12s (2s delay for final ACK)
// - Cmd2: Accepted at t=8s (because registry already shows Cmd1 complete)
// - Cmd2: Processes normally (does NOT get "device busy" error)
// - Both commands execute successfully in sequence
```

---

## Testing Scenarios

### Scenario 1: Basic Conveyor FORWARD Command
```javascript
// Setup
flow.set('prev_STATION999-004-TRASHCONVEYOR_MODE', 'NORMAL');
flow.set('prev_STATION999-004-TRASHCONVEYOR_ERROR', 0);
flow.set('prev_STATION999-004-TRASHCONVEYOR_STATUS_CONVEYOR_ON', 0);

// Command
{
  "id": "cmd-001",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 1
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_CONVEYOR_ON updated to 1 (MOVING RIGHT)
// - data_stream triggered with conveyor MOVING RIGHT
// - SUCCESS sent
```

### Scenario 2: Conveyor REVERSE with Error
```javascript
// Setup
flow.set('prev_STATION999-004-TRASHCONVEYOR_MODE', 'NORMAL');
flow.set('prev_STATION999-004-TRASHCONVEYOR_ERROR', 1);  // Belt slip
flow.set('prev_STATION999-004-TRASHCONVEYOR_STATUS_CONVEYOR_ON', 0);

// Command
{
  "id": "cmd-002",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 2
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_CONVEYOR_ON NOT updated (stays 0)
// - data_stream triggered with conveyor still STOPPED
// - ERROR sent
```

### Scenario 3: Emergency Stop
```javascript
// Setup
flow.set('prev_STATION999-004-TRASHCONVEYOR_MODE', 'INTERRUPT2');
flow.set('prev_STATION999-004-TRASHCONVEYOR_ERROR', 0);
flow.set('prev_STATION999-004-TRASHCONVEYOR_STATUS_CONVEYOR_ON', 1);  // Currently FORWARD

// Command
{
  "id": "cmd-003",
  "status": "CREATED",
  "serial": "STATION999-004-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 0
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - STATUS_CONVEYOR_ON NOT updated (stays 1)
// - data_stream triggered with current state
// - INTERRUPT sent
```

### Scenario 4: Invalid Device
```javascript
// Command with non-existent device
{
  "id": "cmd-004",
  "status": "CREATED",
  "serial": "STATION999-999-TRASHCONVEYOR",
  "stationCode": "STATION999",
  "measurement": "TRASH_CONVEYOR",
  "trash_conveyor_on": 1
}

// Expected Result
// - MACHINE_NOT_FOUND sent immediately
// - NO KEEPALIVEs
// - NO state changes
```

---

## Physical Operation Description

### Trash Conveyor Mechanism

**Purpose:**
- Transport debris collected by trash screens to disposal area
- Continuous removal of waste from water treatment process
- Prevent debris accumulation near screening equipment
- Enable automated waste handling

**Operation Modes:**

#### STOP (STATUS_CONVEYOR_ON = 0)
- Belt motor is OFF
- Conveyor is stationary
- Debris remains on belt
- Typical use: Between transport cycles, maintenance

#### MOVING RIGHT/FORWARD (STATUS_CONVEYOR_ON = 1)
- Belt motor drives in forward direction
- Debris transported away from screen
- Continuous transport to disposal container
- Typical use: Normal operation - waste removal

#### MOVING LEFT/REVERSE (STATUS_CONVEYOR_ON = 2)
- Belt motor drives in reverse direction
- Belt moves backward
- Typical use: Clearing jams, repositioning debris, maintenance

**Typical Workflow:**
```
1. Trash screen lifts debris above water line (SCREEN UP)
2. Debris drops onto conveyor belt
3. Conveyor FORWARD → transport to container
4. Container fills → conveyor STOP
5. Container replaced → conveyor FORWARD (resume)
```

**Common Issues:**
- **Belt Slip:** Motor runs but belt doesn't move (wet debris)
- **Overload:** Too much debris weight
- **Jam:** Large objects stuck in mechanism
- **Misalignment:** Belt tracking off-center

---

## State Machine Diagram

```
                 [Command Received]
                        |
                        v
              ┌─────────────────────┐
              │ STATION VALIDATION  │
              └─────────────────────┘
                 |             |
          [Valid]        [Invalid]
                 |             |
                 v             v
            ┌────────┐   [MACHINE_NOT_FOUND]
            │ PHASE 1│        EXIT
            │KEEPALIVEs│
            └────────┘
                 |
                 v
         ┌───────────────────────────────┐
         │ CHECKPOINT 1 (Before INITIATED)│
         │ INTERRUPT1, TIMEOUT1, ERROR1,  │
         │ DISCARDED                      │
         └───────────────────────────────┘
              |                |
         [NORMAL]         [Early Exit]
              |                |
              v                v
        ┌──────────┐      [EXIT with ACK]
        │ INITIATED│
        └──────────┘
              |
              v
         ┌────────┐
         │ PHASE 2│
         │KEEPALIVEs│
         └────────┘
              |
              v
    ┌──────────────────────────────────┐
    │ CHECKPOINT 2 (After INITIATED)   │
    │ INTERRUPT2, TIMEOUT2, ERROR      │
    └──────────────────────────────────┘
         |                      |
    [No Error]            [Error/Timeout]
         |                      |
         v                      v
   [Update State]        [Keep Current State]
         |                      |
         v                      v
   [data_stream]          [data_stream]
    (NEW state)          (CURRENT state)
         |                      |
         v                      v
    [SUCCESS ACK]         [ERROR/TIMEOUT/
                          INTERRUPT ACK]
```

---

## Comparison: TRASH_CONVEYOR vs TRASH_SCREEN vs WATER_PUMP

| Feature | TRASH_CONVEYOR | TRASH_SCREEN | WATER_PUMP |
|---------|---------------|-------------|-----------|
| **Phases** | 2 (KEEPALIVE1, KEEPALIVE2) | 2 (KEEPALIVE1, KEEPALIVE2) | 2 (KEEPALIVE1, KEEPALIVE2) |
| **Movement** | Instant (3-state: STOP/FORWARD/REVERSE) | Instant (3-state: STOP/UP/DOWN) | Instant (binary ON/OFF) |
| **Checkpoints** | 2 (before INIT, after INIT) | 2 (before INIT, after INIT) | 2 (before INIT, after INIT) |
| **Error Modes** | ERROR1, ERROR2 | ERROR1, ERROR2 | ERROR1, ERROR2 |
| **Timeout Modes** | TIMEOUT1, TIMEOUT2 | TIMEOUT1, TIMEOUT2 | TIMEOUT1, TIMEOUT2 |
| **Interrupt Modes** | INTERRUPT1, INTERRUPT2 | INTERRUPT1, INTERRUPT2 | INTERRUPT1, INTERRUPT2 |
| **State Variables** | 1 (trash_conveyor_on: 0/1/2) | 1 (STATUS_SCREEN_ON: 0/1/2) | 1 (STATUS_PUMP_ON: 0/1) |
| **State Values** | 3 states (STOP/FORWARD/REVERSE) | 3 states (STOP/UP/DOWN) | 2 states (OFF/ON) |
| **ACK Types** | 6 (same) | 6 (same) | 6 (same) |
| **data_stream Timing** | After Phase 2 | After Phase 2 | After Phase 2 |
| **Complexity** | Medium (bidirectional belt) | Medium (vertical movement) | Medium (binary state) |
| **Execution Time** | Fixed (8-26 seconds) | Fixed (8-26 seconds) | Fixed (8-26 seconds) |
| **Physical Motion** | Horizontal belt transport | Vertical screen lift | Rotational pump impeller |

---

## Future Improvement Areas

### 1. **Speed Control**
- **Current:** Binary ON/OFF only
- **Improvement:**
  - Variable speed control (VFD)
  - Speed percentage (0-100%)
  - Load-based speed adjustment
  - Energy optimization

### 2. **Belt Position Tracking**
- **Current:** No position feedback
- **Improvement:**
  - Encoder for belt position
  - Distance traveled tracking
  - Slip detection
  - Alignment monitoring

### 3. **Load Monitoring**
- **Current:** No load tracking
- **Improvement:**
  - Motor current monitoring
  - Weight measurement
  - Overload detection
  - Debris volume estimation

### 4. **Automated Operation**
- **Current:** Manual commands only
- **Improvement:**
  - Auto-start when screen lifts debris
  - Continuous operation mode
  - Scheduled intervals
  - Container level integration

### 5. **Multi-Conveyor System**
- **Current:** Independent operation
- **Improvement:**
  - Cascade control (multiple conveyors)
  - Load balancing
  - Backup conveyor activation
  - Synchronized operation

### 6. **Debris Classification**
- **Current:** No debris analysis
- **Improvement:**
  - Camera-based detection
  - Debris type identification
  - Volume calculation
  - Sorting mechanism

### 7. **Maintenance Prediction**
- **Current:** No predictive analytics
- **Improvement:**
  - Operating hours tracking
  - Belt wear detection
  - Bearing temperature monitoring
  - Maintenance scheduling

### 8. **Safety Features**
- **Current:** Basic error flag
- **Improvement:**
  - Emergency pull cord
  - Belt misalignment detection
  - Guard interlock switches
  - Automatic stop on jam

---

## Dependencies

### Flow Variables
- `_stations` - Station configuration map
- `_device_templates` - Device template definitions

### Input Topics
- `data_command/{stationCode}/trash_conveyor` - Command input

### Output Topics
- `data_ack/{stationCode}/trash_conveyor` - Acknowledgment output (port 1)
- Simulation trigger (port 2) - Triggers data_stream publish

---

## Summary

The Command TRASH_CONVEYOR function provides realistic simulation of trash conveyor belt control with three-state bidirectional operation (STOP/FORWARD/REVERSE), comprehensive error handling, and robust timing patterns. The two-checkpoint design allows fine-grained control over failure scenarios, making it suitable for testing automated waste handling systems in water treatment facilities.

**Key Characteristics:**
- ✅ Realistic timing with random KEEPALIVE counts (1-3 per phase, ENABLED)
- ✅ Three-state bidirectional control (STOP/FORWARD/REVERSE)
- ✅ Comprehensive error handling (8 failure modes including STATION_NOT_FOUND, MACHINE_NOT_FOUND)
- ✅ **Dual ERROR2 triggering**: Explicit mode for testing + Implicit via ERROR flag for real errors
- ✅ State isolation per device via context prefix
- ✅ data_stream synchronization
- ✅ Debug tracking with execution IDs
- ✅ Device validation before processing
- ✅ **Duplicate command prevention** (v4.5.0) - 7-day TTL registry with silent rejection
- ✅ **FIFO queue protection** (v4.6.0) - Only one in-progress command per device with error rejection
- ✅ **Registry completion timing fix** (v4.5.1) - Immediate completion, delayed ACK sending (prevents race conditions)
- ✅ **Timestamp fix** (v1.4) - Factory function captures timestamp at send time
- ⚠️ No speed control (VFD)
- ⚠️ No belt position tracking
- ⚠️ No load/weight monitoring
- ⚠️ No automated operation modes
- ⚠️ No multi-conveyor coordination

---

**End of Documentation**
