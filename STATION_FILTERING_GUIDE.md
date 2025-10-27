# Station Filtering Guide - Command WATER_PUMP

**Preventing your simulator from responding to commands for other stations**

---

## ✅ What Was Added

A **station filter** has been added to `command-water-pump.js` at **line 154-166**.

### Code Added:

```javascript
// ===== STATION FILTERING (HARDCODED FOR TESTING) =====
// TODO: Remove or update this filter before production deployment
const ALLOWED_STATIONS = ["STATION888"]; // Add your test stations here

if (!ALLOWED_STATIONS.includes(stationPrefix)) {
    if (DEBUG) {
        node.warn(`[${executionId}] ⚠️  FILTERED: Station ${stationPrefix} not in allowed list [${ALLOWED_STATIONS.join(', ')}]`);
        node.warn(`[${executionId}] Command ignored - no response sent`);
    }
    return null; // Ignore command silently (no ACK sent)
}

if (DEBUG) node.warn(`[${executionId}] ✅ Station ${stationPrefix} is allowed - processing command`);
```

---

## 🎯 How It Works

### Before Filtering (Problem):
```
MQTT: command for STATION001 arrives
  ↓
Your simulator receives it
  ↓
Processes the command (even though it's not yours!)
  ↓
Sends data_ack to MQTT
  ↓
⚠️  PROBLEM: Multiple simulators respond to the same command!
```

### After Filtering (Solution):
```
MQTT: command for STATION001 arrives
  ↓
Your simulator receives it
  ↓
Checks: Is STATION001 in ALLOWED_STATIONS?
  ↓
NO → return null (silently ignore, no ACK sent)

MQTT: command for STATION888 arrives
  ↓
Your simulator receives it
  ↓
Checks: Is STATION888 in ALLOWED_STATIONS?
  ↓
YES → Process normally and send ACK ✅
```

---

## 🔧 How to Customize

### Option 1: Allow Multiple Stations (Recommended)

Edit line 156 in `command-water-pump.js`:

```javascript
const ALLOWED_STATIONS = ["STATION888", "STATION999", "TESTSTATION"];
```

### Option 2: Allow All Stations (Testing Only)

To disable filtering temporarily:

```javascript
const ALLOWED_STATIONS = ["STATION888"]; // Keep this line

// Comment out the filter:
// if (!ALLOWED_STATIONS.includes(stationPrefix)) {
//     if (DEBUG) {
//         node.warn(`[${executionId}] ⚠️  FILTERED...`);
//         node.warn(`[${executionId}] Command ignored...`);
//     }
//     return null;
// }
```

### Option 3: Dynamic Filtering from Config

For more advanced filtering, you could load from configuration:

```javascript
// Get allowed stations from flow context
const stations = flow.get("_stations");
const ALLOWED_STATIONS = Object.keys(stations).map(s => s.toUpperCase());
```

---

## 📊 What You'll See in Debug Logs

### When Command is ALLOWED (STATION888):

```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.2-STREAM-BEFORE-ACK-2025-10-27
Execution ID: test-001_1730012345678
Payload: {...}
[test-001_1730012345678] ✅ Station STATION888 is allowed - processing command
[test-001_1730012345678] Locked MODE: NORMAL
... (continues processing)
```

### When Command is FILTERED (STATION001):

```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.2-STREAM-BEFORE-ACK-2025-10-27
Execution ID: cmd-999_1730012345678
Payload: {...}
[cmd-999_1730012345678] ⚠️  FILTERED: Station STATION001 not in allowed list [STATION888]
[cmd-999_1730012345678] Command ignored - no response sent

(Processing stops here - NO data_ack sent!)
```

---

## 🧪 Testing the Filter

### Test 1: Allowed Station (Should Process)

Send command for **STATION888**:

```json
{
  "id": "test-allowed",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

**Expected:**
- ✅ Command processed
- ✅ ACK messages sent
- ✅ Debug shows "Station STATION888 is allowed"

---

### Test 2: Filtered Station (Should Ignore)

Send command for **STATION001**:

```json
{
  "id": "test-filtered",
  "status": "CREATED",
  "serial": "STATION001-001-WATERPUMP",
  "stationCode": "station001",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012345678
}
```

**Expected:**
- ✅ Command received but ignored
- ✅ NO ACK messages sent (silent)
- ✅ Debug shows "FILTERED: Station STATION001 not in allowed list"

---

## 🚀 Deployment Scenarios

### Scenario 1: Local Development (Current Setup)

```javascript
// Allow only your test station
const ALLOWED_STATIONS = ["STATION888"];
```

**Use Case:** Testing on your local machine, don't want to interfere with other developers

---

### Scenario 2: Shared Development Server

```javascript
// Allow multiple development stations
const ALLOWED_STATIONS = [
    "STATION888",  // Your test station
    "STATION999",  // Another dev's station
    "TESTSTATION"  // Shared test station
];
```

**Use Case:** Multiple developers sharing the same MQTT broker

---

### Scenario 3: Production (Remove Filter or Make Dynamic)

**Option A: Remove hardcoded filter**
```javascript
// Comment out or remove the ALLOWED_STATIONS filter
// Let production environment handle all stations
```

**Option B: Load from configuration**
```javascript
// Load assigned stations from environment or config
const ALLOWED_STATIONS = process.env.ASSIGNED_STATIONS?.split(',') || [];
```

---

## 🔒 Security Benefits

### Prevents:
1. ✅ **Duplicate Responses** - Only one simulator responds per station
2. ✅ **Cross-Contamination** - Dev stations don't interfere with prod stations
3. ✅ **Accidental Overrides** - Test data doesn't pollute production
4. ✅ **Resource Waste** - Simulator doesn't process commands it shouldn't

### Example Problem Prevented:

**Without Filter:**
```
Production MQTT: command for STATION001
  ↓
Dev Simulator receives it
  ↓
Dev Simulator sends ACK with simulate_mode data
  ↓
⚠️  Production system receives FAKE test data!
```

**With Filter:**
```
Production MQTT: command for STATION001
  ↓
Dev Simulator receives it
  ↓
Dev Simulator checks filter
  ↓
STATION001 not in [STATION888] → Ignore
  ↓
✅ No response sent, production unaffected
```

---

## 📝 Best Practices

### 1. Always Use Filtering in Shared Environments
If multiple Node-RED instances connect to the same MQTT broker, **ALWAYS** use station filtering.

### 2. Document Your Allowed Stations
Add a comment explaining which stations are assigned:

```javascript
// Development stations assigned to this simulator:
// - STATION888: Primary test station
// - STATION999: Secondary test station
const ALLOWED_STATIONS = ["STATION888", "STATION999"];
```

### 3. Update the TODO Comment
The code includes a TODO reminder:

```javascript
// TODO: Remove or update this filter before production deployment
```

Before production:
- Remove the hardcoded list
- Or implement dynamic filtering
- Or document why it should stay

### 4. Test Both Scenarios
Always test:
- ✅ Commands for allowed stations (should work)
- ✅ Commands for filtered stations (should be ignored)

---

## 🆘 Troubleshooting

### Problem: My station is being filtered!

**Check:**
```javascript
const ALLOWED_STATIONS = ["STATION888"]; // Is your station in this list?
```

**Solution:** Add your station code in UPPERCASE:
```javascript
const ALLOWED_STATIONS = ["STATION888", "YOURSTATION"];
```

---

### Problem: Station filter not working, still processing all commands

**Check:**
1. Did you deploy the flow after editing?
2. Is the filter code actually in the file?
3. Check the `stationPrefix` variable matches your format

**Debug:**
```javascript
if (DEBUG) node.warn(`[${executionId}] stationPrefix = ${stationPrefix}`);
if (DEBUG) node.warn(`[${executionId}] ALLOWED_STATIONS = ${JSON.stringify(ALLOWED_STATIONS)}`);
```

---

### Problem: Case sensitivity issues

The filter converts to uppercase automatically:

```javascript
const stationPrefix = msg.payload.stationCode.toUpperCase(); // Line 150
```

So these all work:
- `"station888"` → `"STATION888"` ✅
- `"Station888"` → `"STATION888"` ✅
- `"STATION888"` → `"STATION888"` ✅

---

## 📦 Summary

### What Changed:
- ✅ Added station filter at line 154-166
- ✅ Only processes commands for stations in ALLOWED_STATIONS array
- ✅ Silently ignores commands for other stations (no ACK sent)
- ✅ Debug logs show filtered vs allowed stations

### Current Configuration:
```javascript
const ALLOWED_STATIONS = ["STATION888"];
```

### To Add More Stations:
```javascript
const ALLOWED_STATIONS = ["STATION888", "STATION999", "TESTSTATION"];
```

### To Disable Filter:
Comment out the `if (!ALLOWED_STATIONS.includes(...))` block

---

## 🔄 Applying Changes

### Step 1: Edit the File
The filter is already added! Just customize the `ALLOWED_STATIONS` array if needed.

### Step 2: Sync to Flow (if using sync script)
```bash
npm run sync
```

Or manually update the flow JSON.

### Step 3: Deploy in Node-RED
Click the "Deploy" button in Node-RED.

### Step 4: Test
Send a command for STATION888 (should work)
Send a command for STATION001 (should be filtered)

---

## 📚 Related Documentation

- See CHANGELOG.md for version history
- See README.md Production Recommendations section
- See TEST_CASES_WATER_PUMP.md for testing procedures

---

**Created:** 2025-10-27
**Version:** v4.2.0+filter
**Location:** functions/command-water-pump.js lines 154-166
