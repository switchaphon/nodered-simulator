# Test Cases - Command WATER_PUMP

**Version:** v4.2.0
**Last Updated:** 2025-10-27
**Component:** `functions/command-water-pump.js`

---

## Test Environment Setup

### Prerequisites
1. Node-RED running with simulator flow loaded
2. MQTT broker accessible at `dev.rpro.digitalsmart.city:1883`
3. Station configured: `station888` with device `001-WATERPUMP`
4. MQTT monitoring tool (MQTT Explorer or mosquitto_sub)

### Initial Configuration

```javascript
// Set via Node-RED debug console or inject node
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Command Template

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

## Test Case 1: NORMAL Mode - SUCCESS (Switch ON)

### Description
Test successful pump activation with no errors in NORMAL mode.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Input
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

### Expected Results

#### Timeline (Example with phase1Count=2, phase2Count=2)

| Time | Event | Topic | Payload |
|------|-------|-------|---------|
| t=0ms | Command received | - | Debug log shows execution ID |
| t=0ms | KEEPALIVE #1 | `data_ack/station888/water_pump` | `{status_command: "KEEPALIVE", ...}` |
| t=3000ms | KEEPALIVE #2 | `data_ack/station888/water_pump` | `{status_command: "KEEPALIVE", ...}` |
| t=9000ms | INITIATED | `data_ack/station888/water_pump` | `{status_command: "INITIATED", ...}` |
| t=9000ms | KEEPALIVE #3 | `data_ack/station888/water_pump` | `{status_command: "KEEPALIVE", ...}` |
| t=12000ms | KEEPALIVE #4 | `data_ack/station888/water_pump` | `{status_command: "KEEPALIVE", ...}` |
| t=18000ms | **flow.set() executes** | - | `STATUS_PUMP_ON = 1` |
| t=19000ms | **data_stream published** | `data_stream/station888/water_pump` | Contains updated pump status |
| t=20000ms | SUCCESS | `data_ack/station888/water_pump` | `{status_command: "SUCCESS", ...}` |

#### Expected Debug Logs (with DEBUG=true)
```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.2-STREAM-BEFORE-ACK-2025-10-27
Execution ID: test-001_1730012345678
Payload: {...}
[test-001_1730012345678] Locked MODE: NORMAL
[test-001_1730012345678] Device has no error: prev_STATION888-001-WATERPUMP_ERROR = 0
[test-001_1730012345678] Random KEEPALIVE counts: Phase1=2, Phase2=2
[test-001_1730012345678] [t+0ms] Sent ACK: KEEPALIVE
[test-001_1730012345678] Phase 1 ends at t+6000ms
[test-001_1730012345678] Path: Complex (NORMAL) → Phase 2
[test-001_1730012345678] Phase 2 ends at t+15000ms
[test-001_1730012345678] Looking for device with commu_id: 001-WATERPUMP in station station888
[test-001_1730012345678] Successfully prepared data_stream trigger for device 001-WATERPUMP
[test-001_1730012345678] Scheduled final status at t+18000ms
[test-001_1730012345678] === Command Processing Complete ===

[test-001_1730012345678] [t+3000ms] Sent ACK: KEEPALIVE
[test-001_1730012345678] [t+9000ms] Sent ACK: INITIATED
[test-001_1730012345678] [t+9000ms] Sent ACK: KEEPALIVE
[test-001_1730012345678] [t+12000ms] Sent ACK: KEEPALIVE
[test-001_1730012345678] Updated prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON = 1
[test-001_1730012345678] [t+19000ms] Triggered data_stream (simulate_mode: true)
[test-001_1730012345678] Final status: SUCCESS (data_stream scheduled with updated status)
[test-001_1730012345678] [t+0ms] Sent ACK: SUCCESS
```

#### Expected data_ack Messages
```json
{
  "id": "test-001",
  "status_command": "SUCCESS",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "timestamp": 1730012365678,
  "switch_on": 1,
  "_debug_execution_id": "test-001_1730012345678"
}
```

#### Expected data_stream Message
```json
{
  "station_id": "station888",
  "measurement": "WATER_PUMP",
  "type": "water_pump",
  "devices": {
    "001-WATERPUMP": {
      "id": 8,
      "template": "water_pump_v1",
      "override_sensors": {...},
      "offline": false,
      "offline_sensors": []
    }
  },
  "simulate_mode": true
}
```

#### Expected Flow Context After Test
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON") === 1  // Updated!
```

### Pass Criteria
- ✅ All KEEPALIVE messages sent at 3-second intervals
- ✅ INITIATED sent after Phase 1
- ✅ Debug log shows "Looking for device with commu_id: 001-WATERPUMP"
- ✅ Debug log shows "Successfully prepared data_stream trigger"
- ✅ data_stream published at t+19000ms (before SUCCESS)
- ✅ SUCCESS ACK sent at t+20000ms (after data_stream)
- ✅ Flow context `STATUS_PUMP_ON` updated to 1
- ✅ All messages contain `_debug_execution_id`
- ✅ No error messages in logs

---

## Test Case 2: NORMAL Mode - ERROR (Device Has Error)

### Description
Test pump command when device has an error flag set.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 1);  // Error flag SET
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Input
```json
{
  "id": "test-002",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012346000
}
```

### Expected Results

#### Timeline
Same as Test Case 1, but:
- t=18000ms: **NO flow.set()** (pump status NOT updated)
- t=19000ms: data_stream published (with OLD pump status)
- t=20000ms: **ERROR** ACK sent

#### Expected Debug Logs
```
[test-002_1730012346000] Device has error: prev_STATION888-001-WATERPUMP_ERROR = 1
...
[test-002_1730012346000] [t+19000ms] Triggered data_stream (simulate_mode: true)
[test-002_1730012346000] Final status: ERROR (pump status NOT updated, data_stream scheduled)
[test-002_1730012346000] [t+0ms] Sent ACK: ERROR
```

#### Expected Final ACK
```json
{
  "id": "test-002",
  "status_command": "ERROR",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "timestamp": 1730012366000,
  "switch_on": 1,
  "_debug_execution_id": "test-002_1730012346000"
}
```

#### Expected Flow Context After Test
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON") === 0  // NOT updated!
```

### Pass Criteria
- ✅ All timing same as SUCCESS case
- ✅ data_stream published before ERROR ACK
- ✅ ERROR ACK sent instead of SUCCESS
- ✅ Flow context `STATUS_PUMP_ON` NOT updated (remains 0)
- ✅ Debug log shows "pump status NOT updated"

---

## Test Case 3: INTERRUPT1 Mode (Early Abort)

### Description
Test early abort before INITIATED phase.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT1");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Input
```json
{
  "id": "test-003",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012347000
}
```

### Expected Results

#### Timeline (Example with phase1Count=2)
| Time | Event | Topic | Payload |
|------|-------|-------|---------|
| t=0ms | KEEPALIVE #1 | `data_ack/station888/water_pump` | `{status_command: "KEEPALIVE", ...}` |
| t=3000ms | KEEPALIVE #2 | `data_ack/station888/water_pump` | `{status_command: "KEEPALIVE", ...}` |
| t=9000ms | **INTERRUPT** | `data_ack/station888/water_pump` | `{status_command: "INTERRUPT", ...}` |

**Note:** NO INITIATED, NO Phase 2, NO data_stream

#### Expected Debug Logs
```
[test-003_1730012347000] Locked MODE: INTERRUPT1
[test-003_1730012347000] Phase 1 ends at t+6000ms
[test-003_1730012347000] Path: INTERRUPT1 → Final at t+9000ms
[test-003_1730012347000] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***
```

#### Expected Flow Context After Test
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON") === 0  // NOT updated!
```

### Pass Criteria
- ✅ Only Phase 1 KEEPALIVEs sent
- ✅ INTERRUPT sent at phase1End + 3000ms
- ✅ NO INITIATED message
- ✅ NO data_stream published
- ✅ NO Phase 2 messages
- ✅ Debug log shows "RETURNING EARLY"

---

## Test Case 4: INTERRUPT2 Mode (Late Abort)

### Description
Test late abort after INITIATED phase.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "INTERRUPT2");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Input
```json
{
  "id": "test-004",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012348000
}
```

### Expected Results

#### Timeline (Example with phase1Count=2, phase2Count=2)
| Time | Event | Topic |
|------|-------|-------|
| t=0ms | KEEPALIVE #1 | `data_ack/station888/water_pump` |
| t=3000ms | KEEPALIVE #2 | `data_ack/station888/water_pump` |
| t=9000ms | INITIATED | `data_ack/station888/water_pump` |
| t=9000ms | KEEPALIVE #3 | `data_ack/station888/water_pump` |
| t=12000ms | KEEPALIVE #4 | `data_ack/station888/water_pump` |
| t=19000ms | **data_stream published** | `data_stream/station888/water_pump` |
| t=20000ms | **INTERRUPT** | `data_ack/station888/water_pump` |

#### Expected Debug Logs
```
[test-004_1730012348000] Path: Complex (INTERRUPT2) → Phase 2
...
[test-004_1730012348000] [t+19000ms] Triggered data_stream (simulate_mode: true)
[test-004_1730012348000] Final status: INTERRUPT (data_stream scheduled)
```

#### Expected Flow Context After Test
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON") === 0  // NOT updated!
```

### Pass Criteria
- ✅ Both Phase 1 and Phase 2 KEEPALIVEs sent
- ✅ INITIATED sent
- ✅ data_stream published at t+19000ms
- ✅ INTERRUPT sent at t+20000ms (after data_stream)
- ✅ Flow context `STATUS_PUMP_ON` NOT updated

---

## Test Case 5: TIMEOUT Mode

### Description
Test timeout scenario.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "TIMEOUT");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Input
```json
{
  "id": "test-005",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012349000
}
```

### Expected Results

Same as INTERRUPT2 but final status is TIMEOUT instead of INTERRUPT.

#### Final ACK
```json
{
  "id": "test-005",
  "status_command": "TIMEOUT",
  ...
}
```

### Pass Criteria
- ✅ Both phases completed
- ✅ INITIATED sent
- ✅ data_stream published before TIMEOUT
- ✅ TIMEOUT ACK sent at t+20000ms

---

## Test Case 6: DISCARDED Mode

### Description
Test immediate discard scenario.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "DISCARDED");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 0);
```

### Test Input
```json
{
  "id": "test-006",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012350000
}
```

### Expected Results

Same as INTERRUPT1 but final status is DISCARDED.

#### Timeline
| Time | Event | Topic |
|------|-------|-------|
| t=0ms | KEEPALIVE #1 | `data_ack/station888/water_pump` |
| t=3000ms | KEEPALIVE #2 | `data_ack/station888/water_pump` |
| t=9000ms | **DISCARDED** | `data_ack/station888/water_pump` |

### Pass Criteria
- ✅ Only Phase 1 KEEPALIVEs sent
- ✅ DISCARDED sent after Phase 1
- ✅ NO INITIATED, NO Phase 2, NO data_stream

---

## Test Case 7: WRONG_COMMAND (Invalid Status)

### Description
Test rejection of invalid command status.

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
```

### Test Input
```json
{
  "id": "test-007",
  "status": "INVALID",  // Wrong status!
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012351000
}
```

### Expected Results

#### Timeline
| Time | Event | Topic |
|------|-------|-------|
| t=0ms | **WRONG_COMMAND** immediately | `data_ack/station888/water_pump` |

#### Expected Debug Log
```
[test-007_1730012351000] Invalid status: INVALID (expected: CREATED)
```

### Pass Criteria
- ✅ WRONG_COMMAND sent immediately (no delay)
- ✅ NO other messages sent
- ✅ Debug log shows invalid status

---

## Test Case 8: Switch OFF Command (SUCCESS)

### Description
Test successful pump deactivation (switch_on: 0).

### Test Setup
```javascript
flow.set("prev_STATION888-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION888-001-WATERPUMP_ERROR", 0);
flow.set("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON", 1);  // Currently ON
```

### Test Input
```json
{
  "id": "test-008",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 0,  // Turn OFF
  "timestamp": 1730012352000
}
```

### Expected Results

Same as Test Case 1, but:
- Flow context updated to 0 instead of 1
- Final ACK has `switch_on: 0`

#### Expected Flow Context After Test
```javascript
flow.get("prev_STATION888-001-WATERPUMP_STATUS_PUMP_ON") === 0  // Updated to OFF!
```

### Pass Criteria
- ✅ SUCCESS ACK sent
- ✅ Flow context `STATUS_PUMP_ON` updated to 0
- ✅ data_stream published with updated status

---

## Test Case 9: Device Not Found (MACHINE_NOT_FOUND)

### Description
Test proper error handling when device commu_id doesn't exist in configuration. Should return MACHINE_NOT_FOUND immediately.

### Test Setup
No special flow context needed - testing non-existent device.

### Test Input - Scenario A: Non-existent Device in Valid Station
```json
{
  "id": "test-009",
  "status": "CREATED",
  "serial": "STATION888-999-NONEXISTENT",  // Non-existent device!
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012353000
}
```

### Test Input - Scenario B: Valid Device in Non-existent Station
```json
{
  "id": "test-009b",
  "status": "CREATED",
  "serial": "NONEXISTENT-001-WATERPUMP",  // Non-existent station!
  "stationCode": "nonexistent",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1730012354000
}
```

### Expected Results

#### Timeline (Both Scenarios)
| Time | Event | Topic | Status |
|------|-------|-------|--------|
| t=0ms | Command received | - | - |
| t=0ms | **MACHINE_NOT_FOUND** immediately | data_ack/station888/water_pump | MACHINE_NOT_FOUND |

**Note:** NO other messages sent! No KEEPALIVE, no INITIATED, no data_stream.

#### Expected Debug/Error Logs

**Scenario A (Device not found):**
```
========================================
=== Command WATER_PUMP Received ===
CODE VERSION: v4.3-MACHINE-NOT-FOUND-2025-10-27
Execution ID: test-009_1730012353000
[test-009_1730012353000] ✅ Station STATION888 is allowed - processing command
[test-009_1730012353000] Locked MODE: NORMAL
[test-009_1730012353000] ❌ Device/Machine 999-NONEXISTENT not found in station station888
[test-009_1730012353000] [t+0ms] Sent ACK: MACHINE_NOT_FOUND
```

**Scenario B (Station not found):**
```
[test-009b_1730012354000] ❌ Station nonexistent not found in configuration
[test-009b_1730012354000] [t+0ms] Sent ACK: MACHINE_NOT_FOUND
```

#### Expected MACHINE_NOT_FOUND ACK Message
```json
{
  "id": "test-009",
  "status_command": "MACHINE_NOT_FOUND",
  "serial": "STATION888-999-NONEXISTENT",
  "stationCode": "station888",
  "measurement": "WATER_PUMP",
  "timestamp": 1730012353000,
  "switch_on": 1,
  "_debug_execution_id": "test-009_1730012353000"
}
```

### Pass Criteria
- ✅ MACHINE_NOT_FOUND sent **immediately** (no delay)
- ✅ Response time < 100ms
- ✅ NO KEEPALIVE messages sent
- ✅ NO INITIATED message sent
- ✅ NO data_stream published
- ✅ NO SUCCESS/ERROR message sent
- ✅ Only ONE message sent: MACHINE_NOT_FOUND
- ✅ Error log shows which device/station was not found
- ✅ Message contains `_debug_execution_id`

### Fail Criteria
- ❌ Any KEEPALIVE or INITIATED messages sent
- ❌ Command continues to process after device not found
- ❌ data_stream is published
- ❌ SUCCESS or ERROR sent instead of MACHINE_NOT_FOUND
- ❌ Silent failure (no ACK sent)

---

## Automated Test Script

### Using mosquitto_pub and mosquitto_sub

```bash
#!/bin/bash

# Subscribe to all acknowledgment messages
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_ack/station888/water_pump" \
  -t "data_stream/station888/water_pump" \
  -v &

# Wait a moment
sleep 2

# Send test command
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station888/water_pump" \
  -m '{
    "id": "test-001",
    "status": "CREATED",
    "serial": "STATION888-001-WATERPUMP",
    "stationCode": "station888",
    "measurement": "WATER_PUMP",
    "switch_on": 1,
    "timestamp": 1730012345678
  }'

# Wait for all messages (max 30 seconds)
sleep 30

# Kill subscriber
pkill mosquitto_sub
```

---

## Performance Test

### Load Test Parameters
- **Concurrent commands:** 10
- **Commands per second:** 5
- **Duration:** 60 seconds
- **Total commands:** 300

### Expected Performance
- ✅ All commands processed without drops
- ✅ No setTimeout conflicts
- ✅ All execution IDs unique
- ✅ Message order preserved per execution
- ✅ Memory stable (no leaks)

---

## Regression Test Checklist

After any code changes, verify:

- [ ] Test Case 1 (NORMAL SUCCESS) passes
- [ ] Test Case 2 (NORMAL ERROR) passes
- [ ] Test Case 3 (INTERRUPT1) passes
- [ ] Test Case 4 (INTERRUPT2) passes
- [ ] Test Case 5 (TIMEOUT) passes
- [ ] Test Case 6 (DISCARDED) passes
- [ ] Test Case 7 (WRONG_COMMAND) passes
- [ ] Test Case 8 (Switch OFF) passes
- [ ] Test Case 9 (Device Not Found) passes
- [ ] All messages contain `_debug_execution_id`
- [ ] Timing intervals accurate (±100ms tolerance)
- [ ] Flow context updated only on SUCCESS
- [ ] data_stream always published before final ACK (for complex paths)
- [ ] No ghost messages from other instances

---

**Document Version:** 1.0
**Test Coverage:** 9 test cases covering all execution paths
**Last Validated:** 2025-10-27
