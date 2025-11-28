# Water Gate Command Abort - Implementation Plan

**Feature:** Water Gate Command Abort
**Target File:** `functions/command-water-gate.js`
**Current Version:** v4.3-DUPLICATE-PREVENTION-2025-11-13
**New Version:** v4.4-ABORT-COMMAND-2025-11-21
**Status:** Planning Phase
**Date:** 2025-11-21

---

## 1. Understanding the Requirement

### Problem Statement
Currently, when a Water Gate command is in progress (gate is moving), there's no way to stop it mid-execution. Operators need the ability to send an "Abort" command that immediately halts the gate movement at its current position.

### Solution Overview
Implement a **dual-command flow** where:
- **Command 1 (Cmd1):** The original command that initiated gate movement (long-running process)
- **Command 2 (Cmd2):** A new abort command with `is_abort: 1` flag that signals Cmd1 to stop

---

## 2. Current System Analysis

### Existing Flow Context Variables (per device serial)
```javascript
prev_{SERIAL}_MODE                      // Execution mode (NORMAL, ERROR1-3, TIMEOUT1-3, etc.)
prev_{SERIAL}_ERROR                     // Legacy error flag (0 or 1)
prev_{SERIAL}_SENSOR_DOOR_LEVEL         // Current gate position (cm)
prev_{SERIAL}_SENSOR_TARGET_DOOR_LEVEL  // Target position (cm)
prev_{SERIAL}_STATUS_GATE_ON            // Movement status (0=stopped, 1=opening, 2=closing)
prev_{SERIAL}_GATE_HEIGHT               // Maximum gate height (cm)
prev_{SERIAL}_STATUS_FULLY_OPEN         // Is gate fully open? (0/1)
prev_{SERIAL}_STATUS_FULLY_CLOSE        // Is gate fully closed? (0/1)
```

### Existing Command Registry System
- **Purpose:** Prevents duplicate command processing
- **Functions:**
  - `cmd_isCommandProcessed()` - Check if command already processed
  - `cmd_addCommandRegistry()` - Register new command as in-progress
  - `cmd_completeCommandRegistry()` - Mark command as completed
- **Usage:** Command is "in-progress" if registered but not yet completed

### Current Execution Flow
1. **Duplicate Detection** → Check registry
2. **Validation** → Station, device, mode checks
3. **Phase 1** → KEEPALIVE messages (1-3 times, 3s intervals)
4. **Checkpoint 1** → Check for ERROR1, TIMEOUT1, INTERRUPT1, DISCARDED
5. **INITIATED** → Sent after Phase 1
6. **Phase 2** → KEEPALIVE messages (currently disabled, count=0)
7. **Checkpoint 2** → Check for ERROR2, TIMEOUT2, INTERRUPT2
8. **Phase 3** → **ACKNOWLEDGE Loop** (gate movement simulation)
   - Random step size: 10-20cm per iteration
   - 3-second intervals
   - **Checkpoint 3** → Random interruption checks (ERROR3, TIMEOUT3, INTERRUPT3)
9. **Final Status** → SUCCESS when target reached

### Current Interruption Mechanisms
The system already supports mid-execution interruption via:
- `ERROR3` - Error during movement
- `TIMEOUT3` - Timeout during movement
- `INTERRUPT3` - Interrupt during movement

When detected in Checkpoint 3:
- Gate stops at **previousDoorLevel** (position before current iteration)
- Flow context updated: `STATUS_GATE_ON = 0`, target set to current position
- `data_stream` triggered with partial position
- Final ACK sent with appropriate status (ERROR/TIMEOUT/INTERRUPT)

---

## 3. New Feature Requirements

### Input Payload Structure (Cmd2 - Abort Command)
```json
{
  "id": "cmd-abort-001",
  "status": "CREATED",
  "serial": "STATION-001-WATERGATE",
  "measurement": "WATER_GATE",
  "is_abort": 1  // <-- NEW FLAG
}
```

### Expected Behaviors

#### Scenario A: Successful Abort (Gate Moving)
```
Timeline:
1. Cmd1 starts → Gate moving (STATUS_GATE_ON = 1 or 2)
2. Cmd2 arrives with is_abort: 1
3. Cmd2 checks: STATUS_GATE_ON = 1 or 2 → Gate is moving ✓
4. Cmd2 sets: MODE = 'ABORTED'
5. Cmd2 sends: ACK with status_command = 'SUCCESS'
6. Cmd2 exits: return null
7. Cmd1 detects: MODE = 'ABORTED' during random check
8. Cmd1 stops: Gate at previousDoorLevel
9. Cmd1 sends: data_stream + final ACK with status_command = 'ABORT'
```

#### Scenario B: Abort Failed (Gate Idle)
```
Timeline:
1. Gate is stopped (STATUS_GATE_ON = 0)
2. Cmd2 arrives with is_abort: 1
3. Cmd2 checks: STATUS_GATE_ON = 0 → Gate is idle ✗
4. Cmd2 sends: ACK with status_command = 'ERROR', error_message = 'Gate is not moving'
5. Cmd2 exits: return null
```

#### Scenario C: Abort Failed (Cmd1 Already Completed)
```
Timeline:
1. Cmd1 completes → Gate stopped at target (STATUS_GATE_ON = 0)
2. Cmd1 sends: SUCCESS and marks complete in registry
3. Cmd2 arrives with is_abort: 1 (too late)
4. Cmd2 checks: STATUS_GATE_ON = 0 → Gate is idle ✗
5. Cmd2 sends: ACK with status_command = 'ERROR', error_message = 'Gate is not moving'
6. Cmd2 exits: return null
```

---

## 4. Implementation Strategy

### Modification Points

#### A. Add Device Busy Check - FIFO (First Come, First Serve)
**Location:** After duplicate detection, BEFORE adding to registry (around line 175)

**Logic:**
```javascript
// ===== DEVICE BUSY CHECK - FIFO (FIRST COME, FIRST SERVE) =====
// Prevent concurrent commands for same device serial (only ONE in-progress at a time)
// Exception: Abort commands are allowed even when device is busy
if (msg.payload.is_abort !== 1) {
    const registry = flow.get('_command_registry') || {};
    const serialCommands = registry[msg.payload.serial] || {};

    // Check if any OTHER command is currently in-progress for this serial
    for (const cmdId in serialCommands) {
        const entry = serialCommands[cmdId];

        // in-progress = no completedTime
        if (!entry.completedTime) {
            // Found an in-progress command → Reject this one (FIFO: first arrival wins)
            node.warn(`[${executionId}] [REJECTED] Device ${msg.payload.serial} is busy with command ${cmdId}`);

            const errorAck = {
                id: msg.payload.id,
                status_command: 'ERROR',
                serial: msg.payload.serial,
                stationCode: msg.payload.stationCode,
                measurement: "WATER_GATE",
                timestamp: Date.now(),
                error_message: `Device is busy with command ${cmdId}`,
                _debug_execution_id: executionId
            };

            const ackMsg = {
                topic: `data_ack/${msg.payload.stationCode.toLowerCase()}/${msg.payload.measurement.toLowerCase()}`,
                payload: errorAck
            };

            node.send([ackMsg, null]);
            return null;
        }
    }
}
```

**Why FIFO (First Come, First Serve):**
- **✅ Predictable:** Command that arrives first always wins
- **✅ Simple:** No timestamp comparison needed
- **✅ Reliable:** Not dependent on client clock synchronization
- **✅ Standard:** Matches traditional queue behavior
- **✅ Deterministic:** Arrival order at Node-RED is the truth
- **🚫 Abort Exception:** Abort commands bypass this check entirely (can interrupt)

#### B. Add Abort Command Handler (After Registry Addition)
**Location:** After adding to registry, before Phase 1 (around line 182)

**Logic:**
```javascript
// ===== ABORT COMMAND HANDLER =====
// Check if this is an abort command
if (msg.payload.is_abort === 1) {
    const ctxPrefix = `prev_${msg.payload.serial}`;
    const statusGateOn = flow.get(ctxPrefix + "_STATUS_GATE_ON") || 0;

    if (statusGateOn === 0) {
        // Gate is not moving - cannot abort
        node.warn(`[${executionId}] [ABORT COMMAND] Gate is not moving - cannot abort`);
        sendAck('ERROR', 0, executionId);
        // Note: sendAck will automatically mark as complete with ERROR status
        return null;
    }

    // Gate is moving (statusGateOn = 1 or 2)
    // Set MODE to ABORTED to signal Cmd1 to stop
    flow.set(ctxPrefix + "_MODE", 'ABORTED');

    node.warn(`[${executionId}] [ABORT COMMAND] Overriding current command for ${msg.payload.serial}`);

    // Send SUCCESS to Cmd2 (abort command accepted)
    sendAck('SUCCESS', 0, executionId);
    // Note: sendAck will automatically mark this abort command as complete with SUCCESS status

    return null;
}
```

**Why This Works:**
- Abort command (Cmd2) bypassed busy check
- Gets registered and immediately completed with SUCCESS/ERROR
- Original command (Cmd1) remains "in-progress" until it detects ABORTED mode
- No race conditions: MODE change is atomic via flow context

#### C. Add ABORT Detection in ACKNOWLEDGE Loop
**Location:** Inside the random check setTimeout (around line 484-649)

**Logic:**
```javascript
// Check for ABORT mode (inserted before ERROR3 check)
if (currentMode === 'ABORTED') {
    if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] ABORT detected during movement at iteration #${iterationNumber} (gate stops at ${previousDoorLevel}cm)`);

    // Set flag to prevent SUCCESS from being sent
    wasInterrupted = true;

    // Gate stopped at PREVIOUS position (before this movement would have occurred)
    flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
    flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

    // Set target = current to tell simulation to stop moving
    flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

    // Update fully open/close status based on where gate stopped
    const fullyOpen = previousDoorLevel >= gateHeight ? 1 : 0;
    const fullyClose = previousDoorLevel <= tolerance ? 1 : 0;
    flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
    flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

    // Reset MODE back to NORMAL for next command
    flow.set(ctxPrefix + "_MODE", 'NORMAL');

    // Trigger data_stream with current partial position
    triggerDataStreamPublish(
        msg.payload.stationCode,
        msg.payload.serial,
        msg.payload.measurement,
        1000,  // 1 second delay
        executionId
    );

    // Send ABORT after data_stream (NOTE: 'ABORT', not 'INTERRUPT')
    setTimeout(() => {
        sendAck('ABORT', 0, executionId);
    }, 2000); // 2 seconds (1s after data_stream)

    return; // Stop further processing
}
```

**Key Differences from INTERRUPT3:**
- Status is `'ABORT'` not `'INTERRUPT'`
- MODE is reset to `'NORMAL'` after abort (since this was operator-initiated, not a system error)
- Detection is NOT auto-triggered (no `triggerIterationForMode` check)

#### D. Update sendAck Function
**Location:** Line 94-155

**Change:**
```javascript
// Add 'ABORT' to final statuses list
const finalStatuses = [
    'SUCCESS', 'ERROR', 'ERROR1', 'ERROR2', 'ERROR3',
    'TIMEOUT', 'TIMEOUT1', 'TIMEOUT2', 'TIMEOUT3',
    'INTERRUPT', 'INTERRUPT1', 'INTERRUPT2', 'INTERRUPT3',
    'DISCARDED', 'STATION_NOT_FOUND', 'MACHINE_NOT_FOUND',
    'ABORT'  // <-- ADD THIS
];
```

**Purpose:** Ensures that ABORT status triggers registry completion

#### E. Update Code Version
**Location:** Line 8

**Change:**
```javascript
const CODE_VERSION = "v4.4-ABORT-COMMAND-2025-11-21";
```

---

## 5. Step-by-Step Implementation Plan

### Step 1: Backup Current Version
- Save current `command-water-gate.js` as reference
- Document current CODE_VERSION: v4.3-DUPLICATE-PREVENTION-2025-11-13

### Step 2: Update sendAck Function
- Add `'ABORT'` to `finalStatuses` array
- Ensures proper registry cleanup

### Step 3: Add Device Busy Check (FIFO)
- Insert BEFORE adding to registry (after line 174, before line 178)
- Check if another command is in-progress for same serial
- Reject later arrivals with ERROR "Device is busy"
- Allow abort commands to bypass this check entirely

### Step 4: Add Abort Command Handler
- Insert abort detection logic after adding to registry (after line 181)
- Before any Phase 1 execution
- Handle both success (gate moving) and error (gate idle) cases

### Step 5: Add ABORT Detection in ACKNOWLEDGE Loop
- Insert ABORT check in the random interruption section
- Place it at the top of Checkpoint 3 checks (before ERROR3)
- Follow same pattern as INTERRUPT3 but:
  - Use status 'ABORT' instead of 'INTERRUPT'
  - Reset MODE to 'NORMAL' after abort
  - No auto-trigger logic

### Step 6: Update Code Version
- Change CODE_VERSION to v4.4-ABORT-COMMAND-2025-11-21

### Step 7: Sync to Node-RED
- Run `npm run sync` to update `flows.json`
- Import updated flows to Node-RED
- Deploy

### Step 8: Test All Scenarios
- **Test A:** Successful abort during movement
- **Test B:** Abort failed (gate idle)
- **Test C:** Abort failed (cmd already completed)
- **Test D:** Concurrent normal commands (should be rejected)
- **Test E:** Duplicate commands (same ID, should be silently ignored)

---

## 6. Testing Plan

### Test Setup
```javascript
// Set station to NORMAL mode
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_ERROR", 0);
flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
flow.set("prev_STATION999-001-WATERGATE_GATE_HEIGHT", 200);
```

### Test A: Successful Abort
```bash
# 1. Send Cmd1 - move gate to 100cm
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd001","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100}'

# 2. Wait 5-10 seconds (gate should be ~30cm)

# 3. Send Cmd2 - abort
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd002","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","is_abort":1}'
```

**Expected Results:**
- Cmd2 receives: `status_command: 'SUCCESS'` immediately
- Cmd1 stops moving
- Cmd1 receives: `status_command: 'ABORT'` shortly after
- Gate position: ~30cm (partial position, not 100cm)
- `data_stream` published with partial position
- Registry: Both cmd001 and cmd002 marked as complete

### Test B: Abort Failed (Gate Idle)
```bash
# 1. Ensure gate is stopped
# (No Cmd1 sent, or wait until Cmd1 completes)

# 2. Send abort command
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd003","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","is_abort":1}'
```

**Expected Results:**
- Cmd2 receives: `status_command: 'ERROR'` immediately
- Error message: "Gate is not moving"
- No state changes
- No phantom messages

### Test C: Abort Too Late
```bash
# 1. Send Cmd1 with very short distance (2cm)
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd004","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":2}'

# 2. Wait until Cmd1 completes (listen for SUCCESS)

# 3. Send abort immediately after
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd005","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","is_abort":1}'
```

**Expected Results:**
- Cmd1 receives: `status_command: 'SUCCESS'`
- Cmd2 receives: `status_command: 'ERROR'` (gate not moving)
- Gate at final position (2cm)
- Registry: cmd004 complete with SUCCESS, cmd005 complete with ERROR

### Test D: Concurrent Normal Commands - FIFO
```bash
# 1. Send Cmd1 (move to 100cm)
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd006","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100}'

# 2. Immediately send Cmd2 (move to 50cm) - should be rejected
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd007","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":50}'
```

**Expected Results:**
- Cmd1 (cmd006): Proceeds normally (arrived first → FIFO wins)
- Cmd2 (cmd007): Rejected with ERROR "Device is busy with command cmd006"
- Gate moves to 100cm (Cmd1's target), NOT 50cm
- Registry: cmd006 marked in-progress/completed, cmd007 NOT added

### Test E: Duplicate Commands (Same ID)
```bash
# 1. Send Cmd1
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd008","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100}'

# 2. Immediately send duplicate (same ID)
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '{"id":"cmd008","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100}'
```

**Expected Results:**
- First cmd008: Proceeds normally
- Second cmd008: Silently ignored (duplicate detection, no ACK sent)
- Only one execution of cmd008

---

## 7. Potential Edge Cases & Considerations

### Edge Case 1: Concurrent Normal Commands (MUST PREVENT)
**Scenario:** Cmd1 (normal, moving gate to 100cm) in progress, then Cmd2 (normal, moving gate to 50cm) arrives

**Required Behavior:** ✓ **REJECT Cmd2**
- Only ONE in-progress command allowed per device serial
- Cmd2 should receive ERROR: "Device is busy with another command"
- Prevents conflicting gate movements

**Implementation:** Add busy check BEFORE adding to registry (for normal commands only)

### Edge Case 2: Multiple Abort Commands (Different IDs) - Now Prevented
**Scenario:** Cmd1 (normal) in progress, then abort cmd002, then abort cmd003

**New Behavior with Busy Check:**
- Cmd1: In progress (moving gate)
- cmd002 (abort): Bypasses busy check (is_abort=1), checks STATUS_GATE_ON=1/2, sends SUCCESS, completes
- cmd003 (abort): Bypasses busy check (is_abort=1), checks STATUS_GATE_ON...
  - If Cmd1 already stopped: STATUS_GATE_ON=0 → ERROR "Gate is not moving"
  - If Cmd1 still moving: STATUS_GATE_ON=1/2 → SUCCESS (redundant but harmless)

**Is This Acceptable?** Yes - race condition is minimal since abort completes quickly

**Alternative (More Strict):** Make abort commands ALSO check for in-progress abort commands
- Not implemented in current plan (adds complexity)
- Current behavior is acceptable for operator use case

### Edge Case 3: Abort Command for Different Device
**Scenario:** Cmd1 for WATERGATE-A, Cmd2 abort for WATERGATE-B

**Current Behavior:** Each device has separate flow context (different serial)
- No interference - works correctly

### Edge Case 4: New Command After Abort
**Scenario:** Cmd1 aborted, immediately send Cmd3 (new normal command)

**Current Behavior:**
- Cmd1 resets MODE to 'NORMAL' after abort
- Cmd3 starts fresh in NORMAL mode
- Works correctly

### Edge Case 5: Abort During Checkpoint 1 or 2 (Before Movement Starts)
**Scenario:** Cmd2 arrives while Cmd1 is in Phase 1 or 2 (KEEPALIVE/INITIATED)

**Current Behavior:**
- `STATUS_GATE_ON` is not yet set to 1/2 (still 0 from previous command)
- Cmd2 will receive ERROR "Gate is not moving"

**Is This Correct?**
- **Technical:** Gate hasn't physically started moving yet
- **User Expectation:** User might expect abort to work since command is in-progress
- **Recommendation:** This is acceptable - user can interpret "gate not moving" correctly

**Alternative Solution (Not Recommended):**
- Check Command Registry instead of STATUS_GATE_ON
- Problem: Adds complexity, requires passing commandId to flow context

### Edge Case 6: Race Condition - Nearly Simultaneous Commands
**Scenario:** Cmd1 and Cmd2 arrive within milliseconds

**Protection Mechanism - FIFO:**
1. **Single Instance:** JavaScript single-threaded → Sequential processing → First arrival wins
2. **Multiple Instances:** Each has own flow context → Both might process → Need distributed locking (Redis)

**Flow (Single Instance - Normal Case):**
```
Cmd1 arrives → Passes busy check → Added to registry → Starts processing
Cmd2 arrives → Busy check finds Cmd1 in registry → REJECTED
```

**Result:** First command to arrive at Node-RED is processed (FIFO)

**Note:** FIFO is reliable because:
- Node-RED processes messages sequentially (single-threaded JavaScript)
- Registry operations are synchronous
- No race condition possible within single instance

### Edge Case 7: Stale Command (Old MQTT Retained Message)
**Scenario:** MQTT retained message from hours/days ago is re-delivered

**Protection:**
- **Command Registry:** Already tracks completed commands for 7 days
- **Duplicate Detection:** Previously processed commands are rejected
- **TTL Cleanup:** Daily cleanup removes expired completed commands

**Optional Enhancement (Reject Very Old Commands):**
```javascript
// Reject commands older than 5 minutes
const MAX_COMMAND_AGE = 5 * 60 * 1000; // 5 minutes
const commandAge = Date.now() - (msg.payload.timestamp || 0);

if (commandAge > MAX_COMMAND_AGE) {
    node.warn(`[${executionId}] [REJECTED] Command is too old (age: ${Math.round(commandAge/1000)}s)`);
    sendAck('ERROR', 0, executionId);
    return null;
}
```

**Note:** This is optional because:
- Registry already prevents duplicate processing
- Application should manage command expiry
- FIFO doesn't rely on timestamp accuracy

### Edge Case 8: MODE Changed During Abort Check
**Scenario:** MODE='ERROR3' changes to MODE='ABORTED' between iterations

**Current Behavior:**
- Random check runs at different times (0-3000ms)
- First condition to match wins (ABORT check before ERROR3)
- If ABORT set: Sends ABORT status
- If ERROR3 checked first: Sends ERROR status

**Is This a Problem?** Very rare race condition
- Probability: Extremely low (requires precise timing)
- Impact: Wrong status sent (ABORT vs ERROR)
- Mitigation: Document that only one MODE should be active

---

## 8. Documentation Updates Required

### Files to Update
1. **CHANGELOG.md** - Add v4.4.0 release notes
2. **COMMAND-WATER-GATE-LOGIC.md** - Add abort command section
3. **CLAUDE.md** - Update current version references
4. **functions/command-water-gate.js** - Inline code comments

### Sample CHANGELOG Entry
```markdown
## [4.4.0] - 2025-11-21

### Added
- **Water Gate Abort Command:** Support for mid-execution abort via `is_abort: 1` flag
  - Cmd2 (abort) checks if gate is moving via `STATUS_GATE_ON` status
  - If moving: Sets MODE='ABORTED', returns SUCCESS
  - If idle: Returns ERROR "Gate is not moving"
  - Cmd1 detects ABORTED in Checkpoint 3, stops at previous position
  - Sends final ACK with status 'ABORT'
  - Automatically resets MODE to 'NORMAL' after abort

### Changed
- Updated CODE_VERSION to v4.4-ABORT-COMMAND-2025-11-21
- Added 'ABORT' to final status list in sendAck function
```

---

## 9. Implementation Checklist

- [ ] **Backup** current command-water-gate.js
- [ ] **Update** sendAck finalStatuses array (add 'ABORT')
- [ ] **Add** device busy check FIFO (before adding to registry)
- [ ] **Add** abort command handler (after adding to registry)
- [ ] **Add** ABORT detection in ACKNOWLEDGE loop (Checkpoint 3)
- [ ] **Optional:** Add stale command detection (reject commands >5min old)
- [ ] **Update** CODE_VERSION to v4.4-ABORT-COMMAND-2025-11-21
- [ ] **Sync** to flows.json (`npm run sync`)
- [ ] **Import** to Node-RED and deploy
- [ ] **Test** Scenario A (successful abort)
- [ ] **Test** Scenario B (abort failed - idle)
- [ ] **Test** Scenario C (abort failed - completed)
- [ ] **Test** Scenario D (concurrent normal commands - MUST be rejected)
- [ ] **Test** Scenario E (duplicate commands - same ID)
- [ ] **Update** CHANGELOG.md
- [ ] **Update** COMMAND-WATER-GATE-LOGIC.md
- [ ] **Update** CLAUDE.md
- [ ] **Commit** changes with proper version tag
- [ ] **Mark** ROADMAP task as complete

---

## 10. Risk Assessment

### Low Risk
- **Code Isolation:** Changes are well-isolated to abort handling logic
- **Existing Patterns:** Follows same pattern as ERROR3/INTERRUPT3/TIMEOUT3
- **Backward Compatible:** No changes to existing command behavior
- **Registry Safety:** Proper completion tracking via existing registry system

### Medium Risk
- **Timing Edge Cases:** Race conditions between Cmd1/Cmd2 possible but rare
- **Flow Context Reliability:** Depends on Node-RED flow context atomicity

### Mitigation Strategies
- Comprehensive testing of all scenarios
- Clear documentation of expected behaviors
- Monitoring in production for unexpected patterns

---

## 11. Success Criteria

### Functional Requirements Met
✓ Abort command stops gate mid-execution
✓ Returns SUCCESS when gate is moving
✓ Returns ERROR when gate is idle
✓ Gate stops at previous position (not mid-step)
✓ Sends ABORT status to Cmd1
✓ Publishes data_stream with partial position
✓ Properly updates Command Registry
✓ Resets MODE to NORMAL for next command

### Non-Functional Requirements Met
✓ Code follows existing patterns
✓ Debug logging consistent with other features
✓ No performance degradation
✓ No breaking changes to existing commands
✓ Proper version tracking

---

## 12. Next Steps After Implementation

1. **Production Rollout:**
   - Deploy to test environment first
   - Monitor for 1-2 weeks
   - Deploy to production

2. **User Training:**
   - Document abort command usage
   - Update operator manuals
   - Conduct training sessions

3. **Monitoring:**
   - Track abort command usage patterns
   - Monitor for errors/edge cases
   - Collect user feedback

4. **Future Enhancements:**
   - Consider abort for other device types (PUMP, SCREEN, CONVEYOR)
   - Add abort reason field for auditing
   - Implement abort permissions/authorization

---

**End of Implementation Plan**
