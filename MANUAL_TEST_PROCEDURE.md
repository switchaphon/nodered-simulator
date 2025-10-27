# Manual Test Procedure - Test Case 1: NORMAL SUCCESS

**Version:** v4.2.0
**Test:** NORMAL Mode - SUCCESS (Switch ON)
**Estimated Time:** 25 minutes

---

## Prerequisites

1. ☐ Node-RED is running at `http://127.0.0.1:1880`
2. ☐ Web UI is running at `http://127.0.0.1:8001` (optional, for sending commands)
3. ☐ MQTT Explorer or monitoring tool installed
4. ☐ Station `station888` with device `001-WATERPUMP` configured

---

## Step 1: Verify Node-RED is Running (2 minutes)

### 1.1 Check Process
```bash
lsof -i :1880
```

**Expected:** Shows `node-red` process on port 1880
**Result:** ☐ Pass ☐ Fail

### 1.2 Check for Multiple Instances
```bash
ps aux | grep node-red | grep -v grep
```

**Expected:** Only ONE node-red process
**Result:** ☐ Pass ☐ Fail
**PID:** _____________

### 1.3 Access Node-RED UI
Open browser: `http://127.0.0.1:1880`

**Expected:** Node-RED editor loads
**Result:** ☐ Pass ☐ Fail

---

## Step 2: Configure Test Environment (3 minutes)

### 2.1 Open Node-RED Debug Panel
Click the "bug" icon on the right sidebar

**Result:** ☐ Panel opened

### 2.2 Open Debug Console
Click the "Console" tab below the debug panel

**Result:** ☐ Console opened

### 2.3 Set Flow Context Variables
Copy and paste these commands ONE BY ONE into the console, pressing Enter after each:

```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
```
**Result:** ☐ Executed (should see `undefined`)

```javascript
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```
**Result:** ☐ Executed

```javascript
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```
**Result:** ☐ Executed

### 2.4 Verify Configuration
```javascript
flow.get("prev_STATION888-001-WATERPUMP_MODE");
```
**Expected:** `"NORMAL"`
**Actual:** _______________
**Result:** ☐ Pass ☐ Fail

```javascript
flow.get("prev_STATION888-001-WATERPUMP_ERROR");
```
**Expected:** `0`
**Actual:** _______________
**Result:** ☐ Pass ☐ Fail

```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON");
```
**Expected:** `0`
**Actual:** _______________
**Result:** ☐ Pass ☐ Fail

---

## Step 3: Set Up MQTT Monitoring (2 minutes)

### Option A: Using MQTT Explorer (Recommended)

1. Open MQTT Explorer
2. Connect to `dev.rpro.digitalsmart.city:1883`
3. Subscribe to topics:
   - `data_ack/station888/water_pump`
   - `data_stream/station888/water_pump`
4. Clear any existing messages
5. **Start stopwatch or note the time**

**Result:** ☐ Ready to monitor

### Option B: Using Command Line (if mosquitto-clients installed)

```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_ack/station888/water_pump" \
  -t "data_stream/station888/water_pump" \
  -v
```

**Result:** ☐ Subscriber running

---

## Step 4: Send Test Command (1 minute)

### 4.1 Note Start Time
**Start Time:** _______________

### 4.2 Send Command

#### Option A: Using Web UI
1. Navigate to `http://127.0.0.1:8001`
2. Find station `station888`
3. Find device `001-WATERPUMP`
4. Click "Send Command" or similar button
5. Set `switch_on: 1` (ON)
6. Send command

**Command ID Generated:** _______________
**Result:** ☐ Command sent

#### Option B: Using MQTT Publisher
If you have an MQTT publishing tool:

**Topic:** `data_command/station888/water_pump`

**Payload:**
```json
{
  "id": "test-001-manual",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

**Result:** ☐ Command sent

#### Option C: Using Node-RED Inject Node
1. Find the "Test Command" inject node in your flow (or create one)
2. Configure payload as above
3. Click inject button

**Result:** ☐ Command sent

---

## Step 5: Observe and Record Messages (20 seconds)

### 5.1 Monitor MQTT Messages

Watch your MQTT monitoring tool and record each message as it arrives:

#### Message 1: KEEPALIVE #1
**Time:** t=_____ ms (relative to command sent)
**Topic:** data_ack/station888/water_pump
**Status Command:** _______________
**Has _debug_execution_id:** ☐ Yes ☐ No
**Execution ID:** _______________

#### Message 2: KEEPALIVE #2
**Time:** t=_____ ms (Expected: ~3000ms)
**Topic:** data_ack/station888/water_pump
**Status Command:** _______________
**Time since last message:** ~_____ ms (Expected: ~3000ms)

#### Message 3: INITIATED
**Time:** t=_____ ms (Expected: ~9000ms)
**Topic:** data_ack/station888/water_pump
**Status Command:** _______________

#### Message 4: KEEPALIVE #3
**Time:** t=_____ ms (Expected: ~9000ms)
**Topic:** data_ack/station888/water_pump
**Status Command:** _______________

#### Message 5: KEEPALIVE #4
**Time:** t=_____ ms (Expected: ~12000ms)
**Topic:** data_ack/station888/water_pump
**Status Command:** _______________

#### Message 6: data_stream (CRITICAL!)
**Time:** t=_____ ms (Expected: ~19000ms)
**Topic:** data_stream/station888/water_pump
**Contains device data:** ☐ Yes ☐ No
**⭐ This message MUST appear BEFORE SUCCESS message! ⭐**

#### Message 7: SUCCESS
**Time:** t=_____ ms (Expected: ~20000ms)
**Topic:** data_ack/station888/water_pump
**Status Command:** _______________
**Time after data_stream:** ~_____ ms (Expected: ~1000ms)

### 5.2 Message Sequence Validation

**Total messages received:** _____ (Expected: 7 minimum - may be more if extra KEEPALIVEs)
**data_stream appeared BEFORE SUCCESS:** ☐ Yes ☐ No ⭐ CRITICAL ⭐
**All messages have _debug_execution_id:** ☐ Yes ☐ No
**All execution IDs match:** ☐ Yes ☐ No
**3-second intervals maintained:** ☐ Yes ☐ No

---

## Step 6: Check Node-RED Debug Logs (3 minutes)

### 6.1 Switch to Debug Tab
In Node-RED, switch from Console to Debug tab

### 6.2 Find Test Execution Logs
Scroll to find logs with your execution ID

### 6.3 Verify Debug Log Contents

**Look for these specific messages:**

☐ Found: `========================================`
☐ Found: `=== Command WATER_PUMP Received ===`
☐ Found: `CODE VERSION: v4.2-STREAM-BEFORE-ACK-2025-10-27`
☐ Found: `Execution ID: test-001-manual_...`
☐ Found: `Locked MODE: NORMAL`
☐ Found: `Device has no error: prev_STATION888-001-WATERPUMP_ERROR = 0`
☐ Found: `Random KEEPALIVE counts: Phase1=..., Phase2=...`

**Phase 1 Count:** _____ (Should match number of Phase 1 KEEPALIVEs)
**Phase 2 Count:** _____ (Should match number of Phase 2 KEEPALIVEs)

☐ Found: `Phase 1 ends at t+...ms`
☐ Found: `Path: Complex (NORMAL) → Phase 2`
☐ Found: `Phase 2 ends at t+...ms`

**⭐ CRITICAL NEW LOGS (v4.2.0 fixes) ⭐**

☐ Found: `Looking for device with commu_id: 001-WATERPUMP in station station888`
☐ Found: `Successfully prepared data_stream trigger for device 001-WATERPUMP`
☐ Found: `Updated prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON = 1`
☐ Found: `Triggered data_stream (simulate_mode: true/false)`
☐ Found: `Final status: SUCCESS (data_stream scheduled with updated status)`

### 6.4 Check for Error Messages

**Any error messages:** ☐ No ☐ Yes

**If YES, list errors:**
```
_______________________________________________
_______________________________________________
```

**⚠️ Common errors that should NOT appear:**
- ☐ "Device WATERPUMP not found" (This was the v4.1 bug!)
- ☐ "Device ... not found in station"
- ☐ "Station ... not found"

---

## Step 7: Verify Flow Context Update (2 minutes)

### 7.1 Check Pump Status
In Node-RED Console, execute:

```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON");
```

**Expected:** `1` (pump is ON)
**Actual:** _______________
**Result:** ☐ Pass ☐ Fail

### 7.2 Verify Update Sequence
Based on the debug logs, confirm that:

1. ☐ `flow.set()` was called BEFORE data_stream trigger
2. ☐ data_stream was sent AFTER flow.set()
3. ☐ SUCCESS ACK was sent AFTER data_stream

**This sequence is the KEY fix in v4.2.0!**

---

## Step 8: Analyze Test Results (5 minutes)

### 8.1 Timing Analysis

| Phase | Expected Duration | Actual Duration | Pass/Fail |
|-------|-------------------|-----------------|-----------|
| Phase 1 | Varies (1-3 KEEPALIVEs) | _____ KEEPALIVEs | ☐ Pass ☐ Fail |
| INITIATED timing | Phase1End + 3s | _____ ms | ☐ Pass ☐ Fail |
| Phase 2 | Varies (1-3 KEEPALIVEs) | _____ KEEPALIVEs | ☐ Pass ☐ Fail |
| data_stream timing | Phase2End + 1s | _____ ms | ☐ Pass ☐ Fail |
| SUCCESS timing | Phase2End + 3s | _____ ms | ☐ Pass ☐ Fail |
| Total duration | ~15-20s | _____ s | ☐ Pass ☐ Fail |

### 8.2 v4.2.0 Specific Validations

**Fix #1: commuId Parsing**
- ☐ Device lookup succeeded with "001-WATERPUMP"
- ☐ NO error "Device WATERPUMP not found"
- ☐ Debug shows correct commu_id

**Fix #2: data_stream Timing Sequence**
- ☐ flow.set() executed FIRST
- ☐ data_stream published SECOND (with updated status)
- ☐ SUCCESS ACK sent THIRD
- ☐ Timing: flow.set() → data_stream (1s) → SUCCESS (1s)

**Fix #3: Enhanced Debug Logging**
- ☐ All messages include execution ID
- ☐ New debug logs present
- ☐ Error messages visible

---

## Step 9: Final Verification (2 minutes)

### 9.1 Reset Environment
```javascript
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### 9.2 Clear Debug Panel
Click "Clear" button in debug panel

### 9.3 Test Complete
**End Time:** _______________
**Total Test Duration:** _______________

---

## Test Result Summary

### Overall Test Status
**Test Case 1: NORMAL SUCCESS**
☐ **PASS** - All criteria met
☐ **FAIL** - See failures below

### Pass/Fail Criteria

**Must Pass (Critical):**
- ☐ data_stream appears BEFORE SUCCESS ACK
- ☐ Flow context updated to 1
- ☐ NO error "Device WATERPUMP not found"
- ☐ All messages have _debug_execution_id
- ☐ Correct execution sequence: flow.set() → data_stream → SUCCESS

**Should Pass (Important):**
- ☐ 3-second intervals maintained
- ☐ All debug logs present
- ☐ Timing matches expected values (±500ms tolerance)

### Failures (if any)

**Critical Failures:**
```
_______________________________________________
_______________________________________________
```

**Non-Critical Issues:**
```
_______________________________________________
_______________________________________________
```

---

## Screenshots/Evidence

**Attach or paste:**
1. MQTT Explorer screenshot showing message sequence
2. Node-RED debug log screenshot
3. Flow context verification screenshot

---

## Sign-Off

**Tester:** _______________
**Date:** _______________
**Time:** _______________

**Result:** ☐ PASS ☐ FAIL

---

## What to Do Next

### If PASS:
1. ☑ Document results in TEST_RESULTS_TEMPLATE.md
2. Continue with Test Case 2
3. Consider this test case validated for v4.2.0

### If FAIL:
1. Document the failure in detail
2. Check if it's a regression (compare with v4.0/v4.1)
3. Create a bug report with:
   - Exact steps to reproduce
   - Expected vs actual results
   - Debug logs
   - MQTT message captures
4. DO NOT proceed with git push until fixed

---

**Test Procedure Version:** 1.0
**Compatible with:** v4.2.0
**Last Updated:** 2025-10-27
