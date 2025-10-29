# Command WATER_GATE - Logic & Scenarios Documentation

**Version:** v4.0-COMPLETE-2025-10-28
**Node ID:** f46b1a783d51f253
**File:** [functions/command-water-gate.js](functions/command-water-gate.js)

---

## Overview

The Command WATER_GATE function simulates a realistic water gate control system with progressive movement simulation, multiple checkpoint validation, and comprehensive error handling. Unlike the simpler WATER_PUMP, the WATER_GATE includes an **ACKNOWLEDGE loop** that simulates gradual gate movement from current position to target position.

---

## Core Concepts

### 1. **Execution Flow Context**
- **Context Prefix:** `prev_{serial}` (e.g., `prev_STATION888-001-WATERGATE`)
- **Execution ID:** `{msg.payload.id}_{timestamp}` for tracking individual command executions
- **Timing:** Uses `setTimeout` for realistic 3-second intervals between messages

### 2. **Key Flow Variables**

| Variable | Type | Purpose |
|----------|------|---------|
| `{ctxPrefix}_MODE` | String | Operating mode (NORMAL, ERROR, TIMEOUT1-3, INTERRUPT1-3, DISCARDED) |
| `{ctxPrefix}_ERROR` | Number | Error flag (0 = no error, 1 = error present) |
| `{ctxPrefix}_SENSOR_DOOR_LEVEL` | Number | Current gate position in cm |
| `{ctxPrefix}_SENSOR_TARGET_DOOR_LEVEL` | Number | Target gate position in cm |
| `{ctxPrefix}_STATUS_GATE_ON` | Number | Gate movement status (0 = stopped, 1 = opening, 2 = closing) |
| `{ctxPrefix}_STATUS_FULLY_OPEN` | Number | Fully open indicator (0 = no, 1 = yes) |
| `{ctxPrefix}_STATUS_FULLY_CLOSE` | Number | Fully closed indicator (0 = no, 1 = yes) |
| `{ctxPrefix}_GATE_HEIGHT` | Number | Maximum gate height in cm (default: 100) |

### 3. **Message Structure**

#### Input Command (data_command topic)
```json
{
  "id": "cmd-12345",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 50
}
```

#### Output Acknowledgment (data_ack topic)
```json
{
  "id": "cmd-12345",
  "status_command": "KEEPALIVE|INITIATED|ACKNOWLEDGE|SUCCESS|ERROR|...",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "timestamp": 1730000000000,
  "target_door_level": 50,
  "sensor_door_level": 35,
  "status_fully_open": 0,
  "status_fully_close": 0,
  "_debug_execution_id": "cmd-12345_1730000000000"
}
```

---

## Validation & Error Handling

### Pre-Processing Validations

#### 1. **Status Validation** (Lines 142-147)
```javascript
if (msg.payload.status !== 'CREATED') {
    sendAck('WRONG_COMMAND', 0, executionId);
    return null;
}
```
- **Response:** `WRONG_COMMAND` (immediate)
- **No state changes**

#### 2. **Station Configuration Validation** (Lines 149-157)
```javascript
if (!stationConfig) {
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}
```
- **Response:** `MACHINE_NOT_FOUND` (immediate)
- **Checks:** Station exists in `_stations` flow variable

#### 3. **Device/Machine Validation** (Lines 159-177)
```javascript
if (!deviceExists) {
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}
```
- **Response:** `MACHINE_NOT_FOUND` (immediate)
- **Checks:** Device with matching `commu_id` exists in station

### Initial Status Calculation (Lines 198-211)
```javascript
const initialDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL") || 0;
const initialGateHeight = flow.get(ctxPrefix + "_GATE_HEIGHT") || 100;

const initialFullyOpen = initialDoorLevel >= initialGateHeight ? 1 : 0;
const initialFullyClose = initialDoorLevel <= tolerance ? 1 : 0;

flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", initialFullyOpen);
flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", initialFullyClose);
```
- **Purpose:** Set initial fully_open/fully_close status based on current gate position
- **Tolerance:** 1 cm (gate considered closed if ≤1cm)

---

## Execution Phases

### **Phase 1: Initial KEEPALIVEs** (Lines 256-265)
- **Duration:** Random 1-3 KEEPALIVEs × 3 seconds = 3-9 seconds
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Purpose:** Simulate command processing startup
- **End Time:** `phase1End = phase1Count * 3000`

### **Phase 2: Post-INITIATED KEEPALIVEs** (Lines 294-312)
- **Duration:** Random 1-3 KEEPALIVEs × 3 seconds = 3-9 seconds
- **Messages:** `KEEPALIVE` sent every 3 seconds
- **Preceded by:** `INITIATED` message
- **Purpose:** Simulate gate preparation before movement
- **End Time:** `phase2End = phase1End + 3000 + (phase2Count * 3000)`

### **Phase 3: ACKNOWLEDGE Loop (Gate Movement)** (Lines 338-558)
- **Duration:** Variable based on distance to target (3 seconds per iteration)
- **Messages:** `ACKNOWLEDGE` sent every 3 seconds during movement
- **Movement:** Random 10-20 cm per iteration
- **Interruption Checks:** At random time (0-3000ms) during each iteration
- **Purpose:** Simulate progressive gate movement with real-time monitoring

### **Phase 4: Final Status** (Lines 566-614)
- **Timing:** After ACKNOWLEDGE loop completes
- **Actions:**
  1. Stop gate movement (`STATUS_GATE_ON` = 0)
  2. Update fully_open/fully_close status
  3. Trigger `data_stream` publish (1s delay)
  4. Send `SUCCESS` ACK (2s delay, 1s after data_stream)

---

## Operating Modes & Scenarios

### **Checkpoint 1: Before INITIATED** (Lines 267-287)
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
- **Use Case:** Command times out before gate initiation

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

### **Checkpoint 2: After INITIATED, Before Movement** (Lines 314-336)
Pre-movement validation that occurs after INITIATED but before ACKNOWLEDGE loop.

#### Mode: **INTERRUPT2**
- **When:** MODE = 'INTERRUPT2'
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=12-24s  → INTERRUPT (final)
  ```
- **Response:** `INTERRUPT`
- **State Changes:** None
- **data_stream:** Not triggered
- **Gate Position:** Unchanged
- **Use Case:** Command interrupted after initiation but before gate starts moving

#### Mode: **TIMEOUT2**
- **When:** MODE = 'TIMEOUT2'
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=12-24s  → TIMEOUT (final)
  ```
- **Response:** `TIMEOUT`
- **State Changes:** None
- **data_stream:** Not triggered
- **Gate Position:** Unchanged
- **Use Case:** Timeout during gate preparation phase

#### Mode: **NORMAL** + **ERROR** Flag (Pre-Movement)
- **When:** MODE = 'NORMAL' AND `{ctxPrefix}_ERROR` = 1
- **Timeline:**
  ```
  t=0s      → Command received
  t=3-9s    → KEEPALIVEs (Phase 1)
  t=6-12s   → INITIATED
  t=9-21s   → KEEPALIVEs (Phase 2)
  t=12-24s  → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:** None
- **data_stream:** Not triggered
- **Gate Position:** Unchanged
- **Use Case:** Error detected before gate movement begins (sensor failure, motor offline, etc.)

---

### **Checkpoint 3: During Movement** (Lines 400-536)
Dynamic checks that occur during the ACKNOWLEDGE loop (gate movement).

#### Mode: **ERROR** (During Movement)
- **When:** `{ctxPrefix}_ERROR` changes to 1 during movement
- **Check Timing:** Random time (0-3000ms) during each iteration
- **Timeline:**
  ```
  t=0s         → Command received
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12-24s     → ACKNOWLEDGE #1 (gate moving)
  t=15-27s     → ACKNOWLEDGE #2 (gate moving)
  t=16-28s     → ERROR detected! (random time)
  t=16.5-28.5s → data_stream (partial position)
  t=17.5-29.5s → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:**
  - Gate stops at **previous** position (before current iteration)
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = current position (to stop simulation)
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position
- **Gate Position:** Stopped mid-movement
- **Use Case:** Motor failure, obstacle detected, sensor malfunction during movement

#### Mode: **INTERRUPT3**
- **When:** MODE changes to 'INTERRUPT3' during movement
- **Check Timing:** Random time (0-3000ms) during each iteration
- **Timeline:**
  ```
  t=0s         → Command received
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12-24s     → ACKNOWLEDGE #1 (gate at 30cm)
  t=15-27s     → ACKNOWLEDGE #2 (gate at 45cm)
  t=16-28s     → INTERRUPT3 mode set! (random time)
  t=16.5-28.5s → data_stream (gate at 45cm)
  t=17.5-29.5s → INTERRUPT (final)
  ```
- **Response:** `INTERRUPT`
- **State Changes:**
  - Gate stops at **previous** position
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = current position
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position
- **Gate Position:** Stopped mid-movement
- **Use Case:** User cancels command while gate is moving, emergency stop triggered

#### Mode: **TIMEOUT3**
- **When:** MODE changes to 'TIMEOUT3' during movement
- **Check Timing:** Random time (0-3000ms) during each iteration
- **Timeline:**
  ```
  t=0s         → Command received
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12-24s     → ACKNOWLEDGE #1 (gate at 20cm)
  t=15-27s     → ACKNOWLEDGE #2 (gate at 35cm)
  t=18-30s     → ACKNOWLEDGE #3 (gate at 50cm)
  t=20-32s     → TIMEOUT3 mode set! (random time)
  t=20.5-32.5s → data_stream (gate at 50cm)
  t=21.5-33.5s → TIMEOUT (final)
  ```
- **Response:** `TIMEOUT`
- **State Changes:**
  - Gate stops at **previous** position
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = current position
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position
- **Gate Position:** Stopped mid-movement
- **Use Case:** Movement timeout (gate too slow, mechanical resistance)

#### Mode: **NORMAL** (Successful Movement)
- **When:** MODE = 'NORMAL' AND no errors/interrupts
- **Timeline:**
  ```
  t=0s         → Command received
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12-24s     → ACKNOWLEDGE #1 (gate at 15cm, moving)
  t=15-27s     → ACKNOWLEDGE #2 (gate at 30cm, moving)
  t=18-30s     → ACKNOWLEDGE #3 (gate at 45cm, moving)
  t=21-33s     → ACKNOWLEDGE #4 (gate at 50cm, at target)
  t=24-36s     → STATUS_GATE_ON = 0 (stopped)
  t=25-37s     → data_stream (gate at target)
  t=26-38s     → SUCCESS (final)
  ```
- **Response:** `SUCCESS`
- **State Changes:**
  - Gate reaches target position
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_DOOR_LEVEL` = target
  - Fully_open/fully_close updated based on final position
- **data_stream:** Triggered with gate at **target** position
- **Gate Position:** At target
- **Use Case:** Normal successful gate movement

---

## ACKNOWLEDGE Loop Deep Dive

### Loop Logic (Lines 371-558)

```javascript
while (Math.abs(targetDoorLevel - currentDoorLevel) > tolerance && iterationCount < maxIterations) {
    // Random step: 10-20 cm per iteration
    const step = Math.floor(Math.random() * 11) + 10;

    // Calculate next position
    if (targetDoorLevel > currentDoorLevel) {
        nextDoorLevel = Math.min(currentDoorLevel + step, targetDoorLevel);
        statusGateOn = 1; // opening
    } else {
        nextDoorLevel = Math.max(currentDoorLevel - step, targetDoorLevel);
        statusGateOn = 2; // closing
    }

    // Schedule interruption check at RANDOM time (0-3000ms)
    setTimeout(() => {
        // Check for ERROR, INTERRUPT3, TIMEOUT3
        // If interruption: gate stops at PREVIOUS position
        // If no interruption: gate moves to NEXT position
    }, delayForThisIteration + randomCheckDelay);

    // Schedule ACKNOWLEDGE at EXACTLY 3s mark
    setTimeout(() => {
        sendAck('ACKNOWLEDGE', 0, executionId);
    }, delayForThisIteration);

    iterationCount++;
    currentDelay += 3000;
}
```

### Key Characteristics

#### 1. **Progressive Movement**
- Gate moves incrementally, not instantly
- Each iteration: 10-20 cm (random)
- Realistic simulation of physical gate movement

#### 2. **Tolerance-Based Completion**
- Loop continues while `|target - current| > 1cm`
- Gate considered "at target" within 1cm tolerance
- Prevents infinite loops from rounding errors

#### 3. **Random Interruption Timing**
- Interruption checks happen at **random** time (0-3000ms) within each 3s iteration
- ACKNOWLEDGE always sent at **exactly** 3s mark
- Simulates real-world asynchronous error detection

#### 4. **Previous Position Stopping**
- When interrupted, gate stops at **previous** position (not next position)
- Simulates physical inertia (gate can't instantly reverse)
- Example:
  ```
  Gate at 30cm → Moving to 45cm → ERROR at t+1.5s → Gate stops at 30cm
  ```

#### 5. **State Synchronization**
- `sendAck()` reads **current** values from flow context
- ACK messages always reflect **latest** gate position
- Fully_open/fully_close status updated with each movement

### Loop Termination Conditions

1. **Target Reached:** `|target - current| ≤ tolerance`
2. **Max Iterations:** `iterationCount >= 100` (safety limit)
3. **Interrupted:** ERROR, INTERRUPT3, or TIMEOUT3 detected
4. **Already Interrupted:** `wasInterrupted` flag prevents duplicate stops

---

## Helper Functions

### **sendAck(status, delayMs, execId)** (Lines 94-129)
Sends acknowledgment messages to `data_ack/{stationCode}/{measurement}` topic.

**Special Behavior:**
- **Reads dynamic values** from flow context (door_level, fully_open, fully_close)
- ACK messages **always** reflect current gate state
- Critical for ACKNOWLEDGE loop to report progressive movement

**Parameters:**
- `status` - Status command (KEEPALIVE, INITIATED, ACKNOWLEDGE, SUCCESS, ERROR, etc.)
- `delayMs` - Delay in milliseconds before sending
- `execId` - Execution ID for tracking

**Payload Includes:**
```javascript
{
    sensor_door_level: flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL"),
    status_fully_open: flow.get(ctxPrefix + "_STATUS_FULLY_OPEN"),
    status_fully_close: flow.get(ctxPrefix + "_STATUS_FULLY_CLOSE"),
    target_door_level: msg.payload.target_door_level
}
```

### **triggerDataStreamPublish(...)** (Lines 13-92)
Triggers data_stream publish by sending message to simulation nodes.

**Parameters:**
- `stationId` - Station identifier
- `serial` - Device serial number
- `measurement` - Measurement type (WATER_GATE)
- `delayMs` - Delay before triggering
- `execId` - Execution ID

**Behavior:**
- Same as WATER_PUMP implementation
- Looks up device configuration and templates
- Excludes offline sensors
- Respects `simulate_mode` setting

---

## Timing Examples

### Example 1: NORMAL Success - Short Distance (10cm → 30cm)
```
Current: 10cm, Target: 30cm, Distance: 20cm

t=0ms     → Command received
t=0ms     → KEEPALIVE #1
t=3000ms  → KEEPALIVE #2
t=6000ms  → INITIATED
t=6000ms  → KEEPALIVE #1
t=9000ms  → KEEPALIVE #2
t=12000ms → ACKNOWLEDGE #1 (gate moves 10→25cm)
t=15000ms → ACKNOWLEDGE #2 (gate moves 25→30cm)
t=18000ms → STATUS_GATE_ON = 0 (stopped)
t=19000ms → data_stream (gate at 30cm)
t=20000ms → SUCCESS
Total: ~20 seconds
```

### Example 2: NORMAL Success - Long Distance (0cm → 100cm)
```
Current: 0cm, Target: 100cm, Distance: 100cm

t=0ms     → Command received
t=3000ms  → INITIATED
t=6000ms  → ACKNOWLEDGE #1 (0→15cm)
t=9000ms  → ACKNOWLEDGE #2 (15→30cm)
t=12000ms → ACKNOWLEDGE #3 (30→50cm)
t=15000ms → ACKNOWLEDGE #4 (50→65cm)
t=18000ms → ACKNOWLEDGE #5 (65→80cm)
t=21000ms → ACKNOWLEDGE #6 (80→95cm)
t=24000ms → ACKNOWLEDGE #7 (95→100cm)
t=27000ms → SUCCESS
Total: ~27 seconds (7 iterations)
```

### Example 3: INTERRUPT3 During Movement
```
Current: 20cm, Target: 80cm, Distance: 60cm

t=0ms     → Command received
t=3000ms  → INITIATED
t=6000ms  → ACKNOWLEDGE #1 (20→35cm)
t=9000ms  → ACKNOWLEDGE #2 (35→50cm)
t=11500ms → MODE changed to INTERRUPT3! (random time)
t=12500ms → data_stream (gate at 50cm - previous position)
t=13500ms → INTERRUPT
Gate final position: 50cm (stopped mid-movement)
Total: ~13.5 seconds
```

### Example 4: ERROR Pre-Movement
```
Current: 40cm, Target: 60cm, ERROR = 1

t=0ms    → Command received
t=3000ms → INITIATED
t=6000ms → ERROR (pre-movement check)
Gate position: 40cm (unchanged)
Total: ~6 seconds
```

---

## Testing Scenarios

### Scenario 1: Open Gate from Closed (0cm → 100cm)
```javascript
// Setup
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 0);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command
{
  "id": "cmd-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 100
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - ACKNOWLEDGE loop: ~6-10 iterations (100cm / 10-20cm steps)
// - Each iteration: 3 seconds
// - Gate opens progressively: 0→15→30→45→60→75→90→100
// - STATUS_GATE_ON = 1 (opening) during movement
// - STATUS_FULLY_OPEN = 1 at completion
// - data_stream triggered at 100cm
// - SUCCESS sent
```

### Scenario 2: Close Gate Halfway with Interrupt (80cm → 40cm, INTERRUPT3)
```javascript
// Setup
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 80);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command
{
  "id": "cmd-002",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 40
}

// During execution (e.g., after 2 iterations):
flow.set('prev_STATION888-001-WATERGATE_MODE', 'INTERRUPT3');

// Expected Result
// - Gate starts closing: 80→65→50→...
// - After INTERRUPT3 set (random time in iteration):
//   - Gate stops at last confirmed position (e.g., 50cm)
//   - STATUS_GATE_ON = 0 (stopped)
//   - SENSOR_TARGET_DOOR_LEVEL = 50 (updated to stop simulation)
//   - data_stream triggered at 50cm
//   - INTERRUPT sent
// - Gate NOT at target (stopped mid-movement)
```

### Scenario 3: Pre-Movement Error (50cm → 70cm, ERROR flag)
```javascript
// Setup
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 1);  // Error present
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 50);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command
{
  "id": "cmd-003",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 70
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - ERROR sent (pre-movement check)
// - NO ACKNOWLEDGE loop
// - Gate position unchanged at 50cm
// - NO data_stream
// - NO state updates
```

### Scenario 4: Error During Movement
```javascript
// Setup
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 30);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command
{
  "id": "cmd-004",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 90
}

// During ACKNOWLEDGE loop (e.g., iteration 2):
flow.set('prev_STATION888-001-WATERGATE_ERROR', 1);

// Expected Result
// - Gate starts moving: 30→45→60→...
// - ERROR detected during movement (random time)
// - Gate stops at previous position (e.g., 60cm)
// - STATUS_GATE_ON = 0 (stopped)
// - SENSOR_TARGET_DOOR_LEVEL = 60 (to stop simulation)
// - data_stream triggered at 60cm (partial position)
// - ERROR sent
// - wasInterrupted flag prevents SUCCESS
```

### Scenario 5: Tiny Movement (48cm → 52cm)
```javascript
// Setup
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 48);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command
{
  "id": "cmd-005",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 52
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - ACKNOWLEDGE loop: 1 iteration (4cm distance, one 10cm step reaches target)
// - Gate moves: 48→52cm
// - SUCCESS sent
// - Total time: ~12-18 seconds
```

### Scenario 6: Already at Target (50cm → 50cm)
```javascript
// Setup
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 50);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command
{
  "id": "cmd-006",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 50
}

// Expected Result
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - ACKNOWLEDGE loop: 0 iterations (already within tolerance)
// - Gate doesn't move (already at target)
// - STATUS_GATE_ON = 0 (remains stopped)
// - data_stream triggered at 50cm
// - SUCCESS sent immediately after Phase 2
```

---

## State Machine Diagram

```
                 [Command Received]
                        |
                        v
              ┌─────────────────────┐
              │  STATUS VALIDATION  │
              └─────────────────────┘
                 |             |
          [CREATED]      [Other]
                 |             |
                 v             v
            ┌────────┐   [WRONG_COMMAND]
            │ PHASE 1│        EXIT
            │KEEPALIVEs│
            └────────┘
                 |
                 v
         ┌───────────────────────────────┐
         │   CHECKPOINT 1 (Before INIT)   │
         │  INTERRUPT1, TIMEOUT1, DISCARD │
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
    │ CHECKPOINT 2 (Pre-Movement)      │
    │ INTERRUPT2, TIMEOUT2, ERROR      │
    └──────────────────────────────────┘
         |                      |
    [No Error]            [Error/Timeout]
         |                      |
         v                      v
   ┌───────────┐         [EXIT with ACK]
   │ ACKNOWLEDGE│
   │   LOOP    │
   │  (Phase 3)│
   └───────────┘
         |
         v
   ┌──────────────────────────────────┐
   │ CHECKPOINT 3 (During Movement)   │
   │ ERROR, INTERRUPT3, TIMEOUT3      │
   │  (checked at random time each    │
   │   iteration)                     │
   └──────────────────────────────────┘
      |                            |
  [Continue]                  [Interrupt]
      |                            |
      v                            v
  [Gate Moves]              [Stop at Previous]
      |                            |
      v                            v
  [ACKNOWLEDGE]            [data_stream + ERROR/
   sent every 3s            INTERRUPT/TIMEOUT]
      |                            |
      v                            |
  [Target Reached?]                |
   YES |     NO |                  |
      v        └─────────┐         |
  ┌────────┐            │         |
  │ SUCCESS│            │         |
  │        │◄───────────┘         │
  └────────┘                      │
      |                           │
      v                           v
 [Gate at Target]        [Gate at Partial]
      |                           |
      v                           v
 [data_stream]           [data_stream]
      |                           |
      v                           v
  [SUCCESS ACK]          [ERROR/INTERRUPT/
                          TIMEOUT ACK]
```

---

## Future Improvement Areas

### 1. **Movement Acceleration/Deceleration**
- **Current:** Constant random speed (10-20 cm/iteration)
- **Improvement:**
  - Acceleration phase at start (slower initial movement)
  - Deceleration phase near target (slower final approach)
  - More realistic physical simulation
  - Configurable speed profiles per device

### 2. **Obstacle Detection**
- **Current:** Binary ERROR flag only
- **Improvement:**
  - Obstacle detection during movement
  - Automatic retry after clearing obstacle
  - Partial movement success reporting
  - Obstacle position logging

### 3. **Movement Optimization**
- **Current:** Always moves from current to target
- **Improvement:**
  - Path planning for multiple commands
  - Minimize unnecessary movements
  - Energy-efficient positioning
  - Pre-positioning for predicted commands

### 4. **Tolerance Configuration**
- **Current:** Hardcoded 1cm tolerance
- **Improvement:**
  - Device-specific tolerance values
  - Tolerance from device template
  - Dynamic tolerance based on target precision
  - Calibration mode for tolerance tuning

### 5. **Movement Validation**
- **Current:** No feedback verification
- **Improvement:**
  - Sensor feedback during movement
  - Detect stuck/jammed gates
  - Verify position matches command
  - Report discrepancies

### 6. **Concurrent Command Handling**
- **Current:** Each command independent
- **Improvement:**
  - Queue multiple commands
  - Update target mid-movement
  - Priority system for emergency commands
  - Cancel/supersede previous commands

### 7. **Energy Monitoring**
- **Current:** No power tracking
- **Improvement:**
  - Track energy consumption per movement
  - Report battery level for remote gates
  - Power-saving modes
  - Maintenance alerts based on usage

### 8. **Position History**
- **Current:** Only current position tracked
- **Improvement:**
  - Movement history log
  - Position timeline for debugging
  - Statistical analysis (speed, accuracy)
  - Performance degradation detection

### 9. **Checkpoint Timing Refinement**
- **Current:** Random 0-3000ms check timing
- **Improvement:**
  - Configurable check intervals
  - More frequent checks near target
  - Adaptive timing based on distance
  - Priority checks for critical errors

### 10. **ACKNOWLEDGE Message Detail**
- **Current:** Basic position info
- **Improvement:**
  - Movement velocity in ACK
  - Estimated time to target
  - Movement quality metrics
  - Obstacle warnings

### 11. **Error Recovery**
- **Current:** Error stops movement permanently
- **Improvement:**
  - Automatic retry for transient errors
  - Error classification (recoverable vs fatal)
  - Fallback positions for errors
  - Manual intervention requests

### 12. **Safety Limits**
- **Current:** Max 100 iterations safety limit
- **Improvement:**
  - Configurable iteration limits
  - Timeout based on expected duration
  - Position limits (min/max safe range)
  - Speed limits for safety

### 13. **wasInterrupted Flag Management**
- **Current:** Single flag for all interruptions
- **Improvement:**
  - Interruption type tracking
  - Multiple interruption handling
  - Interruption timestamp logging
  - Recovery state management

### 14. **Target Validation**
- **Current:** No validation of target position
- **Improvement:**
  - Validate target within gate height
  - Prevent impossible positions
  - Suggest nearest valid target
  - Warning for unusual targets

### 15. **Simulation vs Production Mode**
- **Current:** Behavior same in both modes
- **Improvement:**
  - Production mode with actual hardware feedback
  - Simulation mode for testing
  - Hybrid mode (real sensors, simulated actuators)
  - Mode-specific timing adjustments

---

## Comparison: WATER_GATE vs WATER_PUMP

| Feature | WATER_GATE | WATER_PUMP |
|---------|-----------|-----------|
| **Phases** | 3 (KEEPALIVE1, KEEPALIVE2, ACKNOWLEDGE) | 2 (KEEPALIVE1, KEEPALIVE2) |
| **Movement** | Progressive (ACKNOWLEDGE loop) | Instant (binary ON/OFF) |
| **Checkpoints** | 3 (before INIT, pre-move, during-move) | 2 (before INIT, after INIT) |
| **Error Modes** | ERROR (pre + during movement) | ERROR1, ERROR2 |
| **Timeout Modes** | TIMEOUT1, TIMEOUT2, TIMEOUT3 | TIMEOUT1, TIMEOUT2 |
| **Interrupt Modes** | INTERRUPT1, INTERRUPT2, INTERRUPT3 | INTERRUPT1, INTERRUPT2 |
| **State Variables** | 5 (position, target, on/off, fully_open, fully_close) | 1 (on/off) |
| **ACK Types** | 7 (KEEPALIVE, INITIATED, ACKNOWLEDGE, SUCCESS, ERROR, TIMEOUT, INTERRUPT) | 6 (no ACKNOWLEDGE) |
| **data_stream Timing** | After movement completion/interruption | After Phase 2 or on error |
| **Complexity** | High (progressive simulation) | Medium (binary state) |
| **Execution Time** | Variable (6-40+ seconds) | Fixed (8-26 seconds) |
| **Real-time Monitoring** | Yes (ACKNOWLEDGE every 3s) | No (only final status) |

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

The Command WATER_GATE function provides the most sophisticated simulation in the system with its progressive movement ACKNOWLEDGE loop and three-checkpoint validation architecture. The ability to interrupt and report position mid-movement makes it ideal for real-world gate control scenarios where precise positioning and real-time monitoring are critical.

**Key Characteristics:**
- ✅ Progressive movement simulation (ACKNOWLEDGE loop)
- ✅ Real-time position monitoring
- ✅ Three-level checkpoint validation
- ✅ Partial movement reporting on interruption
- ✅ Dynamic fully_open/fully_close calculation
- ✅ Random interruption timing (realistic)
- ✅ Previous-position stopping (physical accuracy)
- ✅ Tolerance-based completion (1cm precision)
- ⚠️ No movement validation/feedback
- ⚠️ Fixed movement speed (random 10-20cm/iteration)
- ⚠️ No obstacle detection
- ⚠️ No concurrent command handling
