# Test Results - Command WATER_PUMP

**Test Date:** _______________
**Tester:** _______________
**Version:** v4.2.0
**Node-RED Version:** _______________
**Environment:** Development / Staging / Production

---

## Test Case 1: NORMAL Mode - SUCCESS (Switch ON)

### Test Setup
```javascript
// Execute in Node-RED debug console:
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

**Setup Completed:** ☐ Yes ☐ No

### Test Execution

**Test Command Sent:** ☐ Yes ☐ No
**Command ID:** _______________
**Timestamp Sent:** _______________

### Results Captured

#### Message Sequence

| Time (relative) | Event | Topic | Status | Notes |
|----------------|-------|-------|--------|-------|
| t=0ms | KEEPALIVE #1 | data_ack/station888/water_pump | ☐ Pass ☐ Fail | |
| t=~3000ms | KEEPALIVE #2 | data_ack/station888/water_pump | ☐ Pass ☐ Fail | |
| t=~9000ms | INITIATED | data_ack/station888/water_pump | ☐ Pass ☐ Fail | |
| t=~9000ms | KEEPALIVE #3 | data_ack/station888/water_pump | ☐ Pass ☐ Fail | |
| t=~12000ms | KEEPALIVE #4 | data_ack/station888/water_pump | ☐ Pass ☐ Fail | |
| t=~19000ms | **data_stream** | data_stream/station888/water_pump | ☐ Pass ☐ Fail | **Critical: Must appear BEFORE SUCCESS** |
| t=~20000ms | SUCCESS | data_ack/station888/water_pump | ☐ Pass ☐ Fail | |

**Total Phase 1 KEEPALIVEs:** _____ (Expected: 1-3)
**Total Phase 2 KEEPALIVEs:** _____ (Expected: 1-3)

#### Debug Logs Verification

**Debug Log Checklist:**
- ☐ Shows execution ID (format: `test-001_timestamp`)
- ☐ Shows "Looking for device with commu_id: 001-WATERPUMP"
- ☐ Shows "Successfully prepared data_stream trigger for device 001-WATERPUMP"
- ☐ Shows "Updated prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON = 1"
- ☐ Shows "Triggered data_stream (simulate_mode: true/false)"
- ☐ Shows "Final status: SUCCESS (data_stream scheduled with updated status)"

**NO ERROR Messages:** ☐ Yes ☐ No
**If No, list errors:**
```
_______________________________________________
_______________________________________________
```

#### Message Content Verification

**All messages contain `_debug_execution_id`:** ☐ Yes ☐ No

**SUCCESS ACK Message:**
```json
{Paste captured SUCCESS message here}
```

**data_stream Message:**
```json
{Paste captured data_stream message here}
```

#### Flow Context Verification

**After test completion, check:**
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
```

**Result:** _____ (Expected: 1)
**Pass:** ☐ Yes ☐ No

#### Timing Verification

**data_stream appeared BEFORE SUCCESS ACK:** ☐ Yes ☐ No
**Timing between data_stream and SUCCESS:** ~_____ ms (Expected: ~1000ms)
**3-second intervals maintained:** ☐ Yes ☐ No

### Overall Result

**Test Case 1:** ☐ PASS ☐ FAIL

**If FAIL, reason:**
```
_______________________________________________
_______________________________________________
```

---

## Test Case 2: NORMAL Mode - ERROR (Device Has Error)

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1);  // Error flag SET
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

**Setup Completed:** ☐ Yes ☐ No

### Results Captured

**Final Status Received:** ☐ ERROR ☐ Other: _____
**data_stream published:** ☐ Yes ☐ No
**data_stream appeared BEFORE ERROR ACK:** ☐ Yes ☐ No
**Flow context STATUS_PUMP_ON updated:** ☐ Yes ☐ No (Expected: No)
**Final value:** _____ (Expected: 0 - unchanged)

**Debug log shows "pump status NOT updated":** ☐ Yes ☐ No

### Overall Result

**Test Case 2:** ☐ PASS ☐ FAIL

---

## Test Case 3: INTERRUPT1 Mode (Early Abort)

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```

**Setup Completed:** ☐ Yes ☐ No

### Results Captured

**Phase 1 KEEPALIVEs sent:** _____ (Expected: 1-3)
**INITIATED message sent:** ☐ Yes ☐ No (Expected: No)
**Phase 2 KEEPALIVEs sent:** _____ (Expected: 0)
**data_stream published:** ☐ Yes ☐ No (Expected: No)
**Final Status:** ☐ INTERRUPT ☐ Other: _____
**Total test duration:** ~_____ seconds (Expected: ~9s)

**Debug log shows "RETURNING EARLY":** ☐ Yes ☐ No

### Overall Result

**Test Case 3:** ☐ PASS ☐ FAIL

---

## Test Case 4: INTERRUPT2 Mode (Late Abort)

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT2");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```

**Setup Completed:** ☐ Yes ☐ No

### Results Captured

**INITIATED message sent:** ☐ Yes ☐ No (Expected: Yes)
**Phase 2 completed:** ☐ Yes ☐ No (Expected: Yes)
**data_stream published:** ☐ Yes ☐ No (Expected: Yes)
**data_stream appeared BEFORE INTERRUPT ACK:** ☐ Yes ☐ No
**Final Status:** ☐ INTERRUPT ☐ Other: _____

### Overall Result

**Test Case 4:** ☐ PASS ☐ FAIL

---

## Test Case 5: TIMEOUT Mode

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```

**Setup Completed:** ☐ Yes ☐ No

### Results Captured

**Phase 2 completed:** ☐ Yes ☐ No
**data_stream published:** ☐ Yes ☐ No
**Final Status:** ☐ TIMEOUT ☐ Other: _____

### Overall Result

**Test Case 5:** ☐ PASS ☐ FAIL

---

## Test Case 6: DISCARDED Mode

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "DISCARDED");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```

**Setup Completed:** ☐ Yes ☐ No

### Results Captured

**INITIATED message sent:** ☐ Yes ☐ No (Expected: No)
**Final Status:** ☐ DISCARDED ☐ Other: _____
**Total test duration:** ~_____ seconds (Expected: ~9s)

### Overall Result

**Test Case 6:** ☐ PASS ☐ FAIL

---

## Test Case 7: WRONG_COMMAND (Invalid Status)

### Test Setup
No special setup required.

### Results Captured

**Command with invalid status sent:** ☐ Yes ☐ No
**WRONG_COMMAND sent immediately:** ☐ Yes ☐ No
**Response delay:** ~_____ ms (Expected: <100ms)
**No other messages sent:** ☐ Yes ☐ No

### Overall Result

**Test Case 7:** ☐ PASS ☐ FAIL

---

## Test Case 8: Switch OFF Command (SUCCESS)

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 1);  // Set to ON first
```

**Setup Completed:** ☐ Yes ☐ No

### Results Captured

**Final Status:** ☐ SUCCESS ☐ Other: _____
**Flow context updated to 0:** ☐ Yes ☐ No
**Final value:** _____ (Expected: 0)

### Overall Result

**Test Case 8:** ☐ PASS ☐ FAIL

---

## Test Case 9: Device Not Found

### Test Setup
Use non-existent device serial.

### Results Captured

**Error log shows "Device ... not found":** ☐ Yes ☐ No
**data_stream published:** ☐ Yes ☐ No (Expected: No)
**ACK messages still sent:** ☐ Yes ☐ No (Expected: Yes)

### Overall Result

**Test Case 9:** ☐ PASS ☐ FAIL

---

## Summary

| Test Case | Status | Notes |
|-----------|--------|-------|
| TC1: NORMAL SUCCESS | ☐ PASS ☐ FAIL | |
| TC2: NORMAL ERROR | ☐ PASS ☐ FAIL | |
| TC3: INTERRUPT1 | ☐ PASS ☐ FAIL | |
| TC4: INTERRUPT2 | ☐ PASS ☐ FAIL | |
| TC5: TIMEOUT | ☐ PASS ☐ FAIL | |
| TC6: DISCARDED | ☐ PASS ☐ FAIL | |
| TC7: WRONG_COMMAND | ☐ PASS ☐ FAIL | |
| TC8: SWITCH OFF | ☐ PASS ☐ FAIL | |
| TC9: DEVICE NOT FOUND | ☐ PASS ☐ FAIL | |

**Total Passed:** _____ / 9
**Total Failed:** _____ / 9

---

## Critical Bugs Found

**Bug #1:**
- Description: _______________________________________________
- Severity: ☐ Critical ☐ High ☐ Medium ☐ Low
- Steps to Reproduce: _______________________________________________

**Bug #2:**
- Description: _______________________________________________
- Severity: ☐ Critical ☐ High ☐ Medium ☐ Low
- Steps to Reproduce: _______________________________________________

---

## v4.2.0 Specific Validations

### Fix #1: commuId Parsing
**Device lookup succeeds with "001-WATERPUMP":** ☐ Yes ☐ No
**NO error "Device WATERPUMP not found":** ☐ Yes ☐ No
**Debug shows correct commu_id:** ☐ Yes ☐ No

### Fix #2: data_stream Timing
**For SUCCESS case:**
- flow.set() executes first: ☐ Yes ☐ No
- data_stream published with updated status: ☐ Yes ☐ No
- data_stream appears BEFORE SUCCESS ACK: ☐ Yes ☐ No

**For ERROR/INTERRUPT/TIMEOUT cases:**
- data_stream appears BEFORE final ACK: ☐ Yes ☐ No

### Fix #3: Debug Logging
**All debug messages include execution ID:** ☐ Yes ☐ No
**Error messages always visible:** ☐ Yes ☐ No
**New debug logs present:** ☐ Yes ☐ No

---

## Environment Details

**Node-RED Version:** _______________
**Node.js Version:** _______________
**MQTT Broker:** _______________
**Test Tools Used:** _______________
**Operating System:** _______________

---

## Additional Notes

```
_______________________________________________
_______________________________________________
_______________________________________________
```

---

## Sign-Off

**Tester Name:** _______________
**Date Completed:** _______________
**Signature:** _______________

**Reviewer Name:** _______________
**Date Reviewed:** _______________
**Signature:** _______________

---

**Test Report Version:** 1.0
**Compatible with Code Version:** v4.2.0
