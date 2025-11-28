# Water Gate Abort - Testing Guide

**Feature:** Water Gate Command Abort (v4.4)
**Date:** 2025-11-21
**Status:** Ready for Testing

---

## Prerequisites

1. **Import Updated Flow:**
   ```bash
   # flows.json has been updated with sync
   # Import to Node-RED: Menu → Import → flows/flows.json
   # Deploy: Click "Deploy" button
   ```

2. **Verify Node-RED Started:**
   ```bash
   # Check Node-RED is running
   node-red --userDir /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
   # UI: http://127.0.0.1:1880/
   ```

3. **Setup Flow Context (Initial State):**
   ```javascript
   // In Node-RED debug console or inject node:
   flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
   flow.set("prev_STATION999-001-WATERGATE_ERROR", 0);
   flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
   flow.set("prev_STATION999-001-WATERGATE_GATE_HEIGHT", 200);
   flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
   ```

4. **Monitor MQTT Messages:**
   ```bash
   # Terminal 1: Subscribe to ACK messages
   mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_ack/station999/#" -v

   # Terminal 2: Subscribe to data stream
   mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_stream/station999/#" -v
   ```

---

## Test Scenario A: Successful Abort During Movement

**Goal:** Verify abort command stops a moving gate

### Setup
```javascript
// Reset flow context
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
```

### Test Steps

**Step 1:** Send normal command to move gate to 100cm
```bash
# IMPORTANT: Node-RED expects ARRAY format (note the [ ] brackets)
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-cmd-001","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100,"timestamp":'$(date +%s)'}]'
```

**Step 2:** Wait 5-10 seconds (let gate start moving)

**Step 3:** Send abort command
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-abort-001","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","is_abort":1,"timestamp":$(date +%s)}]'
```

### Expected Results

✅ **Cmd1 (test-cmd-001):**
- Receives: KEEPALIVE (1-3 times, 3s intervals)
- Receives: INITIATED
- Receives: ACKNOWLEDGE (multiple times, gate moving)
- **Receives: ABORT** (after abort command sent)
- Final gate position: Partial (~30-50cm, NOT 100cm)

✅ **Cmd2 (test-abort-001):**
- Receives: **SUCCESS immediately**
- Completes quickly (no KEEPALIVE, no ACKNOWLEDGE)

✅ **Flow Context:**
```javascript
flow.get("prev_STATION999-001-WATERGATE_MODE") === "NORMAL"  // Reset after abort
flow.get("prev_STATION999-001-WATERGATE_STATUS_GATE_ON") === 0  // Stopped
flow.get("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL") // Partial position
```

✅ **Command Registry:**
```javascript
const registry = flow.get("_command_registry");
registry["STATION999-001-WATERGATE"]["test-cmd-001"].finalStatus === "ABORT"
registry["STATION999-001-WATERGATE"]["test-abort-001"].finalStatus === "SUCCESS"
```

### Verification
- [ ] Abort command returns SUCCESS immediately
- [ ] Original command stops moving
- [ ] Original command returns ABORT status
- [ ] Gate at partial position (not target)
- [ ] data_stream published with partial position
- [ ] Both commands in registry with correct status

---

## Test Scenario B: Abort Failed (Gate Idle)

**Goal:** Verify abort returns ERROR when gate is not moving

### Setup
```javascript
// Ensure gate is stopped
flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
```

### Test Steps

**Step 1:** Verify no command is running
```javascript
const registry = flow.get("_command_registry");
// Verify no in-progress commands for this serial
```

**Step 2:** Send abort command (no normal command running)
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-abort-002","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","is_abort":1,"timestamp":$(date +%s)}]'
```

### Expected Results

✅ **Abort Command:**
- Receives: **ERROR immediately**
- Error message: "Gate is not moving"
- No KEEPALIVE, no ACKNOWLEDGE

✅ **Flow Context:**
- No state changes
- STATUS_GATE_ON remains 0
- MODE remains NORMAL

✅ **No Phantom Messages:**
- No data_stream published
- No additional ACK messages

### Verification
- [ ] Abort returns ERROR
- [ ] Error message correct
- [ ] No state changes
- [ ] No phantom messages

---

## Test Scenario C: Abort Too Late (Command Already Completed)

**Goal:** Verify abort fails when command already finished

### Setup
```javascript
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
```

### Test Steps

**Step 1:** Send command with very short distance (2cm)
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-cmd-003","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":2,"timestamp":$(date +%s)}]'
```

**Step 2:** Wait for command to complete
- Watch for SUCCESS message
- Verify STATUS_GATE_ON = 0

**Step 3:** Send abort immediately after completion
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-abort-003","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","is_abort":1,"timestamp":$(date +%s)}]'
```

### Expected Results

✅ **Cmd1 (test-cmd-003):**
- Receives: SUCCESS
- Gate position: 2cm (target reached)

✅ **Abort (test-abort-003):**
- Receives: ERROR
- Error message: "Gate is not moving"

✅ **Registry:**
- Cmd1: Complete with SUCCESS
- Abort: Complete with ERROR

### Verification
- [ ] Normal command completes with SUCCESS
- [ ] Abort returns ERROR (too late)
- [ ] Gate at final position (2cm)
- [ ] Both commands in registry

---

## Test Scenario D: Concurrent Normal Commands (FIFO)

**Goal:** Verify FIFO busy check rejects concurrent commands

### Setup
```javascript
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
```

### Test Steps

**Step 1:** Send Cmd1 (move to 100cm)
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-cmd-004","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100,"timestamp":$(date +%s)}]'
```

**Step 2:** Immediately send Cmd2 (move to 50cm) - should be rejected
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-cmd-005","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":50,"timestamp":$(date +%s)}]'
```

### Expected Results

✅ **Cmd1 (test-cmd-004):**
- Proceeds normally (FIFO: first arrival wins)
- Receives: KEEPALIVE → INITIATED → ACKNOWLEDGE → SUCCESS
- Gate moves to 100cm

✅ **Cmd2 (test-cmd-005):**
- Receives: **ERROR immediately**
- Error message: "Device is busy with command test-cmd-004"
- **NOT added to registry** (rejected before registry addition)

✅ **Final State:**
- Gate at 100cm (Cmd1's target, NOT 50cm)
- Only Cmd1 in registry

### Verification
- [ ] Cmd1 proceeds normally
- [ ] Cmd2 rejected with ERROR
- [ ] Error message includes busy command ID
- [ ] Gate at Cmd1's target (100cm)
- [ ] Cmd2 NOT in registry

---

## Test Scenario E: Duplicate Commands (Same ID)

**Goal:** Verify duplicate detection still works

### Setup
```javascript
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
```

### Test Steps

**Step 1:** Send Cmd1
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-cmd-006","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100,"timestamp":$(date +%s)}]'
```

**Step 2:** Immediately send duplicate (same ID)
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_gate" \
  -m '[{"id":"test-cmd-006","status":"CREATED","serial":"STATION999-001-WATERGATE","stationCode":"STATION999","measurement":"WATER_GATE","target_door_level":100,"timestamp":$(date +%s)}]'
```

### Expected Results

✅ **First test-cmd-006:**
- Proceeds normally
- Receives all ACKs (KEEPALIVE, INITIATED, etc.)

✅ **Second test-cmd-006:**
- **Silently ignored** (no ACK sent)
- NOT processed at all

✅ **Registry:**
- Only ONE entry for test-cmd-006
- No duplicate entries

### Verification
- [ ] First command proceeds normally
- [ ] Second command silently ignored
- [ ] No ACK for duplicate
- [ ] Only one registry entry

---

## Edge Case Tests

### Edge Case 1: Abort During Phase 1 (KEEPALIVE)

**Test:** Send abort while normal command is in Phase 1 (before gate starts moving)

**Expected:**
- Abort receives: ERROR "Gate is not moving"
- Normal command continues normally

### Edge Case 2: Multiple Aborts (Different IDs)

**Test:** Send Cmd1 (normal), then abort-1, then abort-2 (different IDs)

**Expected:**
- abort-1: SUCCESS (gate moving)
- Cmd1: ABORT
- abort-2: ERROR "Gate is not moving" (Cmd1 already stopped)

### Edge Case 3: New Command After Abort

**Test:** Send Cmd1, abort it, then send Cmd2 (new normal command)

**Expected:**
- Cmd1: ABORT
- Cmd2: Proceeds normally (MODE reset to NORMAL)

---

## Debugging Commands

### Check Flow Context
```javascript
// In Node-RED debug console:
flow.get("prev_STATION999-001-WATERGATE_MODE")
flow.get("prev_STATION999-001-WATERGATE_STATUS_GATE_ON")
flow.get("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL")
flow.get("_command_registry")
```

### Check Registry for Specific Command
```javascript
const registry = flow.get("_command_registry");
const serial = "STATION999-001-WATERGATE";
const cmdId = "test-cmd-001";

if (registry && registry[serial] && registry[serial][cmdId]) {
    const entry = registry[serial][cmdId];
    node.warn(`Command: ${cmdId}`);
    node.warn(`  ExecutionId: ${entry.executionId}`);
    node.warn(`  StartTime: ${new Date(entry.startTime)}`);
    node.warn(`  CompletedTime: ${entry.completedTime ? new Date(entry.completedTime) : 'IN-PROGRESS'}`);
    node.warn(`  FinalStatus: ${entry.finalStatus || 'IN-PROGRESS'}`);
}
```

### Clear Registry (if needed)
```javascript
flow.set("_command_registry", {});
```

### Reset Flow Context (between tests)
```javascript
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_ERROR", 0);
flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
```

---

## Test Results Template

### Test Session Information
- **Date:** _________________
- **Tester:** _________________
- **Node-RED Version:** _________________
- **Code Version:** v4.4-ABORT-COMMAND-2025-11-21

### Test Results

| Scenario | Pass | Fail | Notes |
|----------|------|------|-------|
| A: Successful Abort | ☐ | ☐ | |
| B: Abort Failed (Idle) | ☐ | ☐ | |
| C: Abort Too Late | ☐ | ☐ | |
| D: Concurrent Commands | ☐ | ☐ | |
| E: Duplicate Commands | ☐ | ☐ | |
| Edge 1: Abort in Phase 1 | ☐ | ☐ | |
| Edge 2: Multiple Aborts | ☐ | ☐ | |
| Edge 3: New Cmd After Abort | ☐ | ☐ | |

### Issues Found

| Issue # | Scenario | Description | Severity |
|---------|----------|-------------|----------|
| 1 | | | |
| 2 | | | |

### Overall Result

- [ ] All tests passed - Ready for deployment
- [ ] Some tests failed - Requires fixes
- [ ] Critical issues found - Rollback recommended

---

**End of Test Guide**
