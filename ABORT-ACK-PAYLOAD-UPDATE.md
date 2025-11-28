# Abort Command ACK Payload Update

**Date:** 2025-11-27
**Version:** v4.6 (Abort ACK differentiation)
**Status:** Implemented & Synced ✓

---

## Changes Summary

Modified the `sendAck()` function in [command-water-gate.js](functions/command-water-gate.js) to differentiate abort command ACK payloads from normal command ACK payloads.

---

## Before vs After

### Normal Command ACK (Unchanged)

**Example Command:**
```json
{
  "id": "cmd123",
  "target_door_level": 300,
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "station888",
  "measurement": "WATER_GATE"
}
```

**ACK Payload:**
```json
{
  "id": "cmd123",
  "status_command": "SUCCESS",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "station888",
  "measurement": "WATER_GATE",
  "timestamp": 1764232714226,
  "target_door_level": 300,           ← Included
  "sensor_door_level": 300,
  "status_fully_open": 0,
  "status_fully_close": 0,
  "_debug_execution_id": "cmd123_1764232714226"
}
```

---

### Abort Command ACK (Modified)

**Example Command:**
```json
{
  "id": "abort456",
  "is_abort": 1,                      ← Abort flag
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "station888",
  "measurement": "WATER_GATE"
}
```

**ACK Payload (BEFORE - with null field):**
```json
{
  "id": "abort456",
  "status_command": "SUCCESS",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "station888",
  "measurement": "WATER_GATE",
  "timestamp": 1764232742985,
  "target_door_level": null,          ← Was always null
  "sensor_door_level": 88,
  "status_fully_open": 0,
  "status_fully_close": 0,
  "_debug_execution_id": "abort456_1764232742985"
}
```

**ACK Payload (AFTER - with context from original command):**
```json
{
  "id": "abort456",
  "status_command": "SUCCESS",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "station888",
  "measurement": "WATER_GATE",
  "timestamp": 1764232742985,
  "is_abort": 1,                      ← NEW: Identifies abort ACK
  "target_door_level": 300,           ← NEW: From Command1's flow context
  "sensor_door_level": 88,
  "status_fully_open": 0,
  "status_fully_close": 0,
  "_debug_execution_id": "abort456_1764232742985"
}
```

**Changes:**
- ✓ Added `is_abort: 1` field to identify abort command ACKs
- ✓ Added `target_door_level` from flow context (set by Command1 being aborted)

---

## Implementation Details

### Code Changes (command-water-gate.js)

**Location:** Lines 94-124

```javascript
function sendAck(status, delayMs, execId) {
    // Read dynamic values from flow context
    const ctxPrefix = `prev_${msg.payload.serial}`;
    const currentDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL");
    const statusFullyOpen = flow.get(ctxPrefix + "_STATUS_FULLY_OPEN");
    const statusFullyClose = flow.get(ctxPrefix + "_STATUS_FULLY_CLOSE");

    // ✓ NEW: Check if this is an abort command
    const isAbortCommand = msg.payload.is_abort === 1;

    const ack = {
        id: msg.payload.id,
        status_command: status,
        serial: msg.payload.serial,
        stationCode: msg.payload.stationCode,
        measurement: "WATER_GATE",
        timestamp: Date.now(),
        sensor_door_level: currentDoorLevel,
        status_fully_open: statusFullyOpen,
        status_fully_close: statusFullyClose,
        _debug_execution_id: execId
    };

    // ✓ NEW: Conditionally add fields based on command type
    if (isAbortCommand) {
        // For abort commands: add is_abort flag and get target_door_level from flow context
        // (set by the original command being aborted)
        ack.is_abort = 1;
        ack.target_door_level = flow.get(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL") || null;
    } else {
        // For normal commands: add target_door_level from command payload
        ack.target_door_level = msg.payload.target_door_level;
    }

    // ... rest of function
}
```

---

## Benefits

### 1. **Clear Identification**
- Application can easily identify abort ACKs with `is_abort === 1`
- No ambiguity between abort and normal command ACKs

### 2. **Complete Context Information**
- Abort ACK includes original command's `target_door_level` from flow context
- Shows what the gate was supposed to reach before being aborted
- Useful for application to understand the interrupted state

### 3. **Better API Design**
- Self-documenting payload structure
- All relevant information in one ACK message

### 4. **Application Logic Simplification**

**Before (ambiguous):**
```javascript
// Application had to track original command separately
if (ack.target_door_level === null) {
    // Maybe abort? Or error? Not clear
    // And we lost the original target information
}
```

**After (explicit with context):**
```javascript
// Clear and unambiguous with full context
if (ack.is_abort === 1) {
    // This is definitely an abort ACK
    console.log(`Gate was going to ${ack.target_door_level}cm`);
    console.log(`Gate stopped at ${ack.sensor_door_level}cm`);
    handleAbortSuccess(ack);
} else {
    // This is a normal command ACK
    handleNormalSuccess(ack);
}
```

### 5. **Data Consistency**
- Both normal and abort ACKs have `target_door_level` field
- Different sources: normal = payload, abort = flow context
- Consistent payload structure makes parsing easier

---

## Testing

### Test Case 1: Normal Command ACK

**Send:**
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_gate" \
  -m '{"id":"test-normal-001","target_door_level":200,"serial":"STATION888-001-WATERGATE","stationCode":"station888","measurement":"WATER_GATE","timestamp":1234567890}'
```

**Expected ACK:**
```json
{
  "id": "test-normal-001",
  "status_command": "SUCCESS",
  "target_door_level": 200,  ← Present
  "is_abort": (not present),  ← Absent
  ...
}
```

### Test Case 2: Abort Command ACK

**Send:**
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_gate" \
  -m '{"id":"test-abort-001","is_abort":1,"serial":"STATION888-001-WATERGATE","stationCode":"station888","measurement":"WATER_GATE","timestamp":1234567890}'
```

**Expected ACK:**
```json
{
  "id": "test-abort-001",
  "status_command": "SUCCESS",
  "is_abort": 1,              ← Present
  "target_door_level": 200,   ← Present (from Command1's flow context)
  ...
}
```

**Note:** If no command is currently in progress, the abort will return ERROR:
```json
{
  "id": "test-abort-001",
  "status_command": "ERROR",
  ...
}
```

---

## Deployment Steps

1. ✓ Modified `functions/command-water-gate.js`
2. ✓ Ran `npm run sync` (40 functions updated)
3. ✓ Updated `flows/flows.json`
4. **Next:** Import `flows/flows.json` to Node-RED UI
5. **Next:** Deploy in Node-RED
6. **Next:** Test both normal and abort commands
7. **Next:** Verify application receives correct payload structures

---

## Backward Compatibility

### Breaking Change: NO

**Reason:**
- Normal command ACKs: **No change** (still includes `target_door_level`)
- Abort command ACKs: **Improved** (removed useless `null` field, added identifying flag)

**Application Migration:**
- Old applications: Will still work (no required changes)
- New applications: Can use `is_abort` flag for cleaner logic
- Recommended: Update application to check `is_abort` field

---

## Related Changes

This change complements the previous fixes:

1. **QoS 1 Fix** (Node-RED UI)
   - Ensures abort ACKs are always delivered
   - No more dropped messages during high traffic

2. **Explicit ACK Logging** (lines 146, 152)
   - Always logs ACK sending for visibility
   - Makes debugging easier

3. **NULL Fallback** (removed, now conditional)
   - Was: `target_door_level: msg.payload.target_door_level ?? null`
   - Now: Conditional inclusion based on `is_abort` flag

---

## Files Modified

1. **functions/command-water-gate.js**
   - Lines 101-124: Modified `sendAck()` function
   - Added abort command detection
   - Conditional field inclusion logic

2. **flows/flows.json** (synced automatically)
   - Updated via `npm run sync`

---

## Version History

| Version | Date | Change |
|---------|------|--------|
| v4.5 | 2025-11-22 | Abort race condition fixes |
| v4.6 | 2025-11-27 | FIFO queue + QoS fix + ACK logging |
| **v4.6+** | **2025-11-27** | **Abort ACK payload differentiation** |

---

**End of Document**
