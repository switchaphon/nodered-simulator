# MACHINE_NOT_FOUND Feature Documentation

**Version:** v4.3
**Date:** 2025-10-27
**Feature:** Early validation and immediate error response for non-existent devices/stations

---

## 🎯 Feature Overview

Added **device/machine validation** that checks if the commanded device exists **BEFORE** starting any command processing. If the device or station is not found, the system immediately returns `MACHINE_NOT_FOUND` status.

### Benefits:
- ✅ **Fast Fail** - Immediate error response (< 100ms)
- ✅ **No Resource Waste** - Doesn't process invalid commands
- ✅ **Clear Error Message** - Client knows exactly what's wrong
- ✅ **No Silent Failures** - Always sends acknowledgment
- ✅ **Prevents Confusion** - No partial command processing

---

## 📍 Implementation Location

**File:** `functions/command-water-pump.js`
**Lines:** 178-208
**Version:** v4.3-MACHINE-NOT-FOUND-2025-10-27

---

## 🔍 Code Added

### Validation Logic:

```javascript
// ===== DEVICE/MACHINE VALIDATION =====
// Check if device exists before processing command
const stations = flow.get("_stations");
const stationConfig = stations?.[msg.payload.stationCode.toLowerCase()];

if (!stationConfig) {
    node.warn(`[${executionId}] ❌ Station ${msg.payload.stationCode} not found in configuration`);
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}

const serialParts = msg.payload.serial.split('-');
const deviceCommuId = serialParts.slice(1).join('-');

let deviceExists = false;
if (stationConfig.devices && Array.isArray(stationConfig.devices)) {
    for (const device of stationConfig.devices) {
        if (device.commu_id === deviceCommuId) {
            deviceExists = true;
            break;
        }
    }
}

if (!deviceExists) {
    node.warn(`[${executionId}] ❌ Device/Machine ${deviceCommuId} not found in station ${msg.payload.stationCode}`);
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}

if (DEBUG) node.warn(`[${executionId}] ✅ Device ${deviceCommuId} found in station ${msg.payload.stationCode}`);
```

---

## 🚦 Error Scenarios Handled

### Scenario 1: Device Not Found
**Example:** Device `999-NONEXISTENT` doesn't exist in station `station888`

**Command:**
```json
{
  "serial": "STATION888-999-NONEXISTENT",
  "stationCode": "station888"
}
```

**Response:**
```json
{
  "status_command": "MACHINE_NOT_FOUND",
  "serial": "STATION888-999-NONEXISTENT",
  "stationCode": "station888"
}
```

**Debug Log:**
```
❌ Device/Machine 999-NONEXISTENT not found in station station888
```

---

### Scenario 2: Station Not Found
**Example:** Station `nonexistent` doesn't exist in configuration

**Command:**
```json
{
  "serial": "NONEXISTENT-001-WATERPUMP",
  "stationCode": "nonexistent"
}
```

**Response:**
```json
{
  "status_command": "MACHINE_NOT_FOUND",
  "serial": "NONEXISTENT-001-WATERPUMP",
  "stationCode": "nonexistent"
}
```

**Debug Log:**
```
❌ Station nonexistent not found in configuration
```

---

## ⏱️ Execution Flow Comparison

### Before (v4.2) - Silent Failure:

```
t=0ms:    Command received for non-existent device
t=0ms:    KEEPALIVE #1 sent
t=3000ms: KEEPALIVE #2 sent
t=9000ms: INITIATED sent
t=9000ms: KEEPALIVE #3 sent
t=12000ms: KEEPALIVE #4 sent
t=18000ms: Try to trigger data_stream
          → ERROR: Device not found (silent)
          → data_stream NOT published
t=20000ms: SUCCESS sent (but no data_stream!)
          ⚠️  Problem: Command "succeeded" but nothing happened
```

**Issues:**
- ❌ Wasted 20+ seconds processing invalid command
- ❌ Multiple unnecessary MQTT messages sent
- ❌ Error only logged, not reported to client
- ❌ Client thinks command succeeded (SUCCESS) but it didn't
- ❌ Confusing behavior: no data_stream but SUCCESS status

---

### After (v4.3) - Fast Fail:

```
t=0ms:    Command received for non-existent device
t=0ms:    Validation: Device not found
t=0ms:    MACHINE_NOT_FOUND sent immediately
          ✅ Command processing stops
          ✅ No wasted resources
          ✅ Client knows exactly what's wrong
```

**Benefits:**
- ✅ Response in < 100ms (vs 20+ seconds)
- ✅ Only 1 MQTT message sent (vs 7+)
- ✅ Clear error status
- ✅ Client can take immediate action
- ✅ No confusion

---

## 📊 Message Format

### MACHINE_NOT_FOUND ACK Message:

```json
{
  "id": "command-id-123",
  "status_command": "MACHINE_NOT_FOUND",
  "serial": "STATION888-999-NONEXISTENT",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "timestamp": 1730012353000,
  "switch_on": 1,
  "_debug_execution_id": "command-id-123_1730012353678"
}
```

**Topic:** `data_ack/station888/water_pump`

---

## 🧪 Testing

### Test Case 9A: Non-existent Device

**Send:**
```json
{
  "id": "test-009a",
  "status": "CREATED",
  "serial": "STATION888-999-NONEXISTENT",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012353000
}
```

**Expected:**
- ✅ Immediate MACHINE_NOT_FOUND response
- ✅ Debug log: "Device/Machine 999-NONEXISTENT not found"
- ✅ No other messages sent

---

### Test Case 9B: Non-existent Station

**Send:**
```json
{
  "id": "test-009b",
  "status": "CREATED",
  "serial": "NONEXISTENT-001-WATERPUMP",
  "stationCode": "nonexistent",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012354000
}
```

**Expected:**
- ✅ Immediate MACHINE_NOT_FOUND response
- ✅ Debug log: "Station nonexistent not found"
- ✅ No other messages sent

---

### Test Case 1: Valid Device (Regression Test)

**Send:**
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

**Expected:**
- ✅ Normal processing (KEEPALIVE → INITIATED → data_stream → SUCCESS)
- ✅ Debug log: "Device 001-WATERPUMP found"
- ✅ No behavior change from v4.2

---

## 📋 Status Command List

Updated list of all possible `status_command` values:

| Status | Meaning | When Sent |
|--------|---------|-----------|
| KEEPALIVE | Command processing in progress | Every 3 seconds during processing |
| INITIATED | Command started Phase 2 | After Phase 1 complete |
| SUCCESS | Command completed successfully | After all phases, no errors |
| ERROR | Command completed with error | After all phases, device has error |
| INTERRUPT | Command interrupted | INTERRUPT1 or INTERRUPT2 mode |
| TIMEOUT | Command timed out | TIMEOUT mode |
| DISCARDED | Command discarded | DISCARDED mode |
| WRONG_COMMAND | Invalid command format | Invalid status field |
| **MACHINE_NOT_FOUND** | **Device/station not found** | **Immediately if not found** (NEW!) |

---

## 🔄 Integration Impact

### For Clients/Consumers:

**Before v4.3:**
Clients needed to handle:
- SUCCESS
- ERROR
- INTERRUPT
- TIMEOUT
- DISCARDED
- WRONG_COMMAND

**After v4.3:**
Clients should ALSO handle:
- **MACHINE_NOT_FOUND** ← New status!

### Recommended Client Logic:

```javascript
switch (ack.status_command) {
    case 'SUCCESS':
        // Command successful
        break;

    case 'ERROR':
        // Device error, retry later
        break;

    case 'MACHINE_NOT_FOUND':
        // Device doesn't exist - CHECK CONFIGURATION
        // Don't retry - fix the device/station ID first!
        break;

    case 'WRONG_COMMAND':
        // Invalid command format - FIX THE COMMAND
        break;

    // ... handle other statuses
}
```

---

## 🎨 Debug Output Examples

### Success Case (Device Found):
```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.3-MACHINE-NOT-FOUND-2025-10-27
Execution ID: cmd-123_1730012345678
Payload: {...}
[cmd-123_1730012345678] ✅ Station STATION888 is allowed - processing command
[cmd-123_1730012345678] Locked MODE: NORMAL
[cmd-123_1730012345678] ✅ Device 001-WATERPUMP found in station station888
[cmd-123_1730012345678] Device has no error: prev_STATION888-001-WATERPUMP_ERROR = 0
... (continues normally)
```

---

### Error Case (Device Not Found):
```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.3-MACHINE-NOT-FOUND-2025-10-27
Execution ID: cmd-999_1730012353000
Payload: {...}
[cmd-999_1730012353000] ✅ Station STATION888 is allowed - processing command
[cmd-999_1730012353000] Locked MODE: NORMAL
[cmd-999_1730012353000] ❌ Device/Machine 999-NONEXISTENT not found in station station888
[cmd-999_1730012353000] [t+0ms] Sent ACK: MACHINE_NOT_FOUND

(Stops here - no further processing)
```

---

### Error Case (Station Not Found):
```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.3-MACHINE-NOT-FOUND-2025-10-27
Execution ID: cmd-888_1730012354000
Payload: {...}
[cmd-888_1730012354000] ✅ Station NONEXISTENT is allowed - processing command
[cmd-888_1730012354000] Locked MODE: NORMAL
[cmd-888_1730012354000] ❌ Station nonexistent not found in configuration
[cmd-888_1730012354000] [t+0ms] Sent ACK: MACHINE_NOT_FOUND

(Stops here - no further processing)
```

---

## 🔧 Configuration

The validation uses the flow context `_stations` to check device existence:

```javascript
const stations = flow.get("_stations");
```

### Example Station Configuration:
```javascript
{
  "station888": {
    "id": 1,
    "station_id": "station888",
    "devices": [
      {
        "commu_id": "001-WATERPUMP",  // ← This is what we validate
        "template": "water_pump_v1",
        ...
      }
    ]
  }
}
```

### Valid Command:
```json
{
  "serial": "STATION888-001-WATERPUMP",  // Matches commu_id
  "stationCode": "station888"             // Matches station_id
}
```
✅ Device found → Process normally

### Invalid Command:
```json
{
  "serial": "STATION888-999-NONEXISTENT",  // No matching commu_id!
  "stationCode": "station888"
}
```
❌ Device not found → Return MACHINE_NOT_FOUND

---

## 📈 Performance Impact

### Response Time:
- **Before:** 15-20 seconds (full command cycle before discovering error)
- **After:** < 100ms (immediate validation)
- **Improvement:** 99.5% faster error detection

### MQTT Message Load:
- **Before:** 7+ messages (KEEPALIVEs + INITIATED + final status)
- **After:** 1 message (MACHINE_NOT_FOUND)
- **Reduction:** 85% fewer messages for invalid commands

### Resource Usage:
- **Before:** setTimeout timers, flow context lookups, data_stream preparation
- **After:** Simple validation check only
- **Reduction:** Minimal CPU/memory usage for invalid commands

---

## 🚀 Deployment Notes

### Backward Compatibility:
- ✅ **Compatible with v4.2** - No breaking changes for valid devices
- ✅ **New error status** - Clients should add MACHINE_NOT_FOUND handler
- ✅ **Graceful degradation** - Older clients will see it as unknown status

### Migration Steps:

1. **Deploy v4.3 code**
   - Update `command-water-pump.js`
   - Deploy Node-RED flow

2. **Update client code** (recommended)
   - Add MACHINE_NOT_FOUND handler
   - Show user-friendly error message
   - Suggest checking device configuration

3. **Monitor logs**
   - Watch for MACHINE_NOT_FOUND responses
   - Identify misconfigured devices
   - Fix configuration issues

4. **Update documentation**
   - Document MACHINE_NOT_FOUND status
   - Update API docs
   - Update client integration guides

---

## 🐛 Troubleshooting

### Problem: Valid device getting MACHINE_NOT_FOUND

**Possible Causes:**
1. Device commu_id format mismatch
2. Station configuration not loaded
3. Case sensitivity issue

**Debug Steps:**
```javascript
// Check station config
const stations = flow.get("_stations");
console.log(JSON.stringify(stations["station888"], null, 2));

// Check device list
stations["station888"].devices.forEach(d => {
    console.log(`Device: ${d.commu_id}`);
});

// Check serial parsing
const serial = "STATION888-001-WATERPUMP";
const parts = serial.split('-');
const commuId = parts.slice(1).join('-');
console.log(`Parsed commuId: ${commuId}`);
```

---

### Problem: MACHINE_NOT_FOUND not being sent

**Check:**
1. Is the code deployed?
2. Is the version v4.3 or later?
3. Check debug logs for validation messages

---

## 📚 Related Documentation

- [TEST_CASES_WATER_PUMP.md](TEST_CASES_WATER_PUMP.md) - Test Case 9 updated
- [CHANGELOG.md](CHANGELOG.md) - Version history
- [STATION_FILTERING_GUIDE.md](STATION_FILTERING_GUIDE.md) - Station filtering feature

---

## ✅ Summary

### What Changed:
- ✅ Added device/station validation BEFORE command processing
- ✅ Returns MACHINE_NOT_FOUND immediately if device not found
- ✅ Updated code version to v4.3-MACHINE-NOT-FOUND-2025-10-27
- ✅ Added comprehensive error logging
- ✅ Updated Test Case 9 with new expected behavior

### Benefits:
- ✅ 99.5% faster error detection
- ✅ 85% fewer MQTT messages for invalid commands
- ✅ Clear error messaging
- ✅ No silent failures
- ✅ Better resource utilization

### Client Action Required:
- 📝 Add handler for MACHINE_NOT_FOUND status
- 📝 Update error messages to guide users
- 📝 Consider adding device validation on client side

---

**Version:** v4.3
**Status:** Implemented
**Date:** 2025-10-27
**Impact:** Low (backward compatible, new feature)
