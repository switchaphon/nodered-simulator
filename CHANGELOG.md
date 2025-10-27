# Changelog - NodeRED Simulator

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.2.0] - 2025-10-27

### Fixed
- **Critical Bug: Device Lookup in `triggerDataStreamPublish()`**
  - Fixed `commuId` extraction from serial number
  - **Before:** Used `serialParts[2]` which extracted only `"WATERPUMP"` from `"STATION888-001-WATERPUMP"`
  - **After:** Uses `serialParts.slice(1).join('-')` to correctly extract `"001-WATERPUMP"`
  - **Impact:** `data_stream` was silently failing with error "Device WATERPUMP not found in station"
  - **File:** `functions/command-water-pump.js` line 69

- **Critical Bug: Data Stream Timing for SUCCESS Status**
  - Reorganized execution sequence to ensure `flow.set()` completes before `data_stream` trigger
  - **Before:** `data_stream` was triggered with potentially stale pump status
  - **After:** Sequence is now `flow.set()` → `data_stream` (1s delay) → `SUCCESS ACK` (2s delay)
  - **Impact:** Guarantees data_stream always publishes with the latest, updated pump status
  - **File:** `functions/command-water-pump.js` lines 232-290

### Changed
- **Enhanced Debug Logging**
  - Added `execId` parameter to `triggerDataStreamPublish()` function
  - All debug messages now include execution ID for better tracking
  - Added debug log: "Looking for device with commu_id: {id} in station {station}"
  - Added debug log: "Successfully prepared data_stream trigger for device {id}"
  - Changed error messages to always display (not only when DEBUG=true)

- **Code Version Updated**
  - Updated from `v4.0-WITH-SETTIMEOUT-3SEC-2024-10-24`
  - Updated to `v4.2-STREAM-BEFORE-ACK-2025-10-27`

### Added
- **Git Infrastructure**
  - Created `.gitignore` for Node-RED/Node.js project
  - Excludes: node_modules, runtime configs, backups, IDE files, sensitive data
  - First git commit and version tag (v4.2.0)

### Timeline
- **Phase 1 (Morning):** Discovered `data_stream` was not being triggered
- **Phase 2 (Afternoon):** Found commuId parsing bug causing device lookup failure
- **Phase 3 (Afternoon):** Fixed commuId extraction with `slice(1).join('-')`
- **Phase 4 (Late Afternoon):** Reorganized timing to ensure flow.set() → data_stream → ACK sequence
- **Phase 5 (Evening):** Git initialization and comprehensive documentation

## [4.1.0] - 2025-10-27 (Intermediate - Not Released)

### Changed
- Fixed `commuId` extraction only (incomplete fix)
- Did not address timing sequence issue

**Note:** This version was never released. Issues discovered during development led directly to v4.2.0.

## [4.0.0] - 2024-10-24 - Major Debugging Session & Code Improvements

### Issues Discovered
1. **Ghost MQTT Messages Problem**
   - INITIATED and SUCCESS messages appearing without `_debug_execution_id`
   - Messages appeared 10-20 seconds after command execution
   - Initial hypothesis: Old setTimeout timers from previous code versions

### Root Cause Analysis
After extensive investigation, discovered the real issue:
- **Multiple NodeRED instances** listening to the same MQTT broker (`dev.rpro.digitalsmart.city`)
- Production NodeRED flow was ALSO receiving commands meant for development
- Production code had issues:
  - Hardcoded 20-second setTimeout delays
  - No proper mode handling (missing `return null`)
  - No `_debug_execution_id` tracking
  - Processing commands for all stations (no filtering)

### Solution
Disabled the production NodeRED flow node → Ghost messages disappeared!

### Code Improvements

#### Command WATER_PUMP (v4.0-WITH-SETTIMEOUT-3SEC-2024-10-24)
**Changes:**
- ✅ Restored setTimeout with 3-second intervals for realistic simulation
- ✅ Added `_debug_execution_id` to ALL messages for tracking
- ✅ Proper mode handling with early returns
- ✅ Random KEEPALIVE counts (1-3) for Phase 1 and Phase 2
- ✅ Proper timing sequence:
  - Phase 1: KEEPALIVE messages every 3 seconds
  - INITIATED: After Phase 1 + 3 seconds
  - Phase 2: KEEPALIVE messages every 3 seconds
  - data_stream: Phase2End + 1 second
  - Final status: Phase2End + 3 seconds

**File:** `functions/command-water-pump.js`

#### Command WATER_GATE (v3.0-NO-SETTIMEOUT-2024-10-24)
**Changes:**
- ✅ Removed all setTimeout calls (immediate message sending)
- ✅ Added `_debug_execution_id` for tracking
- ✅ Proper mode handling

**File:** `functions/command-water-gate.js`

### Key Learnings

1. **Debug Field is Critical**
   - `_debug_execution_id` field helped identify which instance sent messages
   - Messages without this field = production instance
   - Messages with this field = development instance

2. **MQTT Broker Architecture**
   - Multiple subscribers on same topic = multiple message processing
   - Need proper station/serial filtering in production
   - Consider separate MQTT brokers for dev/prod

3. **setTimeout Behavior**
   - setTimeout timers persist in Node.js event loop
   - Flow redeployment doesn't cancel existing timers
   - Complete process restart required to clear timers

### Recommendations for Production

1. **Add Station Filtering**
   ```javascript
   // Only process commands for assigned stations
   const assignedStations = ['STATION001', 'STATION002'];
   if (!assignedStations.includes(msg.payload.stationCode.toUpperCase())) {
       return null; // Ignore commands for other stations
   }
   ```

2. **Add return null After Mode Checks**
   ```javascript
   if (mode === 'DISCARDED' || mode === 'INTERRUPT') {
       sendAck(mode, 0, executionId);
       return null; // CRITICAL: Stop processing
   }
   ```

3. **Use Consistent Timing**
   - Replace hardcoded delays (10000, 20000) with calculated intervals
   - Use 3-second intervals for KEEPALIVE messages
   - Make timing configurable via flow context

4. **Add Debug Tracking**
   - Include `_debug_execution_id` in all messages
   - Add code version to debug output
   - Log execution paths for troubleshooting

### Files Modified

- `functions/command-water-pump.js` - Final version with setTimeout
- `functions/command-water-gate.js` - Version without setTimeout
- `simulator_flow.json` - Updated with new function code
- `settings.js` - Changed flowFile to 'simulator_flow.json'
- `update_flow.py` - Script to update WATER_PUMP function
- `update_both_flows.py` - Script to update both WATER_PUMP and WATER_GATE

### Testing Results

✅ **With production flow disabled:**
- No ghost messages
- All messages have `_debug_execution_id`
- Proper timing (3-second intervals)
- Correct mode handling (INTERRUPT1, DISCARDED, NORMAL, etc.)

❌ **With production flow enabled:**
- Ghost INITIATED/SUCCESS messages appear
- Messages lack `_debug_execution_id`
- Wrong timing (20-second delays)
- Incorrect mode handling

### Next Steps

1. Update production NodeRED flow with improved code
2. Implement station filtering in production
3. Consider separate MQTT brokers for dev/prod environments
4. Add monitoring/alerting for duplicate message processing

---

**TGIF! 🎉**

*Problem solved through systematic debugging and collaboration!*
