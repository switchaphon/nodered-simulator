# Testing Guide - Node-RED Water Management Simulator

**Version:** 4.2.0
**Last Updated:** October 31, 2025
**Component Coverage:** WATER_PUMP, WATER_GATE, and all measurement devices

---

## Table of Contents

1. [Quick Test Guide](#quick-test-guide)
2. [Manual Test Procedures](#manual-test-procedures)
3. [Test Cases - WATER_PUMP](#test-cases---water_pump)
4. [Test Results Template](#test-results-template)

---

## Quick Test Guide

**Quick reference for testing the WATER_PUMP and WATER_GATE command handlers.**

### Setup (One-Time)

#### 1. Start Node-RED
```bash
cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
node-red --userDir .
```

#### 2. Open MQTT Monitor (Terminal 1)
```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_ack/station888/water_pump" \
  -t "data_stream/station888/water_pump" \
  -v
```

#### 3. Set Test Mode (Node-RED Debug Console)
Open Node-RED at http://127.0.0.1:1880 and run:
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

---

### Quick Test Commands

#### Test 1: Normal Success (Pump ON)
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-001","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → SUCCESS (15-20 seconds total)

---

#### Test 2: Normal Error (Device Has Error)
```javascript
// First, set error flag in Node-RED console
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1);
```

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-002","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → ERROR (15-20 seconds total)

---

#### Test 3: DISCARDED Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "DISCARDED");
```

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-003","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
```

**Expected:** DISCARDED (immediately, no delay)

---

#### Test 4: INTERRUPT1 Mode (Abort Before INITIATED)
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1");
```

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-004","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
```

**Expected:** KEEPALIVE → INTERRUPT (early abort, no INITIATED)

---

#### Test 5: TIMEOUT1 Mode
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT1");
```

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-005","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → TIMEOUT (no data_stream)

---

## Manual Test Procedures

### Test Case 1: NORMAL SUCCESS

**Version:** v4.2.0
**Test:** NORMAL Mode - SUCCESS (Switch ON)
**Estimated Time:** 25 minutes

---

#### Prerequisites

1. ☐ Node-RED is running at `http://127.0.0.1:1880`
2. ☐ Web UI is running at `http://127.0.0.1:8001` (optional, for sending commands)
3. ☐ MQTT Explorer or monitoring tool installed
4. ☐ Station `station888` with device `001-WATERPUMP` configured

---

#### Step 1: Verify Node-RED is Running (2 minutes)

##### 1.1 Check Process
```bash
lsof -i :1880
```

**Expected:** Shows `node-red` process on port 1880
**Result:** ☐ Pass ☐ Fail

##### 1.2 Check for Multiple Instances
```bash
ps aux | grep node-red | grep -v grep
```

**Expected:** Only ONE node-red process
**Result:** ☐ Pass ☐ Fail
**PID:** _____________

##### 1.3 Access Node-RED UI
Open browser: `http://127.0.0.1:1880`

**Expected:** Node-RED editor loads
**Result:** ☐ Pass ☐ Fail

---

#### Step 2: Configure Test Environment (3 minutes)

##### 2.1 Open Node-RED Debug Panel
Click the "bug" icon on the right sidebar

**Result:** ☐ Panel opened

##### 2.2 Clear Previous Debug Messages
Click the trash icon in debug panel

**Result:** ☐ Messages cleared

##### 2.3 Set Flow Context Variables
In Node-RED debug console, execute:

```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

**Result:** ☐ Variables set
**Screenshot:** _____________

---

#### Step 3: Monitor MQTT Topics (2 minutes)

##### 3.1 Open MQTT Explorer or Terminal
```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_ack/station888/water_pump" \
  -t "data_stream/station888/water_pump" \
  -v
```

**Result:** ☐ Connected
**Connection Time:** _____________

---

#### Step 4: Send Test Command (1 minute)

##### 4.1 Prepare Command
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"manual-test-001","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730445678000}'
```

##### 4.2 Execute Command
**Execution Time:** _____________
**Result:** ☐ Command sent

---

#### Step 5: Observe Message Sequence (20 minutes)

Record all messages in chronological order:

| Time Offset | Message Type | Topic | Status | _debug_execution_id Present? | Notes |
|------------|--------------|-------|--------|------------------------------|-------|
| t=0s | | | | ☐ Yes ☐ No | |
| t=3s | | | | ☐ Yes ☐ No | |
| t=6s | | | | ☐ Yes ☐ No | |
| t=9s | | | | ☐ Yes ☐ No | |
| t=12s | | | | ☐ Yes ☐ No | |
| t=15s | | | | ☐ Yes ☐ No | |
| t=18s | | | | ☐ Yes ☐ No | |

---

#### Step 6: Verify Expected Behavior

##### 6.1 Message Sequence Checklist
- ☐ KEEPALIVE messages appear (1-3 in Phase 1)
- ☐ INITIATED message appears after Phase 1
- ☐ KEEPALIVE messages appear (1-3 in Phase 2)
- ☐ **data_stream message appears BEFORE final status**
- ☐ SUCCESS message appears as final status
- ☐ All messages contain `_debug_execution_id` field

##### 6.2 Timing Verification
- ☐ Messages are ~3 seconds apart
- ☐ Total execution time: 15-25 seconds
- ☐ data_stream appears 1-3 seconds before SUCCESS

##### 6.3 Data Validation
- ☐ All messages have correct `serial`: "STATION888-001-WATERPUMP"
- ☐ All messages have correct `id`: "manual-test-001"
- ☐ `_debug_execution_id` matches pattern: `manual-test-001_{timestamp}`
- ☐ Final state variable updated: `STATUS_PUMP_ON = 1`

---

#### Step 7: Post-Test Verification

##### 7.1 Check Flow Context
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
```

**Expected:** 1 (pump is ON)
**Actual:** _____________
**Result:** ☐ Pass ☐ Fail

---

#### Test Result Summary

**Overall Result:** ☐ PASS ☐ FAIL
**Total Duration:** _____________
**Issues Found:** _____________
**Notes:** _____________

---

## Test Cases - WATER_PUMP

**Version:** v4.2.0
**Last Updated:** 2025-10-27
**Component:** `functions/command-water-pump.js`

---

### Test Environment Setup

#### Prerequisites
1. Node-RED running with simulator flow loaded
2. MQTT broker accessible at `dev.rpro.digitalsmart.city:1883`
3. Station configured: `station888` with device `001-WATERPUMP`
4. MQTT monitoring tool (MQTT Explorer or mosquitto_sub)

#### Initial Configuration

```javascript
// Set via Node-RED debug console or inject node
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Test Command Template

```json
{
  "id": "test-{test_number}",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

**MQTT Topic:** `data_command/station888/water_pump`

---

### Test Case 1: NORMAL Mode - SUCCESS (Switch ON)

#### Description
Test successful pump activation with no errors in NORMAL mode.

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Test Command
```json
{
  "id": "test-001",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2 (optional, may have 1-3 total in Phase 1)
3. **t=~9000ms**: INITIATED
4. **t=~9000ms**: KEEPALIVE #3 (Phase 2 starts)
5. **t=~12000ms**: KEEPALIVE #4 (optional, may have 1-3 total in Phase 2)
6. **t=~16000ms**: **data_stream** published to `data_stream/station888/water_pump`
7. **t=~18000ms**: SUCCESS

**State Changes:**
- `STATUS_PUMP_ON`: 0 → 1 (at SUCCESS)

**Validation Criteria:**
- ☐ All messages contain `_debug_execution_id`
- ☐ data_stream appears BEFORE SUCCESS
- ☐ Total execution time: 15-25 seconds
- ☐ Final status is SUCCESS

---

### Test Case 2: NORMAL Mode - ERROR (Device Has Error)

#### Description
Test error handling when device has an error flag set.

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1);  // Error flag set
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Test Command
```json
{
  "id": "test-002",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: INITIATED
4. **t=~9000ms**: KEEPALIVE #3
5. **t=~12000ms**: KEEPALIVE #4
6. **t=~16000ms**: **data_stream** published
7. **t=~18000ms**: ERROR

**State Changes:**
- `STATUS_PUMP_ON`: Remains 0 (pump does not turn on due to error)

**Validation Criteria:**
- ☐ Final status is ERROR (not SUCCESS)
- ☐ data_stream still appears before ERROR
- ☐ Pump state remains 0

---

### Test Case 3: DISCARDED Mode

#### Description
Test immediate command rejection without any execution.

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "DISCARDED");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Test Command
```json
{
  "id": "test-003",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: DISCARDED (immediately, no delay)

**State Changes:**
- No state changes

**Validation Criteria:**
- ☐ Only one message: DISCARDED
- ☐ No KEEPALIVE, INITIATED, or data_stream messages
- ☐ Response is immediate (<100ms)

---

### Test Case 4: INTERRUPT1 Mode (Early Abort)

#### Description
Test command interruption before INITIATED phase.

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: INTERRUPT (instead of INITIATED)

**Validation Criteria:**
- ☐ No INITIATED message
- ☐ INTERRUPT appears where INITIATED would be
- ☐ No data_stream message
- ☐ No further messages after INTERRUPT

---

### Test Case 5: INTERRUPT2 Mode (Late Abort)

#### Description
Test command interruption after INITIATED phase.

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT2");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: INITIATED
4. **t=~9000ms**: KEEPALIVE #3
5. **t=~12000ms**: KEEPALIVE #4
6. **t=~18000ms**: INTERRUPT (instead of SUCCESS/ERROR)

**Validation Criteria:**
- ☐ INITIATED message appears
- ☐ Phase 2 KEEPALIVE messages appear
- ☐ No data_stream message
- ☐ Final message is INTERRUPT

---

### Test Case 6: TIMEOUT1 Mode (Timeout Before INITIATED)

#### Description
Test timeout scenario in Phase 1 (before INITIATED).

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT1");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: TIMEOUT (instead of INITIATED)

**Validation Criteria:**
- ☐ TIMEOUT appears where INITIATED would be
- ☐ No INITIATED message
- ☐ No Phase 2 messages

---

### Test Case 7: TIMEOUT2 Mode (Timeout After INITIATED)

#### Description
Test timeout scenario in Phase 2 (after INITIATED).

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT2");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: INITIATED
4. **t=~9000ms**: KEEPALIVE #3
5. **t=~12000ms**: KEEPALIVE #4
6. **t=~18000ms**: TIMEOUT (instead of SUCCESS/ERROR)

**Validation Criteria:**
- ☐ INITIATED message appears
- ☐ Phase 2 KEEPALIVE messages appear
- ☐ No data_stream message
- ☐ Final message is TIMEOUT

---

### Test Case 8: ERROR1 Mode (Error Before INITIATED)

#### Description
Test error scenario in Phase 1 (before INITIATED).

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "ERROR1");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: ERROR (instead of INITIATED)

**Validation Criteria:**
- ☐ ERROR appears where INITIATED would be
- ☐ No INITIATED message
- ☐ No Phase 2 messages

---

### Test Case 9: ERROR2 Mode (Error After INITIATED)

#### Description
Test error scenario in Phase 2 (after INITIATED).

#### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "ERROR2");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

#### Expected Behavior

**Message Sequence:**
1. **t=0ms**: KEEPALIVE #1
2. **t=~3000ms**: KEEPALIVE #2
3. **t=~9000ms**: INITIATED
4. **t=~9000ms**: KEEPALIVE #3
5. **t=~12000ms**: KEEPALIVE #4
6. **t=~16000ms**: **data_stream** published
7. **t=~18000ms**: ERROR

**Validation Criteria:**
- ☐ INITIATED message appears
- ☐ Phase 2 KEEPALIVE messages appear
- ☐ data_stream appears before ERROR
- ☐ Final message is ERROR

---

## Test Results Template

**Test Date:** _______________
**Tester:** _______________
**Version:** v4.2.0
**Node-RED Version:** _______________
**Environment:** Development / Staging / Production

---

### Test Case 1: NORMAL Mode - SUCCESS (Switch ON)

#### Test Setup
```javascript
// Execute in Node-RED debug console:
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

**Setup Completed:** ☐ Yes ☐ No

#### Test Execution

**Test Command Sent:** ☐ Yes ☐ No
**Command ID:** _______________
**Timestamp Sent:** _______________

#### Results Captured

##### Message Sequence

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

##### Debug Logs Verification

**Debug Log Checklist:**
- ☐ Shows execution ID (format: `test-001_timestamp`)
- ☐ Shows "Looking for device with commu_id: 001-WATERPUMP"
- ☐ Shows device found successfully
- ☐ Shows MODE: NORMAL
- ☐ Shows all setTimeout IDs
- ☐ No error messages in logs

##### State Verification

**Final Context State:**
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")
```
**Expected:** 1
**Actual:** _____________
**Result:** ☐ Pass ☐ Fail

#### Test Result

**Overall Result:** ☐ PASS ☐ FAIL
**Total Duration:** _______________
**Issues Found:** _____________________________________________
**Screenshots:** _____________________________________________
**Additional Notes:** _____________________________________________

---

### Test Summary

| Test Case | Mode | Expected Result | Actual Result | Pass/Fail | Duration | Notes |
|-----------|------|----------------|---------------|-----------|----------|-------|
| TC-1 | NORMAL | SUCCESS | | ☐ Pass ☐ Fail | | |
| TC-2 | NORMAL (ERROR=1) | ERROR | | ☐ Pass ☐ Fail | | |
| TC-3 | DISCARDED | DISCARDED | | ☐ Pass ☐ Fail | | |
| TC-4 | INTERRUPT1 | INTERRUPT | | ☐ Pass ☐ Fail | | |
| TC-5 | INTERRUPT2 | INTERRUPT | | ☐ Pass ☐ Fail | | |
| TC-6 | TIMEOUT1 | TIMEOUT | | ☐ Pass ☐ Fail | | |
| TC-7 | TIMEOUT2 | TIMEOUT | | ☐ Pass ☐ Fail | | |
| TC-8 | ERROR1 | ERROR | | ☐ Pass ☐ Fail | | |
| TC-9 | ERROR2 | ERROR | | ☐ Pass ☐ Fail | | |

**Total Tests:** 9
**Passed:** _____
**Failed:** _____
**Pass Rate:** _____%

**Overall Assessment:** ☐ All tests passed ☐ Some failures ☐ Major issues

**Sign-off:**
- **Tester:** _______________
- **Date:** _______________
- **Reviewer:** _______________
- **Date:** _______________

---

## Additional Resources

- [Command WATER_PUMP Logic Documentation](COMMAND-WATER-PUMP-LOGIC.md)
- [Command WATER_GATE Logic Documentation](COMMAND-WATER-GATE-LOGIC.md)
- [Main README](README.md)
- [Changelog](CHANGELOG.md)
