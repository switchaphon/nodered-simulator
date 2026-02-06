# Command WATER_GATE - Logic & Scenarios Documentation

**Version:** v4.9-ABORT-ENHANCED-2025-11-28
**Node ID:** f46b1a783d51f253
**File:** [functions/command-water-gate.js](functions/command-water-gate.js)
**Latest Updates (v4.9):** disable_abort configuration, simplified abort status transitions, DISCARDED mode detection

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
| `{ctxPrefix}_MODE` | String | Operating mode (NORMAL, ERROR1-3, TIMEOUT1-3, INTERRUPT1-3, ABORTED, DISCARDED) |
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
- **Movement:** Random 10-20 cm per iteration (varies each iteration)
- **Interruption Checks:** At random time (0-3000ms) during each iteration
- **Movement Strategy:** Check interruption FIRST, then move if no interruption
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

#### Mode: **ERROR1** ⭐ NEW v4.2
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
- **Use Case:** Error detected during initial processing (before INITIATED sent)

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

#### Mode: **ERROR2**
- **When:** MODE = 'ERROR2'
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
- **Use Case:** Error detected after initiation but before gate movement begins (pre-movement checks failed)

#### Mode: **NORMAL** + **ERROR** Flag (Pre-Movement) - LEGACY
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

**Random Interruption Timing Strategy:**
- Each iteration has TWO setTimeout callbacks:
  1. **Interruption check** at random time: `delayForThisIteration + randomCheckDelay` (0-3000ms)
  2. **ACKNOWLEDGE message** at fixed time: `delayForThisIteration` (exactly 3s)
- Interruption check happens BEFORE gate movement
- If interrupted: gate stays at previous position, ACKNOWLEDGE skipped
- If not interrupted: gate moves to next position, ACKNOWLEDGE sent

**Auto-Trigger Feature** 
- When ERROR3/INTERRUPT3/TIMEOUT3 mode is set at command start:
  - System automatically calculates estimated iterations needed
  - Randomly selects which iteration to trigger the mode
  - No need for setTimeout - just set the mode once!
- Example: Gate closing 200→100cm (~7 iterations)
  - System randomly picks iteration #4
  - ERROR3 triggers during iteration #4 at random time (0-3000ms)

#### Mode: **ERROR3**
- **When:** MODE = 'ERROR3' (with auto-trigger)
- **Check Timing:** Random time (0-3000ms) during randomly selected iteration
- **Timeline:**
  ```
  t=0s         → Command received (MODE set to ERROR3)
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12s        → ACKNOWLEDGE #1 sent (gate at 185cm)
  t=15s        → ACKNOWLEDGE #2 sent (gate at 170cm)
  t=18s        → ACKNOWLEDGE #3 sent (gate at 155cm)
  t=19.8s      → Random check #4 (at 1800ms into iteration)
                  → ERROR3 auto-triggered! (selected iteration #4)
                  → Gate stops at 155cm (previous position)
  t=20.8s      → data_stream (gate at 155cm)
  t=21.8s      → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:**
  - Gate stops at **previous** position (before this iteration would have moved it)
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = previous position (to stop simulation)
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position (previous confirmed position)
- **Gate Position:** Stopped at last confirmed position
- **Use Case:** Simulating random error occurrence during gate movement

#### Mode: **ERROR** (Legacy _ERROR Flag During Movement)
- **When:** `{ctxPrefix}_ERROR` changes to 1 during movement (backward compatibility)
- **Check Timing:** Random time (0-3000ms) during each iteration
- **Timeline:**
  ```
  t=0s         → Command received
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12s        → ACKNOWLEDGE #1 sent (gate at 15cm)
  t=13.2s      → Random check #2 (at 1200ms into iteration)
  t=15s        → ACKNOWLEDGE #2 sent (gate at 30cm)
  t=16.7s      → Random check #3 (at 1700ms into iteration)
                  → ERROR detected!
                  → Gate stops at 30cm (previous position, before next move)
  t=17.7s      → data_stream (gate at 30cm)
  t=18.7s      → ERROR (final)
  ```
- **Response:** `ERROR`
- **State Changes:**
  - Gate stops at **previous** position (before this iteration would have moved it)
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = previous position (to stop simulation)
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position (previous confirmed position)
- **Gate Position:** Stopped at last confirmed position (not mid-movement)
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
  t=12s        → ACKNOWLEDGE #1 sent (gate at 30cm)
  t=14.3s      → Random check #2 (at 2300ms into iteration)
  t=15s        → ACKNOWLEDGE #2 sent (gate at 45cm)
  t=15.8s      → Random check #3 (at 800ms into iteration)
                  → INTERRUPT3 mode detected!
                  → Gate stops at 45cm (previous position)
  t=16.8s      → data_stream (gate at 45cm)
  t=17.8s      → INTERRUPT (final)
  ```
- **Response:** `INTERRUPT`
- **State Changes:**
  - Gate stops at **previous** position (last confirmed position)
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = previous position
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position (previous confirmed position)
- **Gate Position:** Stopped at last confirmed position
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
  t=12s        → ACKNOWLEDGE #1 sent (gate at 20cm)
  t=13.9s      → Random check #2 (at 1900ms into iteration)
  t=15s        → ACKNOWLEDGE #2 sent (gate at 35cm)
  t=16.1s      → Random check #3 (at 1100ms into iteration)
  t=18s        → ACKNOWLEDGE #3 sent (gate at 50cm)
  t=20.5s      → Random check #4 (at 2500ms into iteration)
                  → TIMEOUT3 mode detected!
                  → Gate stops at 50cm (previous position)
  t=21.5s      → data_stream (gate at 50cm)
  t=22.5s      → TIMEOUT (final)
  ```
- **Response:** `TIMEOUT`
- **State Changes:**
  - Gate stops at **previous** position (last confirmed position)
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = previous position
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position (previous confirmed position)
- **Gate Position:** Stopped at last confirmed position
- **Use Case:** Movement timeout (gate too slow, mechanical resistance)

#### Mode: **ABORTED** ⭐ NEW v4.9
- **When:** MODE changes to 'ABORTED' during movement (triggered by abort command)
- **Check Timing:** Random time (0-3000ms) during each iteration
- **Timeline:**
  ```
  t=0s         → Original command received (Cmd1)
  t=3-9s       → KEEPALIVEs (Phase 1)
  t=6-12s      → INITIATED
  t=9-21s      → KEEPALIVEs (Phase 2)
  t=12s        → ACKNOWLEDGE #1 sent (gate at 15cm, moving)
  t=14.5s      → Abort command received (Cmd2, is_abort: 1)
  t=14.5s      → MODE set to 'ABORTED'
  t=15s        → ACKNOWLEDGE #2 sent (gate at 30cm)
  t=16.2s      → Random check #3 (at 1200ms into iteration)
                  → ABORTED mode detected!
                  → Gate stops at 30cm (previous position)
  t=17.2s      → data_stream (gate at 30cm)
  t=18.2s      → INTERRUPT (final)
  ```
- **Response:** `INTERRUPT` (not a new status, reuses existing INTERRUPT)
- **Triggered By:** Abort command with `is_abort: 1` flag
- **State Changes:**
  - Gate stops at **previous** position (last confirmed position)
  - `STATUS_GATE_ON` = 0 (stopped)
  - `SENSOR_TARGET_DOOR_LEVEL` = previous position
  - Fully_open/fully_close updated based on stopped position
- **data_stream:** Triggered with gate at **partial** position (previous confirmed position)
- **Gate Position:** Stopped at last confirmed position
- **Abort Command Result:** Separate abort command (Cmd2) receives SUCCESS/ERROR based on validation
- **Use Case:** User issues abort command to stop gate mid-movement, emergency stop via abort command
- **Disable Abort:** Can be disabled per device/template with `disable_abort: 1` configuration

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
    // Random step: 10-20 cm per iteration (NEW: varies each iteration)
    const step = Math.floor(Math.random() * 11) + 10;

    // Calculate next position
    if (targetDoorLevel > currentDoorLevel) {
        nextDoorLevel = Math.min(currentDoorLevel + step, targetDoorLevel);
        statusGateOn = 1; // opening
    } else {
        nextDoorLevel = Math.max(currentDoorLevel - step, targetDoorLevel);
        statusGateOn = 2; // closing
    }

    // Capture previous position (for stopping if interrupted)
    const previousDoorLevel = currentDoorLevel;

    // Random check delay: 0-3000ms
    const randomCheckDelay = Math.floor(Math.random() * 3001);

    // Schedule interruption check at RANDOM time (0-3000ms)
    setTimeout(() => {
        // Check for ERROR, INTERRUPT3, TIMEOUT3
        if (ERROR || INTERRUPT3 || TIMEOUT3) {
            // Gate stops at PREVIOUS position (before this movement)
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
            // Send error/interrupt message, skip ACKNOWLEDGE
            wasInterrupted = true;
        } else {
            // No interruption: gate moves to NEXT position
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", nextDoorLevel);
            flow.set(ctxPrefix + "_STATUS_GATE_ON", statusGateOn);
        }
    }, delayForThisIteration + randomCheckDelay);

    // Schedule ACKNOWLEDGE at EXACTLY 3s mark
    setTimeout(() => {
        if (!wasInterrupted) {
            sendAck('ACKNOWLEDGE', 0, executionId);
        }
    }, delayForThisIteration);

    iterationCount++;
    currentDelay += 3000;
}
```

### Key Characteristics

#### 1. **Progressive Movement**
- Gate moves incrementally, not instantly
- Each iteration: 10-20 cm (random, varies per iteration)
- Realistic simulation of physical gate movement
- **NEW:** Step size recalculated every iteration for more realistic variation

#### 2. **Tolerance-Based Completion**
- Loop continues while `|target - current| > 1cm`
- Gate considered "at target" within 1cm tolerance
- Prevents infinite loops from rounding errors

#### 3. **Random Interruption Timing** ⭐ NEW FEATURE
- **Two setTimeout callbacks per iteration:**
  1. **Interruption check** at random time: 0-3000ms into iteration
  2. **ACKNOWLEDGE message** at fixed time: exactly 3000ms
- Interruption checks happen **BEFORE** gate movement
- ACKNOWLEDGE only sent if no interruption detected
- Simulates real-world asynchronous error detection at unpredictable moments
- **Examples:**
  ```
  Iteration 1: Check at 500ms  → No error → Gate moves → ACK at 3000ms
  Iteration 2: Check at 2100ms → No error → Gate moves → ACK at 6000ms
  Iteration 3: Check at 1300ms → ERROR!   → Gate stops → No ACK
  ```

#### 4. **Previous Position Stopping** ⭐ ENHANCED
- When interrupted, gate stops at **previous** position (not next position)
- **Check-first strategy:** Interruption detected BEFORE movement occurs
- Simulates physical safety system (check sensors before moving)
- Example:
  ```
  t=12s: Gate at 30cm, planning to move to 45cm
  t=13.3s: Random check detects ERROR
  t=13.3s: Gate stays at 30cm (doesn't move to 45cm)
  t=14.3s: data_stream shows gate at 30cm
  t=15.3s: ERROR sent
  ```

#### 5. **State Synchronization**
- `sendAck()` reads **current** values from flow context
- ACK messages always reflect **latest** gate position
- Fully_open/fully_close status updated with each movement
- Status flags reflect real-time sensor state during movement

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

### Example 3: INTERRUPT3 During Movement (Random Check Timing)
```
Current: 20cm, Target: 80cm, Distance: 60cm

t=0ms     → Command received
t=3000ms  → INITIATED
t=4200ms  → Random check #1 (at 1200ms) - No interruption
t=6000ms  → ACKNOWLEDGE #1 (gate moved 20→35cm)
t=8900ms  → Random check #2 (at 2900ms) - No interruption
t=9000ms  → ACKNOWLEDGE #2 (gate moved 35→50cm)
t=10300ms → Random check #3 (at 1300ms) - INTERRUPT3 detected!
t=10300ms → Gate stops at 50cm (previous position, doesn't move to next)
t=11300ms → data_stream (gate at 50cm)
t=12300ms → INTERRUPT
Gate final position: 50cm (stopped at last confirmed position)
Total: ~12.3 seconds
```

### Example 4: Random Step Sizes and Check Timing ⭐ NEW
```
Current: 0cm, Target: 50cm, Distance: 50cm

t=0ms     → Command received
t=3000ms  → INITIATED
t=3700ms  → Random check #1 (at 700ms) - No interruption
            → Gate moves 0→18cm (random step: 18cm)
t=6000ms  → ACKNOWLEDGE #1 sent (gate at 18cm)
t=7200ms  → Random check #2 (at 1200ms) - No interruption
            → Gate moves 18→30cm (random step: 12cm)
t=9000ms  → ACKNOWLEDGE #2 sent (gate at 30cm)
t=11800ms → Random check #3 (at 2800ms) - No interruption
            → Gate moves 30→45cm (random step: 15cm)
t=12000ms → ACKNOWLEDGE #3 sent (gate at 45cm)
t=12900ms → Random check #4 (at 900ms) - No interruption
            → Gate moves 45→50cm (random step: 10cm, capped at target)
t=15000ms → ACKNOWLEDGE #4 sent (gate at 50cm)
t=18000ms → SUCCESS
Total: ~18 seconds (4 iterations with varying steps)
```

### Example 5: ERROR Pre-Movement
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

### Scenario 6: Abort Command During Movement ⭐ NEW v4.9
```javascript
// Setup - Start gate movement
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 0);
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Command 1 (Cmd1) - Original movement command
{
  "id": "cmd-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 100
}

// Wait 5 seconds (gate at ~30cm)

// Command 2 (Cmd2) - Abort command
{
  "id": "cmd-abort-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "is_abort": 1
}

// Expected Result
// Cmd2 (Abort):
// - Phase 1: 1-3 KEEPALIVEs
// - INITIATED sent
// - Phase 2: 1-3 KEEPALIVEs
// - SUCCESS sent (abort signal accepted)
// Cmd1 (Original):
// - Gate stops at ~30cm (previous position, not 100cm)
// - MODE changed to 'ABORTED'
// - STATUS_GATE_ON = 0 (stopped)
// - SENSOR_TARGET_DOOR_LEVEL = 30 (updated to stop simulation)
// - data_stream triggered at 30cm (partial position)
// - INTERRUPT sent (final status)
```

### Scenario 7: Abort Command - Gate Idle
```javascript
// Setup - Gate not moving
flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 50);
flow.set('prev_STATION888-001-WATERGATE_STATUS_GATE_ON', 0);  // Stopped
flow.set('prev_STATION888-001-WATERGATE_GATE_HEIGHT', 100);

// Abort Command
{
  "id": "cmd-abort-002",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "is_abort": 1
}

// Expected Result
// - ERROR sent immediately (before Phase 1)
// - error_message: "No active command to abort"
// - NO state changes
// - Gate position unchanged at 50cm
```

### Scenario 8: Abort Disabled Configuration ⭐ NEW v4.9
```javascript
// Setup - Device has abort disabled
// In managed_config.json:
{
  "device_templates": {
    "water_gate_v1": {
      "disable_abort": 1
    }
  }
}

flow.set('prev_STATION888-001-WATERGATE_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERGATE_ERROR', 0);
flow.set('prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL', 0);

// Command 1 - Start gate movement
{
  "id": "cmd-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "target_door_level": 100
}

// Wait 5 seconds

// Command 2 - Attempt abort
{
  "id": "cmd-abort-003",
  "status": "CREATED",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "STATION888",
  "measurement": "WATER_GATE",
  "is_abort": 1
}

// Expected Result
// Cmd2 (Abort):
// - ERROR sent (before Phase 1)
// - error_message: "Abort is disabled for this device"
// Cmd1 (Original):
// - Continues normally
// - Gate completes movement to 100cm
// - SUCCESS sent at target
```

### Scenario 9: Already at Target (50cm → 50cm)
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

## Version 4.1 Features: Random Interruption Timing

### Overview
Version 4.1 introduces a significant enhancement to make gate movement simulation more realistic by implementing random interruption check timing and variable step sizes.

### Key Enhancements

#### 1. **Random Interruption Check Timing**
**Before v4.1:** Interruptions checked at fixed time (start of each 3s iteration)
```
t=0s  → Check → Move → ACKNOWLEDGE
t=3s  → Check → Move → ACKNOWLEDGE
t=6s  → Check → Move → ACKNOWLEDGE
```

**After v4.1:** Interruptions checked at random time (0-3000ms into each iteration)
```
t=0s    → ACKNOWLEDGE #1
t=0.5s  → Random check (500ms)  → No error → Gate moves
t=3s    → ACKNOWLEDGE #2
t=5.2s  → Random check (2200ms) → ERROR! → Gate stops
```

**Benefits:**
- More realistic: Errors don't always occur at predictable moments
- Better testing: Each run produces different timing patterns
- Simulates asynchronous sensor readings and fault detection
- Reflects real-world unpredictability

#### 2. **Variable Step Sizes**
**Before v4.1:** Step size calculated once, same for all iterations
```javascript
const step = Math.floor(Math.random() * 11) + 10; // Fixed for all iterations
```

**After v4.1:** Step size recalculated for each iteration
```javascript
// Inside while loop
const step = Math.floor(Math.random() * 11) + 10; // New random value each time
```

**Benefits:**
- More realistic gate movement (variable speed)
- Simulates hydraulic/motor variations
- Better reflects mechanical systems with varying load

#### 3. **Check-First Movement Strategy**
**Before v4.1:** Gate moved first, then checked for interruption
```
Move gate 30→45cm → Check for error → If error, stop at 45cm
```

**After v4.1:** Check for interruption first, then move if safe
```
Check for error → If error, stop at 30cm → If no error, move 30→45cm
```

**Benefits:**
- Safety-first approach (like real systems)
- Gate doesn't overshoot before detecting errors
- More accurate final position reporting

#### 4. **Dual setTimeout Pattern**
Each iteration now uses TWO setTimeout callbacks:

```javascript
// 1. Interruption check at random time
setTimeout(() => {
    if (interrupted) {
        // Stop at previous position
    } else {
        // Move to next position
    }
}, delay + randomCheckDelay);

// 2. ACKNOWLEDGE at fixed 3s interval
setTimeout(() => {
    if (!interrupted) {
        sendAck('ACKNOWLEDGE');
    }
}, delay);
```

**Benefits:**
- Decouples error detection from message sending
- Maintains consistent 3s ACKNOWLEDGE cadence
- Allows interruption at any point during iteration

### Visual Comparison

#### Traditional Approach (Before v4.1)
```
Iteration 1:  [Check|Move|ACK] ─────── 3s ────────
Iteration 2:  [Check|Move|ACK] ─────── 3s ────────
Iteration 3:  [Check|Move|ACK] ─────── 3s ────────
              ↑ Interruption only checked here
```

#### Random Timing Approach (v4.1)
```
Iteration 1:  [───Check───|Move|────ACK] ──── 3s ────
              0.5s into iteration ↑

Iteration 2:  [──────────Check|Move|ACK] ──── 3s ────
              2.8s into iteration ↑

Iteration 3:  [─Check|Move|─────────ACK] ──── 3s ────
              0.3s into iteration ↑
              ↑ Interruption can occur anywhere in iteration
```

### Implementation Details

**Random Check Delay Calculation:**
```javascript
const randomCheckDelay = Math.floor(Math.random() * 3001); // 0-3000ms
```

**Previous Position Capture:**
```javascript
const previousDoorLevel = currentDoorLevel; // Before calculating next position
```

**Interruption Handling:**
```javascript
if (errorDetected) {
    // Gate stays at previous position (doesn't move)
    flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
    wasInterrupted = true;
}
```

### Testing Recommendations

When testing v4.1 features:

1. **Verify random timing:** Run same test multiple times, observe different interruption times
2. **Check step variation:** Monitor debug logs to see varying step sizes (10-20cm)
3. **Validate position accuracy:** Ensure gate stops at previous position when interrupted
4. **Confirm ACKNOWLEDGE timing:** Verify ACKs still sent at exactly 3s intervals

---

## Version 4.9 Features: Abort Command Enhancement

### Overview
Version 4.9 introduces comprehensive abort command functionality, allowing a new command with `is_abort: 1` flag to override and stop any currently running command for the same device (same serial).

### Abort Command Concept (Dual Command Flow)

**Two Command Interaction:**
- **Command 1 (Cmd1):** The original command that started gate movement (long-running process)
- **Command 2 (Cmd2):** The new command with `is_abort: 1` flag

**Desired Behavior:**

1. **Cmd2 Arrives:** System checks if Cmd1 is currently processing/moving the gate via Command Registry
2. **Signal:** If Cmd1 is running (still "In progress" in Command Registry), Cmd2 sets MODE to "ABORTED" to signal Cmd1 to stop
3. **Cmd2 Result:**
   - If valid and signal sent: Cmd2 returns SUCCESS immediately
   - If invalid (gate idle, wrong payload): Cmd2 returns ERROR with appropriate message
4. **Cmd1 Reaction:**
   - Cmd1 (in its async loop) detects the ABORTED signal
   - Cmd1 stops gate movement at the previous position
   - Cmd1 sends final ACK with status 'INTERRUPT' (note: uses INTERRUPT, not a new ABORT status)

### Abort Command Payload Structure

**Input Payload (Cmd2):**
```json
{
  "id": "cmd-abort-001",
  "status": "CREATED",
  "serial": "STATION-001-WATERGATE",
  "stationCode": "STATION",
  "measurement": "WATER_GATE",
  "is_abort": 1
}
```

**Note:** No `target_door_level` required for abort commands

### Abort Implementation Details

#### 1. **Abort Command Entry Point**
When `msg.payload.is_abort === 1` is detected (before Phase 1):

**Check In-Progress Commands:**
```javascript
// Search Command Registry for in-progress commands
const registry = flow.get("_command_registry") || {};
const serialCommands = registry[msg.payload.serial] || {};
let hasInProgressCommand = false;

for (const cmdId in serialCommands) {
    if (!serialCommands[cmdId].completedTime && cmdId !== msg.payload.id) {
        hasInProgressCommand = true;
        break;
    }
}
```

**Action Based on Gate State:**

| Gate Status | Action | Cmd2 Response |
|-------------|--------|---------------|
| **Idle** (no in-progress command) | None | ERROR: "No active command to abort" |
| **Abort Disabled** (disable_abort=1) | None | ERROR: "Abort is disabled for this device" |
| **Moving** (in-progress command exists) | Set MODE to 'ABORTED' | SUCCESS (after phases) |

**Abort Disabled Configuration:**
```json
{
  "device_templates": {
    "WATER_GATE_v1": {
      "disable_abort": 0  // 0=allow (default), 1=disable
    }
  }
}
```

#### 2. **Running Command Detection (Cmd1)**
The in-progress command checks for ABORTED mode at random intervals during ACKNOWLEDGE loop:

**Check Pattern:**
```javascript
// During each iteration (random time 0-3000ms)
setTimeout(() => {
    const currentMode = flow.get(ctxPrefix + "_MODE") || "NORMAL";

    if (currentMode === 'ABORTED') {
        // Stop at previous position
        flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
        flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);
        flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

        // Trigger data_stream
        triggerDataStreamPublish(stationId, serial, 'WATER_GATE', 1000, executionId);

        // Send INTERRUPT status
        sendAck('INTERRUPT', 2000, executionId);

        wasInterrupted = true;
        return;
    }
}, delayForThisIteration + randomCheckDelay);
```

### Abort Status Transitions (v4.9.0 Simplified)

**Key Characteristics:**
- ✅ No Phase 1/Phase 2 KEEPALIVEs for abort commands
- ✅ No ACKNOWLEDGE loop - pure interrupt trigger
- ✅ Three possible outcomes: SUCCESS, ERROR, DISCARDED

**Abort Command Flow:**
```
t=0ms     → Abort command received (is_abort: 1)
t=0ms     → Check Command Registry for in-progress command
t=0ms     → If found: Set MODE to 'ABORTED'
t=0-9s    → KEEPALIVEs (Phase 1, if MODE=NORMAL at start)
t=3-12s   → INITIATED (if MODE=NORMAL)
t=6-21s   → KEEPALIVEs (Phase 2, if MODE=NORMAL)
t=9-24s   → SUCCESS/ERROR/DISCARDED sent
```

**Three Possible Outcomes:**

| Outcome | Condition | Message |
|---------|-----------|---------|
| **SUCCESS** | Abort successfully stopped in-progress command | "Abort signal sent successfully" |
| **ERROR** | No in-progress command OR disable_abort=1 | "No active command to abort" / "Abort is disabled" |
| **DISCARDED** | In-progress command already in DISCARDED mode | Standard DISCARDED handling |

### Abort Acceptance Criteria

#### Scenario A: Successful Abort
```
1. Send Cmd1 (target: 100cm) → Gate starts moving
2. Wait 5 seconds → Gate at ~30cm
3. Send Cmd2 (is_abort: 1)
4. Verify Cmd2: Receives SUCCESS after phases
5. Verify Cmd1: Stops moving, receives INTERRUPT shortly after
6. Verify State: Gate position remains at ~30cm (not 100cm)
```

#### Scenario B: Abort Failed (Gate Idle)
```
1. Ensure Gate is stopped (STATUS_GATE_ON = 0)
2. Send Cmd2 (is_abort: 1)
3. Verify Cmd2: Receives ERROR
4. Verify Message: "No active command to abort"
5. Verify State: No status change, no phantom messages
```

#### Scenario C: Abort Failed (Cmd1 Already Completed)
```
1. Send Cmd1 (target: 50cm) → Gate completes movement
2. Wait for Cmd1 SUCCESS
3. Send Cmd2 (is_abort: 1)
4. Verify Cmd2: Receives ERROR
5. Verify Cmd1: Already received SUCCESS (unaffected)
6. Verify State: No status change, no phantom messages
```

#### Scenario D: Abort Disabled
```
1. Set device template disable_abort: 1
2. Send Cmd1 (target: 100cm) → Gate starts moving
3. Send Cmd2 (is_abort: 1)
4. Verify Cmd2: Receives ERROR
5. Verify Message: "Abort is disabled for this device"
6. Verify Cmd1: Continues normally, receives SUCCESS at target
```

### Backward Compatibility

**Existing abort commands continue to work unchanged:**
- Registry-based in-progress detection (FIFO v4.6.0)
- ABORTED mode still signals original command to stop
- INTERRUPT status for aborted commands (maintains consistency)

---

## Version 4.2 Features: Auto-Trigger & Complete ERROR Mode Support

### Overview
Version 4.2 adds complete ERROR mode consistency (ERROR1, ERROR2, ERROR3) and introduces automatic triggering for Checkpoint 3 modes, eliminating the need for manual setTimeout calls.

### Key Enhancements

#### 1. **Complete ERROR Mode Suite** ⭐ NEW
**Added:** ERROR1, ERROR2, ERROR3 modes for consistency with INTERRUPT and TIMEOUT patterns

| Mode | Checkpoint | When Triggered |
|------|-----------|----------------|
| **ERROR1** | 1 (Before INITIATED) | Early processing error |
| **ERROR2** | 2 (After INITIATED, before movement) | Pre-movement validation error |
| **ERROR3** | 3 (During movement) | Runtime error during gate operation |

**Before v4.2:** Only `_ERROR` flag (inconsistent with INTERRUPT/TIMEOUT)
**After v4.2:** Full ERROR1/ERROR2/ERROR3 mode support

**Benefits:**
- Consistent mode naming across all error types
- Easier testing with simple mode setting
- Better integration with external control systems
- Backward compatible with `_ERROR` flag

#### 2. **Automatic Mode Triggering** ⭐ NEW
**Problem Solved:** Previously, to test ERROR3/INTERRUPT3/TIMEOUT3 during movement, you had to:
```javascript
// OLD WAY - Manual timing required
flow.set("prev_STATION888-001-WATERGATE_MODE", "NORMAL");
setTimeout(() => {
    flow.set("prev_STATION888-001-WATERGATE_MODE", "ERROR3");
}, 15000); // Manually calculate timing
```

**New Solution:** System automatically handles timing
```javascript
// NEW WAY - Just set the mode!
flow.set("prev_STATION888-001-WATERGATE_MODE", "ERROR3");
// System automatically triggers at random iteration
```

**How It Works:**
1. **Estimate iterations** (lines 370-372):
   ```javascript
   const estimatedDistance = Math.abs(targetDoorLevel - currentDoorLevel);
   const avgStep = 15; // Average of 10-20cm range
   const estimatedIterations = Math.ceil(estimatedDistance / avgStep);
   ```

2. **Pick random iteration** (lines 374-385):
   ```javascript
   if (mode === 'ERROR3' || mode === 'INTERRUPT3' || mode === 'TIMEOUT3') {
       const maxTriggerIteration = Math.max(estimatedIterations, 2);
       triggerIterationForMode = Math.floor(Math.random() * maxTriggerIteration) + 1;
   }
   ```

3. **Trigger at selected iteration** (lines 446-451):
   ```javascript
   const shouldTriggerMode = (triggerIterationForMode !== null && iterationNumber === triggerIterationForMode);
   if (currentMode === 'ERROR3' && (triggerIterationForMode === null || shouldTriggerMode)) {
       // Trigger ERROR3!
   }
   ```

**Benefits:**
- **No setTimeout needed** - One simple mode setting
- **Truly random** - Different iteration each test run
- **Distance-aware** - Considers total movement distance
- **Web UI friendly** - Works with simple control interfaces
- **Still supports dynamic mode changes** - Can override during execution if needed

**Example Scenarios:**

**Short distance (50cm):**
- Estimated iterations: 4
- Random pick: iteration #2
- Result: ERROR3 at iteration #2

**Long distance (500cm):**
- Estimated iterations: 34
- Random pick: iteration #18
- Result: ERROR3 at iteration #18

**Very short distance (5cm):**
- Estimated iterations: 1
- Random pick: iteration #1 or #2 (minimum 2)
- Result: ERROR3 at early iteration

#### 3. **Backward Compatibility**
Both old and new systems work together:

| System | Usage | When Used |
|--------|-------|-----------|
| **Legacy _ERROR flag** | `flow.set(ctxPrefix + "_ERROR", 1)` | Pre-movement or dynamic during movement |
| **ERROR1 mode** | `MODE = 'ERROR1'` | Checkpoint 1 (before INITIATED) |
| **ERROR2 mode** | `MODE = 'ERROR2'` | Checkpoint 2 (before movement) |
| **ERROR3 mode** | `MODE = 'ERROR3'` | Checkpoint 3 (auto-trigger during movement) |
| **Dynamic mode change** | `setTimeout(() => MODE = 'ERROR3')` | Manual control of exact timing |

### Testing with v4.2

**Simple Test (Auto-Trigger):**
```javascript
// Set mode once - system handles the rest
flow.set("prev_STATION888-001-WATERGATE_MODE", "ERROR3");
flow.set("prev_STATION888-001-WATERGATE_ERROR", 0);
flow.set("prev_STATION888-001-WATERGATE_SENSOR_DOOR_LEVEL", 200);

const command = {
    id: uuid,
    status: 'CREATED',
    serial: "STATION888-001-WATERGATE",
    stationCode: "station888",
    measurement: "WATER_GATE",
    timestamp: timestamp,
    target_door_level: 100
};

// Run multiple times - ERROR3 triggers at different random iterations!
```

**Advanced Test (Manual Control):**
```javascript
// Still works if you need exact control
flow.set("prev_STATION888-001-WATERGATE_MODE", "NORMAL");
setTimeout(() => {
    flow.set("prev_STATION888-001-WATERGATE_MODE", "INTERRUPT3");
}, 18000); // Trigger at exactly 18 seconds
```

### Visual Comparison

#### Before v4.2: Manual Timing Required
```
Tester                          System
   |                               |
   |-- Set MODE=NORMAL ----------->|
   |                               |
   |                          [Command starts]
   |                          [KEEPALIVEs]
   |                          [INITIATED]
   |                          [ACKNOWLEDGE #1]
   |                          [ACKNOWLEDGE #2]
   |                               |
   |-- setTimeout(15s) -------->   |
   |-- Set MODE=ERROR3 ----------->|
   |                               |
   |                          [ERROR3 detected]
   |                          [ERROR sent]
```

#### After v4.2: Automatic Timing
```
Tester                          System
   |                               |
   |-- Set MODE=ERROR3 ----------->|
   |                               |
   |                          [Command starts]
   |                          [Calculates: ~7 iterations]
   |                          [Picks random: iteration #4]
   |                          [KEEPALIVEs]
   |                          [INITIATED]
   |                          [ACKNOWLEDGE #1]
   |                          [ACKNOWLEDGE #2]
   |                          [ACKNOWLEDGE #3]
   |                          [ERROR3 auto-triggers at #4]
   |                          [ERROR sent]
```

### Code Changes Summary

**Files Modified:**
1. `functions/command-water-gate.js` (v4.2-AUTO-TRIGGER-2025-10-31)
   - Added ERROR1 mode check (Checkpoint 1)
   - Added ERROR2 mode check (Checkpoint 2)
   - Added ERROR3 mode check (Checkpoint 3)
   - Added auto-trigger calculation (lines 370-385)
   - Added shouldTriggerMode check (lines 446-451)
   - Updated INTERRUPT3/TIMEOUT3 checks for auto-trigger

2. `COMMAND-WATER-GATE-LOGIC.md` (this file)
   - Updated version to v4.2
   - Added ERROR1/ERROR2/ERROR3 documentation
   - Added Auto-Trigger feature documentation
   - Updated key characteristics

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
| **Error Modes** | ERROR1, ERROR2, ERROR3 (v4.2) | ERROR1, ERROR2 |
| **Timeout Modes** | TIMEOUT1, TIMEOUT2, TIMEOUT3 | TIMEOUT1, TIMEOUT2 |
| **Interrupt Modes** | INTERRUPT1, INTERRUPT2, INTERRUPT3 | INTERRUPT1, INTERRUPT2 |
| **Abort Support** | Yes (ABORTED mode, v4.9) ⭐ | No |
| **Abort Configuration** | Configurable (disable_abort) ⭐ | N/A |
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
- ✅ Random interruption timing (0-3000ms, unpredictable) ⭐ v4.1
- ✅ Variable step sizes (10-20cm, changes each iteration) ⭐ v4.1
- ✅ Previous-position stopping (check-first strategy) ⭐ v4.1
- ✅ Tolerance-based completion (1cm precision)
- ✅ Dual setTimeout pattern (check + acknowledge) ⭐ v4.1
- ✅ Complete ERROR mode suite (ERROR1/ERROR2/ERROR3) ⭐ v4.2
- ✅ Automatic mode triggering (no setTimeout needed) ⭐ v4.2
- ✅ Distance-aware random iteration selection ⭐ v4.2
- ✅ Abort command support (ABORTED mode) ⭐ v4.9
- ✅ Configurable abort disable per device/template ⭐ v4.9
- ✅ Command Registry integration for in-progress detection ⭐ v4.9
- ✅ Dual command flow (original + abort commands) ⭐ v4.9
- ⚠️ No movement validation/feedback
- ⚠️ No obstacle detection
