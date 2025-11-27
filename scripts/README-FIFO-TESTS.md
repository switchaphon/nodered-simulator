# FIFO Queue Processing - Test Suite

**Version:** 1.0
**Date:** 2025-11-23
**Purpose:** Automated testing for FIFO queue processing across all devices

---

## Test Coverage

### Devices Tested:
- ✅ **WATER_PUMP** (STATION888-001-WATERPUMP)
- ✅ **TRASH_SCREEN** (STATION888-002-TRASHSCREEN)
- ✅ **TRASH_CONVEYOR** (STATION888-003-TRASHCONVEYOR)

### Test Scenarios:

**Test 1: WATER_PUMP - FIFO Queue**
- Sends two concurrent commands to same pump
- Expects: Cmd1 succeeds, Cmd2 rejected with ERROR
- Validates: Error message contains "Device is busy with command pump-cmd-001"

**Test 2: TRASH_SCREEN - FIFO Queue**
- Sends two concurrent commands to same screen
- Expects: Cmd1 succeeds, Cmd2 rejected with ERROR
- Validates: Error message contains "Device is busy with command screen-cmd-001"

**Test 3: TRASH_CONVEYOR - FIFO Queue**
- Sends two concurrent commands to same conveyor
- Expects: Cmd1 succeeds, Cmd2 rejected with ERROR
- Validates: Error message contains "Device is busy with command conveyor-cmd-001"

**Test 4: Sequential Commands (After Completion)**
- Sends Cmd1, waits for completion, then sends Cmd2
- Expects: Both commands succeed (no rejection)
- Validates: Cmd2 does NOT receive "Device is busy" error

**Test 5: Concurrent Commands - Different Devices**
- Sends commands to pump, screen, and conveyor simultaneously
- Expects: All three commands succeed
- Validates: No "Device is busy" errors (different devices = no conflict)

**Test 6: Triple Concurrent Commands - Same Device**
- Sends three commands rapidly to same pump
- Expects: Cmd1 succeeds, Cmd2 and Cmd3 both rejected
- Validates: Exactly 2 "Device is busy" errors

---

## Prerequisites

1. **Node-RED must be running:**
   ```bash
   cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
   node-red --userDir .
   ```

2. **Devices must exist in configuration:**
   - Check `config/managed_config.json` for station888
   - Ensure devices 001-WATERPUMP, 002-TRASHSCREEN, 003-TRASHCONVEYOR exist

3. **MQTT broker must be accessible:**
   - Host: dev.rpro.digitalsmart.city
   - Port: 1883

4. **Required tools:**
   - mosquitto_pub
   - mosquitto_sub

---

## Usage

### Run All Tests:
```bash
cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
./scripts/test-fifo-queue.sh
```

### Expected Output:
```
[INFO] =========================================
[INFO] FIFO Queue - Automated Test Suite
[INFO] =========================================

[INFO] =========================================
[INFO] Test 1: WATER_PUMP - FIFO Queue
[INFO] =========================================
[INFO] Sending Cmd1 (pump ON)...
[INFO] Sending Cmd2 (pump OFF - should be REJECTED)...
[PASS] ✓ Cmd2 rejected with ERROR
[PASS] ✓ Error message contains 'Device is busy with command pump-cmd-001'
[PASS] ✓ Cmd1 completed with final status
[PASS] Test 1: WATER_PUMP FIFO Queue - PASSED

... (tests 2-6) ...

[INFO] =========================================
[INFO] TEST SUMMARY
[INFO] =========================================
[INFO] Total Tests: 6
[PASS] Passed: 6
[FAIL] Failed: 0

[PASS] All tests PASSED! ✓
```

---

## Test Results

Results are saved to `/tmp/fifo-test-results-{timestamp}.log`

### Success Criteria:
- ✅ All 6 tests pass
- ✅ Concurrent commands to same device are rejected
- ✅ Sequential commands to same device succeed
- ✅ Concurrent commands to different devices succeed
- ✅ Error messages include specific command ID

---

## Troubleshooting

### Test Fails: "Node-RED is not running"
**Solution:** Start Node-RED manually:
```bash
node-red --userDir /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
```

### Test Fails: "did not reach final status"
**Possible Causes:**
- Device doesn't exist in configuration
- MQTT broker not accessible
- Node-RED flow not deployed

**Debug:**
```bash
# Check MQTT messages
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v

# Check Node-RED logs
tail -f /tmp/nodered-test.log
```

### Test Fails: "Device is busy" not found
**Possible Causes:**
- FIFO check not implemented correctly
- Registry completion timing issue

**Verify:**
1. Check command handler versions in functions/:
   - command-water-pump.js: v4.7-FIFO-RACE-FIX-2025-11-23
   - command-trash-screen.js: v1.3-FIFO-RACE-FIX-2025-11-23
   - command-trash-conveyor.js: v1.3-FIFO-RACE-FIX-2025-11-23

2. Ensure flows.json is synced:
   ```bash
   npm run sync
   ```

3. Re-import flows.json to Node-RED and deploy

---

## Comparison with test-abort-feature.sh

| Feature | test-abort-feature.sh | test-fifo-queue.sh |
|---------|----------------------|-------------------|
| Devices | WATER_GATE only | PUMP, SCREEN, CONVEYOR |
| Test Count | 5 scenarios | 6 scenarios |
| Focus | ABORT commands | FIFO queue processing |
| Key Tests | Abort during movement | Concurrent command rejection |
| Error Message | "No in-progress command" | "Device is busy with command X" |
| Duration | ~2-3 minutes | ~3-4 minutes |

---

## Maintenance

### Adding New Device Types:
1. Create `send_{device}_command()` function
2. Add new test scenario (e.g., `test_{device}_fifo()`)
3. Update device serial configuration
4. Add to main() execution

### Modifying Timeout Values:
- Default final ACK timeout: 45 seconds (covers Phase1 + Phase2 + delays)
- Rejection timeout: 10 seconds (rejections are immediate)
- Adjust in `wait_for_final_ack()` calls if needed

---

## Exit Codes

- `0` - All tests passed
- `1` - One or more tests failed

---

## Related Files

- `/scripts/test-abort-feature.sh` - ABORT feature tests (WATER_GATE)
- `/CLAUDE.md` - Project documentation (FIFO section)
- `/TESTING.md` - General testing guidelines
- `/functions/command-*.js` - Command handler implementations

---

**Last Updated:** November 23, 2025
