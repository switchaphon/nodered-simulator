# Abort Command ACK Logging Fix

**Status:** Implemented & Synced
**Date:** 2025-11-27
**Files Modified:** `functions/command-water-gate.js`

---

## Problem

Abort command (is_abort=1) was not receiving data_ack response despite successful execution in Node-RED.

**Root Cause:** The ACK message was being sent by Node-RED via `node.send()`, but without explicit logging it was impossible to verify if the message was actually published to MQTT.

---

## Changes Made

### 1. **Enable DEBUG Mode** (Line 7)
```javascript
const DEBUG = true;  // Changed from false
```
This enables detailed debug logging for the entire command handler.

### 2. **Add Explicit ACK Logging** (Lines 145-154)

**Before:**
```javascript
if (delayMs) {
    setTimeout(() => {
        node.send([ackMsg, null]);
        if (DEBUG) node.warn(`[${execId}] [t+${delayMs}ms] Sent ACK: ${status}`);
    }, delayMs);
} else {
    node.send([ackMsg, null]);
    if (DEBUG) node.warn(`[${execId}] [t+0ms] Sent ACK: ${status}`);
}
```

**After:**
```javascript
if (delayMs) {
    setTimeout(() => {
        node.send([ackMsg, null]);
        // Always log ACK sending for visibility (not DEBUG-dependent)
        node.warn(`[${execId}] ✓ [t+${delayMs}ms] Sent ACK: ${status} → ${ackMsg.topic}`);
        if (DEBUG) node.warn(`[${execId}] [ACK Details] payload: ${JSON.stringify(ack.status_command)}`);
    }, delayMs);
} else {
    node.send([ackMsg, null]);
    // Always log ACK sending for visibility (not DEBUG-dependent)
    node.warn(`[${execId}] ✓ [t+0ms] Sent ACK: ${status} → ${ackMsg.topic}`);
    if (DEBUG) node.warn(`[${execId}] [ACK Details] payload: ${JSON.stringify(ack.status_command)}`);
}
```

**Key Improvements:**
- ACK sending **ALWAYS logged** (not just when DEBUG=true)
- Topic included in log message for verification
- Checkmark (✓) makes it easy to spot ACK messages in logs
- Additional DEBUG-level details for troubleshooting

### 3. **Handle Missing Fields** (Line 108)

**Before:**
```javascript
target_door_level: msg.payload.target_door_level,
```

**After:**
```javascript
target_door_level: msg.payload.target_door_level ?? null,  // Handle undefined (e.g., abort commands)
```

**Why:** Abort commands don't include `target_door_level`, which could result in `undefined` in the ACK payload. Now it safely converts to `null`.

---

## Testing Instructions

### Step 1: Deploy Updated Flow

1. Import the updated `flows/flows.json` to Node-RED (already synced)
2. Deploy in Node-RED UI

### Step 2: Send Test Abort Command

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_gate" \
  -m '{"id":"test-abort-001","serial":"STATION888-001-WATERGATE","stationCode":"station888","measurement":"WATER_GATE","is_abort":1}'
```

### Step 3: Check Node-RED Logs

Look for ONE of these messages:

**✓ Abort ACK Sent (SUCCESS):**
```
[test-abort-001_...] ✓ [t+0ms] Sent ACK: SUCCESS → data_ack/station888/water_gate
```

**✗ Abort Not Accepted (ERROR - no command to abort):**
```
[test-abort-001_...] ✓ [t+0ms] Sent ACK: ERROR → data_ack/station888/water_gate
```

### Step 4: Verify MQTT Delivery

**Monitor MQTT for ACK message:**
```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_ack/+/+" -v
```

Expected output:
```
data_ack/station888/water_gate {"id":"test-abort-001",...,"status_command":"SUCCESS",...}
```

### Step 5: Verify in Application

Check if your application receives the ACK on the `data_ack/station888/water_gate` topic.

---

## Diagnostic Flowchart

```
Send Abort Command
        │
        ├─→ Node-RED Logs show "✓ Sent ACK"?
        │   ├─→ YES: ACK was sent to MQTT
        │   │   ├─→ MQTT Monitor shows message?
        │   │   │   ├─→ YES: MQTT broker is working
        │   │   │   │   └─→ Check application subscription pattern
        │   │   │   └─→ NO: MQTT publish node issue
        │   │   │       ├─→ Check Node-RED flow wiring
        │   │   │       ├─→ Check MQTT node configuration
        │   │   │       └─→ Check MQTT broker connectivity
        │   │
        │   └─→ NO: node.send() failed
        │       └─→ Check Node-RED function node output connections
        │
        └─→ Application receives ACK?
            ├─→ YES: Everything working ✓
            └─→ NO: Check topic subscription and connection
```

---

## What To Do If ACK Still Not Received

### If "Sent ACK" is logged but application doesn't receive it:

1. **Check Application Subscription:**
   ```bash
   # Monitor what topics the application is actually receiving
   mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v | head -20
   ```

2. **Check Topic Mismatch:**
   - Verify application subscribes to: `data_ack/station888/water_gate`
   - Or use wildcard: `data_ack/+/+` or `data_ack/#`

3. **Check MQTT Connection:**
   - Verify MQTT broker is accessible and not dropping connections
   - Check QoS settings in MQTT publish node (should be 1 or 2, not 0)

### If "Sent ACK" is NOT logged:

1. **Check Function Node Output Wiring:**
   - Open Node-RED flow editor
   - Select "Command WATER_GATE" function node
   - Verify output #0 is connected to MQTT publisher

2. **Check Node-RED Logs for Errors:**
   ```bash
   # Look for any error messages around the function node
   ```

3. **Verify Code Changes Deployed:**
   - Run: `npm run sync`
   - Re-import flows.json in Node-RED
   - Re-deploy

---

## Reverting DEBUG Mode (Production)

After testing and confirming the fix, change line 7 back to:
```javascript
const DEBUG = false;
```

Then run:
```bash
npm run sync
```

**Note:** The explicit ACK logging (✓ message) will remain enabled even with DEBUG=false, providing ongoing visibility into ACK delivery.

---

## Files Changed Summary

| File | Lines | Change |
|------|-------|--------|
| `command-water-gate.js` | 7 | DEBUG = true (temporary) |
| `command-water-gate.js` | 108 | Add ?? null fallback |
| `command-water-gate.js` | 145-154 | Add explicit ACK logging |
| `flows/flows.json` | (synced) | Updated function code |

---

## Version Update Recommended

Once tested and working, update:
```javascript
const CODE_VERSION = "v4.6-ACK-LOGGING-VISIBILITY-2025-11-27";
```

