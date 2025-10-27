# Quick Test Guide - WATER_PUMP Command

**Quick reference for testing the WATER_PUMP command handler.**

---

## Setup (One-Time)

### 1. Start Node-RED
```bash
cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
node-red --userDir .
```

### 2. Open MQTT Monitor (Terminal 1)
```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_ack/station888/water_pump" \
  -t "data_stream/station888/water_pump" \
  -v
```

### 3. Set Test Mode (Node-RED Debug Console)
Open Node-RED at http://127.0.0.1:1880 and run:
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

---

## Quick Test Commands

### Test 1: Normal Success (Pump ON)
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-001","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → SUCCESS (15-20 seconds total)

---

### Test 2: Normal Error (Device Has Error)
```javascript
// First, set error flag in Node-RED console
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1);
```
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-002","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012346000}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → ERROR

**Reset after test:**
```javascript
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```

---

### Test 3: Interrupt Early (INTERRUPT1)
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1");
```
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-003","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012347000}'
```

**Expected:** KEEPALIVE → INTERRUPT (stops after Phase 1, ~9 seconds)

**Reset after test:**
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
```

---

### Test 4: Interrupt Late (INTERRUPT2)
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT2");
```
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-004","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012348000}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → INTERRUPT

**Reset after test:**
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
```

---

### Test 5: Timeout
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT");
```
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-005","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012349000}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → TIMEOUT

**Reset after test:**
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
```

---

### Test 6: Discarded
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "DISCARDED");
```
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-006","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012350000}'
```

**Expected:** KEEPALIVE → DISCARDED (stops after Phase 1, ~9 seconds)

**Reset after test:**
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
```

---

### Test 7: Wrong Command
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-007","status":"INVALID","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012351000}'
```

**Expected:** WRONG_COMMAND (immediately, no delay)

---

### Test 8: Pump OFF
```javascript
// Set pump to ON first
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 1);
```
```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{"id":"test-008","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":0,"timestamp":1730012352000}'
```

**Expected:** KEEPALIVE → INITIATED → KEEPALIVE → data_stream → SUCCESS
**Verify:** `flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON")` should be 0

---

## What to Look For

### ✅ Success Indicators
1. **All messages have `_debug_execution_id`** field
2. **Timing is correct:** 3-second intervals for KEEPALIVEs
3. **data_stream appears BEFORE final ACK** (for complex paths)
4. **Debug logs show:**
   - "Looking for device with commu_id: 001-WATERPUMP"
   - "Successfully prepared data_stream trigger"
   - "Triggered data_stream"
5. **Flow context updated** on SUCCESS cases only

### ❌ Failure Indicators
1. Messages missing `_debug_execution_id` (ghost messages!)
2. Error: "Device WATERPUMP not found" (commuId parsing bug)
3. Error: "Device ... not found in station" (wrong device/station)
4. data_stream missing or appearing AFTER final ACK
5. Wrong timing (not 3-second intervals)
6. Multiple instances responding (check with `ps aux | grep node-red`)

---

## Node-RED Debug Console Commands

### View Current State
```javascript
// Check mode
flow.get("prev_STATION888-001-WATERPUMP_MODE");

// Check error flag
flow.get("prev_STATION888-001-WATERPUMP_ERROR");

// Check pump status
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON");
```

### Reset to Defaults
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### View Station Configuration
```javascript
// Check if station exists
const stations = flow.get("_stations");
stations["station888"];

// Check devices
stations["station888"].devices;
```

---

## Troubleshooting

### Problem: No messages received
**Solution:**
1. Check Node-RED is running: `lsof -i :1880`
2. Check MQTT broker connection in Node-RED
3. Verify topic names match exactly
4. Check Node-RED debug panel for errors

### Problem: "Device ... not found"
**Solution:**
1. Check device exists in station config:
   ```javascript
   const stations = flow.get("_stations");
   stations["station888"].devices;
   ```
2. Verify `commu_id` format is correct (e.g., "001-WATERPUMP")
3. Check serial format: "STATION888-001-WATERPUMP"

### Problem: Multiple responses
**Solution:**
1. Check for multiple Node-RED instances:
   ```bash
   ps aux | grep node-red
   ```
2. Kill extra instances:
   ```bash
   killall -9 node
   ```
3. Restart your Node-RED instance

### Problem: Ghost messages (no _debug_execution_id)
**Solution:**
- Another Node-RED instance is responding
- Check production flows are disabled
- Verify only one instance is running

### Problem: data_stream appears AFTER final ACK
**Solution:**
- This is a bug! Should not happen in v4.2.0
- Check code version: Look for `v4.2-STREAM-BEFORE-ACK-2025-10-27`
- Verify you're running the latest code

---

## Batch Test Script

Save as `test_water_pump.sh`:

```bash
#!/bin/bash

BROKER="dev.rpro.digitalsmart.city"
PORT="1883"
TOPIC_CMD="data_command/station888/water_pump"

echo "Starting WATER_PUMP batch tests..."
echo "Monitor MQTT messages in another terminal with:"
echo "mosquitto_sub -h $BROKER -p $PORT -t 'data_ack/station888/water_pump' -t 'data_stream/station888/water_pump' -v"
echo ""
read -p "Press Enter to continue..."

# Test 1: Normal Success
echo "Test 1: Normal Success (Pump ON)"
mosquitto_pub -h $BROKER -p $PORT -t $TOPIC_CMD \
  -m '{"id":"test-001","status":"CREATED","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012345678}'
echo "Waiting 25 seconds..."
sleep 25

# Test 7: Wrong Command
echo "Test 7: Wrong Command"
mosquitto_pub -h $BROKER -p $PORT -t $TOPIC_CMD \
  -m '{"id":"test-007","status":"INVALID","serial":"STATION888-001-WATERPUMP","stationCode":"station888","measurement":"WATER_PUMP","switch_on":1,"timestamp":1730012351000}'
echo "Waiting 5 seconds..."
sleep 5

echo "Batch tests complete!"
```

Make executable:
```bash
chmod +x test_water_pump.sh
./test_water_pump.sh
```

---

## Quick Reference - Timing Table

| Mode | Phase 1 | INITIATED | Phase 2 | data_stream | Final ACK | Total Time |
|------|---------|-----------|---------|-------------|-----------|------------|
| NORMAL | 0-9s | 9s | 9-18s | 19s | 20s | ~20s |
| ERROR | 0-9s | 9s | 9-18s | 19s | 20s | ~20s |
| INTERRUPT1 | 0-9s | - | - | - | 9s | ~9s |
| INTERRUPT2 | 0-9s | 9s | 9-18s | 19s | 20s | ~20s |
| TIMEOUT | 0-9s | 9s | 9-18s | 19s | 20s | ~20s |
| DISCARDED | 0-9s | - | - | - | 9s | ~9s |
| WRONG_COMMAND | - | - | - | - | 0s | 0s |

**Note:** Times are approximate. Actual phase lengths vary randomly (1-3 KEEPALIVEs per phase).

---

**For detailed test cases, see:** [TEST_CASES_WATER_PUMP.md](TEST_CASES_WATER_PUMP.md)

**Last Updated:** 2025-10-27
