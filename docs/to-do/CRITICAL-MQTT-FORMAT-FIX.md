# 🔴 CRITICAL: MQTT Payload Format Fix

**Date:** 2025-11-22
**Issue:** All automated tests were failing due to incorrect MQTT payload format
**Status:** ✅ RESOLVED

---

## The Problem

All test commands were sending MQTT payloads as **single objects**:

```json
{
  "id": "test-cmd-001",
  "status": "CREATED",
  "serial": "STATION999-001-WATERGATE",
  ...
}
```

But Node-RED expects **arrays** of command objects:

```json
[
  {
    "id": "test-cmd-001",
    "status": "CREATED",
    "serial": "STATION999-001-WATERGATE",
    ...
  }
]
```

---

## The Discovery

**Credit:** User discovered this by reviewing `build-data-command-payload.js`

The file shows that Node-RED's MQTT command handler expects:
```javascript
let command_messages = []  // Array, not single object
```

---

## The Fix

### ❌ WRONG Format (Before)

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_gate" \
  -m '{"id":"test","status":"CREATED","serial":"STATION888-001-WATERGATE","stationCode":"STATION888","measurement":"WATER_GATE","target_door_level":100}'
```

### ✅ CORRECT Format (After)

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_gate" \
  -m '[{"id":"test","status":"CREATED","serial":"STATION888-001-WATERGATE","stationCode":"STATION888","measurement":"WATER_GATE","target_door_level":100,"timestamp":'$(date +%s)'}]'
```

**Key changes:**
1. ✅ Wrap JSON in array brackets `[...]`
2. ✅ Add `timestamp` field with current unix timestamp
3. ✅ Maintain all other fields unchanged

---

## Verification Test

After applying the fix:

```bash
# Terminal 1: Watch for responses
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_ack/station888/#" -v

# Terminal 2: Send corrected command
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_gate" \
  -m '[{"id":"test-array-format","status":"CREATED","serial":"STATION888-001-WATERGATE","stationCode":"STATION888","measurement":"WATER_GATE","target_door_level":50,"timestamp":'$(date +%s)'}]'
```

**Result:** ✅ SUCCESS - Received ACK messages:
- `STATION_NOT_FOUND` (station config needs loading)
- `KEEPALIVE` (command processing started)

---

## Files Updated

| File | Status | Changes |
|------|--------|---------|
| `scripts/test-abort-feature.sh` | ✅ Updated | `send_command()` now auto-wraps in array |
| `docs/to-do/abort-test-guide.md` | ✅ Updated | All test scenarios use array format |
| `docs/to-do/abort-implementation-status.md` | ✅ Updated | Quick test uses array format + warning |
| `docs/to-do/CRITICAL-MQTT-FORMAT-FIX.md` | ✅ Created | This document |

---

## Impact on Testing

**Before Fix:**
- ❌ 0/5 tests passing
- ❌ No ACK messages received
- ❌ Node-RED silently ignored malformed payloads

**After Fix:**
- ✅ MQTT messages received by Node-RED
- ✅ ACK responses generated
- ⏳ Remaining issue: Station configuration needs loading

---

## Next Steps

1. ✅ **Array format fix** - COMPLETE
2. ⏳ **Load station configuration** - Manual step required:
   - Go to Node-RED UI (http://127.0.0.1:1880/)
   - Click "Initial Global Utilities functions" inject
   - Click "Start Simulation" inject
3. ⏳ **Run tests** - Once config loaded, all tests should pass

---

## Lessons Learned

1. **Always verify payload format** when MQTT messages aren't being processed
2. **Check source code** (like `build-data-command-payload.js`) for expected formats
3. **MQTT datatype setting** matters: Node-RED MQTT In node set to `datatype: json`
4. **Silent failures** are hard to debug - always monitor MQTT topics when troubleshooting

---

**Resolution:** ✅ MQTT payload format corrected across all test scripts and documentation.

