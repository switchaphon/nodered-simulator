# Node-RED Simulator Guide

**Version:** v4.24
**Last Updated:** February 15, 2026
**Focus:** Node-RED service architecture, business logic, and command processing

This guide documents **only the Node-RED simulator component**. For Web UI documentation, see [USER_MANUAL.md](./USER_MANUAL.md).

---

## Table of Contents

1. [Overview](#1-overview)
2. [Architecture](#2-architecture)
3. [Device Types](#3-device-types)
4. [Configuration Management](#4-configuration-management)
5. [Command Processing](#5-command-processing)
6. [Execution Modes](#6-execution-modes)
7. [MQTT Topics](#7-mqtt-topics)
8. [Flow Context Variables](#8-flow-context-variables)
9. [Business Logic](#9-business-logic)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. Overview

### What Node-RED Simulator Does

The Node-RED simulator is a water management system simulator that:

- **Simulates water infrastructure devices** - Gates, pumps, mobile pumps, sensors
- **Generates physics-based sensor data** - Water levels, flow rates, rainfall with realistic variations
- **Publishes data via MQTT** - To multiple broker clusters for integration testing
- **Handles device commands** - Control devices with realistic acknowledgment patterns
- **Supports multiple testing scenarios** - NORMAL, ERROR, TIMEOUT, INTERRUPT, and DISCARDED modes

### Core Constraints

- **No NPM modules** - Uses only built-in Node.js modules for function nodes
- **Naming convention**:
  - Commands = lowercase (`switch_on`, `trash_screen_on`)
  - Flow Context = Uppercase (`STATUS_PUMP_ON`, `STATUS_SCREEN_ON`)
  - ACK field matches command field exactly

---

## 2. Architecture

### Data Flow (Docker/Production)

```
┌────────────────────────────────────────────┐
│  Web UI Container                           │
│  Laravel + SQLite                           │
└─────────────────┬──────────────────────────┘
                  │
                  ↓ Export to /shared-data/managed_config.json
                  │
                  ↓ Trigger reload via API
┌────────────────────────────────────────────┐
│  Node-RED Container                         │
│  1. Receive reload trigger                  │
│  2. Read managed_config.json                │
│  3. Update flow configuration (runtime)    │
│  4. Run simulation                          │
│  5. Publish to MQTT brokers                 │
└────────────────────────────────────────────┘
```

### Component Interaction

```
┌─────────────────────────────────┐
│   Node-RED Flow                 │
│                                 │
│  ┌──────────────────────────┐  │
│  │  Configuration Nodes     │  │
│  │  - Devices Template      │  │
│  │  - Stations Config       │  │
│  └──────────┬───────────────┘  │
│             ↓                   │
│  ┌──────────────────────────┐  │
│  │  Simulation Engine       │  │
│  │  - Physics Calculations  │  │
│  │  - Sensor Simulation     │  │
│  └──────────┬───────────────┘  │
│             ↓                   │
│  ┌──────────────────────────┐  │
│  │  Command Processing      │  │
│  │  - Mode Selection        │  │
│  │  - State Management      │  │
│  │  - Timing Control        │  │
│  └──────────┬───────────────┘  │
│             ↓                   │
│  ┌──────────────────────────┐  │
│  │  MQTT Publishing         │  │
│  │  - Format Messages       │  │
│  │  - Route to Brokers      │  │
│  └──────────────────────────┘  │
└─────────────────────────────────┘
```

---

## 3. Device Types

### Water Infrastructure

| Device           | Description            | Features                                                     |
| ---------------- | ---------------------- | ------------------------------------------------------------ |
| **Water Gates**  | Hydraulic flow control | Progressive movement simulation, multi-checkpoint validation |
| **Water Pumps**  | Fixed water pumps      | Performance curves, motor control, realistic timing          |
| **Mobile Pumps** | Portable pumps         | Engine parameters, GPS tracking, fuel consumption            |

### Waste Management

| Device             | Description              | Features                                       |
| ------------------ | ------------------------ | ---------------------------------------------- |
| **Trash Screen**   | Screen motor operation   | Electrical parameters, operating time tracking |
| **Trash Conveyor** | Conveyor motor operation | Electrical parameters, operating time tracking |

### Measurement Devices

| Device             | Sensors                                               |
| ------------------ | ----------------------------------------------------- |
| **Water Level**    | Position-based (inside/outside), realistic variations |
| **Rainfall**       | Accumulation and runoff calculations                  |
| **Water Quality**  | pH, O2, salinity, conductivity, temperature           |
| **Water Velocity** | Flow velocity measurement                             |
| **Water Flow**     | Volumetric flow rate                                  |
| **Air Quality**    | PM2.5, PM10, CO2, temperature, humidity               |

### CCTV Simulation

| Device              | Description                                                   |
| ------------------- | ------------------------------------------------------------- |
| **CCTV Snapshot v1** | Generates JPEG snapshots with overlay, uploads via FTP       |

CCTV devices are handled by the separate `cctv-simulator` Python service (not Node-RED). The service reads `managed_config.json` and generates snapshots for each CCTV_v1 device.

---

## 4. Configuration Management

### Configuration File Structure

Configuration is stored in `config/managed_config.json`:

```json
{
  "stations": {
    "station999": {
      "id": 2,
      "station_id": "station999",
      "station_name": "Test Station 999",
      "area": 15000,
      "runoff": 0.35,
      "rain_to_rise_delay": 20,
      "passive_drainage_rate": 0.08,
      "enabled": true,
      "simulate_mode": 1,
      "mqtt_targets": ["dev-cluster", "test-cluster"],
      "devices": [
        {
          "id": 8,
          "commu_id": "001-WATERPUMP",
          "template": "water_pump_v1",
          "offline_sensors": []
        }
      ]
    }
  }
}
```

### Station Parameters

| Parameter               | Type   | Description                                      |
| ----------------------- | ------ | ------------------------------------------------ |
| `area`                  | number | Catchment area in m² (for rainfall calculations) |
| `runoff`                | number | Runoff coefficient (0.0-1.0)                     |
| `rain_to_rise_delay`    | number | Delay in seconds before water level rises        |
| `passive_drainage_rate` | number | Natural drainage rate in cm/second               |
| `simulate_mode`         | number | 1 = realistic simulation, 0 = testing mode       |
| `enabled`               | bool   | true = active, false = skipped during simulation |
| `mqtt_targets`          | array  | List of MQTT cluster names to publish to         |

### Reload Configuration

**Automatic (via Web UI):**

1. Web UI saves config to `managed_config.json`
2. Web UI calls Node-RED API
3. Node-RED re-reads configuration

**Manual:**

```bash
curl -X POST http://localhost:1880/inject/84ad8867bab8e680
```

---

## 5. Command Processing

### Command Handler Pattern

All command handlers follow this structure:

```javascript
// 1. Create execution ID
const executionId = `${msg.payload.id}_${Date.now()}`;

// 2. Check for duplicates (v4.5+)
if (isCommandProcessed(flow, node, msg.payload.id, msg.payload.serial)) {
  return null; // Silent ignore
}

// 3. FIFO device busy check (v4.6+)
// Only ONE in-progress command per device at a time
if (hasInProgressCommand(serial)) {
  sendError("Device is busy with command {cmdId}");
  return null;
}

// 4. Register command
addCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, executionId);

// 5. Load mode and error state
const mode = flow.get(`${ctxPrefix}_MODE`) || "NORMAL";
const error = flow.get(`${ctxPrefix}_ERROR`) || 0;

// 6. Multi-checkpoint validation
// - Checkpoint 1: Pre-INITIATED
// - Checkpoint 2: Post-INITIATED
// - Checkpoint 3: During loop (WATER_GATE only)

// 7. Send acknowledgments with timing
// Phase 1 → INITIATED → Phase 2 → data_stream → Final status

// 8. Mark completion immediately (not after delay)
completeRegistry(flow, node, msg.payload.id, msg.payload.serial, status);
```

### Duplicate Prevention (v4.5)

Commands are tracked in a registry with 7-day TTL:

```javascript
{
  "STATION999-001-WATERPUMP": {
    "cmd123": {
      "executionId": "cmd123_1699012345678",
      "startTime": 1699012345678,
      "completedTime": 1699012365678,
      "finalStatus": "SUCCESS"
    }
  }
}
```

### FIFO Queue Processing (v4.6)

- Only ONE in-progress command per device serial at a time
- First command wins, subsequent commands rejected with ERROR
- Exception: WATER_GATE allows ABORT commands even when busy

---

## 6. Execution Modes

### Water Pump Modes

| Mode           | When Terminates  | data_stream      | State Change    |
| -------------- | ---------------- | ---------------- | --------------- |
| **NORMAL**     | After Phase 2    | ✅ New state     | ✅ Pump updated |
| **ERROR1**     | Before INITIATED | ❌               | ❌              |
| **ERROR2**     | After INITIATED  | ✅ Current state | ❌              |
| **TIMEOUT1**   | Before INITIATED | ❌               | ❌              |
| **TIMEOUT2**   | After INITIATED  | ✅ Current state | ❌              |
| **INTERRUPT1** | Before INITIATED | ❌               | ❌              |
| **INTERRUPT2** | After INITIATED  | ✅ Current state | ❌              |
| **DISCARDED**  | Before INITIATED | ❌               | ❌              |

### Water Gate Modes

Water Gate has 3 checkpoints (before INITIATED, after INITIATED, during ACKNOWLEDGE loop):

| Mode               | Checkpoint | Description                            |
| ------------------ | ---------- | -------------------------------------- |
| **NORMAL**         | -          | Successful gate movement               |
| **ERROR1**         | 1          | Error before INITIATED                 |
| **ERROR2**         | 2          | Error after INITIATED, before movement |
| **ERROR3**         | 3          | Error during ACKNOWLEDGE loop          |
| **TIMEOUT1**       | 1          | Timeout before INITIATED               |
| **TIMEOUT2**       | 2          | Timeout after INITIATED                |
| **TIMEOUT3**       | 3          | Timeout during movement                |
| **INTERRUPT1/2/3** | 1/2/3      | Abort at corresponding checkpoint      |
| **ABORTED**        | 3          | Triggered by abort command             |
| **DISCARDED**      | 1          | Immediate rejection                    |

### Setting Test Modes

```javascript
// In Node-RED console or inject node
flow.set("prev_STATION999-001-WATERPUMP_MODE", "ERROR1");
flow.set("prev_STATION999-001-WATERPUMP_ERROR", 0);
```

---

## 7. MQTT Topics

### Data Stream Topics (Sensor Data)

```
data_stream/{station_id}/measurement_device/water_level
data_stream/{station_id}/measurement_device/rainfall
data_stream/{station_id}/measurement_device/water_quality
data_stream/{station_id}/water_gate
data_stream/{station_id}/water_pump
data_stream/{station_id}/mobile_pump
data_stream/{station_id}/trash_screen
data_stream/{station_id}/trash_conveyor
```

### Command Topics (Incoming Commands)

```
data_command/{station_id}/water_pump
data_command/{station_id}/water_gate
data_command/{station_id}/trash_screen
data_command/{station_id}/trash_conveyor
```

### Acknowledgment Topics (Command Responses)

```
data_ack/{station_id}/water_pump
data_ack/{station_id}/water_gate
data_ack/{station_id}/trash_screen
data_ack/{station_id}/trash_conveyor
```

### Message Examples

**Command Input:**

```json
{
  "id": "cmd-12345",
  "status": "CREATED",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "switch_on": 1
}
```

**Acknowledgment Output:**

```json
{
  "id": "cmd-12345",
  "status_command": "SUCCESS",
  "serial": "STATION888-001-WATERPUMP",
  "stationCode": "STATION888",
  "measurement": "WATER_PUMP",
  "timestamp": 1730000000000,
  "switch_on": 1,
  "_debug_execution_id": "cmd-12345_1730000000000"
}
```

---

## 8. Flow Context Variables

### Water Pump

| Variable                       | Type   | Description                                                                   |
| ------------------------------ | ------ | ----------------------------------------------------------------------------- |
| `prev_{SERIAL}_MODE`           | String | NORMAL, ERROR1, ERROR2, TIMEOUT1, TIMEOUT2, INTERRUPT1, INTERRUPT2, DISCARDED |
| `prev_{SERIAL}_ERROR`          | Number | 0 = no error, 1 = error present                                               |
| `prev_{SERIAL}_STATUS_PUMP_ON` | Number | 0 = OFF, 1 = ON                                                               |

### Water Gate

| Variable                                 | Type   | Description                                                          |
| ---------------------------------------- | ------ | -------------------------------------------------------------------- |
| `prev_{SERIAL}_MODE`                     | String | NORMAL, ERROR1/2/3, TIMEOUT1/2/3, INTERRUPT1/2/3, ABORTED, DISCARDED |
| `prev_{SERIAL}_ERROR`                    | Number | 0 = no error, 1 = error present                                      |
| `prev_{SERIAL}_SENSOR_DOOR_LEVEL`        | Number | Current gate position in cm                                          |
| `prev_{SERIAL}_SENSOR_TARGET_DOOR_LEVEL` | Number | Target gate position in cm                                           |
| `prev_{SERIAL}_STATUS_GATE_ON`           | Number | 0 = stopped, 1 = opening, 2 = closing                                |
| `prev_{SERIAL}_STATUS_FULLY_OPEN`        | Number | 1 if fully open                                                      |
| `prev_{SERIAL}_STATUS_FULLY_CLOSE`       | Number | 1 if fully closed                                                    |
| `prev_{SERIAL}_GATE_HEIGHT`              | Number | Max height in cm (default: 100)                                      |

---

## 9. Business Logic

### Water Pump Timing

**Phase 1:** 1-3 KEEPALIVE messages (3s intervals)  
**INITIATED:** After Phase 1 + 3s  
**Phase 2:** 1-3 KEEPALIVE messages (3s intervals)  
**data_stream:** Phase 2 End + 1s  
**Final Status:** Phase 2 End + 3s

```
t=0s    : Command received
t=0s    : KEEPALIVE (Phase 1, #1)
t=3s    : KEEPALIVE (Phase 1, #2)
t=9s    : INITIATED
t=9s    : KEEPALIVE (Phase 2, #1)
t=12s   : KEEPALIVE (Phase 2, #2)
t=16s   : data_stream published
t=18s   : SUCCESS/ERROR
```

### Water Gate ACKNOWLEDGE Loop

Progressive gate movement with 5cm increments:

```
t=0s    : KEEPALIVE #1
t=3s    : KEEPALIVE #2
t=9s    : INITIATED
t=12s   : ACKNOWLEDGE (door_level: 55cm)
t=15s   : ACKNOWLEDGE (door_level: 60cm)
t=18s   : ACKNOWLEDGE (door_level: 65cm)
t=21s   : ACKNOWLEDGE (door_level: 70cm)
t=24s   : ACKNOWLEDGE (door_level: 75cm) ← Target reached
t=27s   : data_stream published
t=30s   : SUCCESS
```

### Abort Feature (v4.9)

**Simplified Status Transitions:**

- No Phase 1/Phase 2 KEEPALIVEs for abort commands
- Three possible outcomes:
  - **SUCCESS** - Abort successfully stopped in-progress command
  - **ERROR** - No in-progress command OR device has `disable_abort: 1`
  - **DISCARDED** - In-progress command already in DISCARDED mode

**Disable Abort Configuration:**

```json
{
  "device_templates": {
    "WATER_GATE_v1": {
      "disable_abort": 0
    }
  },
  "stations": {
    "station": {
      "devices": [
        {
          "disable_abort": 1 // Per-device override
        }
      ]
    }
  }
}
```

### Physics Simulation

**Water Level:**

```javascript
// Rainfall impact
const volumePerSecond = (rainfallRate / 3600) * area * runoff;
const riseRate = (volumePerSecond / area) * 100; // cm/s

// Natural drainage
currentLevel -= drainageRate; // cm/s
```

**Gate Movement:**

```javascript
const INCREMENT = 5; // cm per ACKNOWLEDGE
const nextLevel =
  current < target
    ? Math.min(current + INCREMENT, target)
    : Math.max(current - INCREMENT, target);
```

**Sensor Noise:**

```javascript
function addNoise(value, noisePercent) {
  const noise = (Math.random() - 0.5) * 2 * noisePercent;
  return value * (1 + noise);
}
```

---

## 10. Troubleshooting

### Ghost Messages (No Debug ID)

**Symptom:** ACK messages without `_debug_execution_id`

**Cause:** Multiple Node-RED instances on same MQTT broker

**Solution:**

```bash
ps aux | grep node-red
# Disable other instances or add station filtering
```

### Duplicates Not Blocked

**Symptom:** Same command processed multiple times

**Checklist:**

1. Verify registry helper node exists before "Switch by Measurement"
2. Check Node-RED logs for startup errors
3. Restart Node-RED

### Abort Not Working

**Symptom:** Abort command doesn't stop in-progress command

**Checklist:**

1. Check registry for in-progress commands
2. Verify MODE check happens before setTimeout in ACKNOWLEDGE loop
3. Ensure ABORT excludes itself from search
4. Check `disable_abort` configuration

### Empty Flows in Node-RED

**Symptom:** Node-RED starts but no flows loaded

**Checklist:**

1. Check `/shared-data` is mounted in pod
2. Verify initContainer ran: `kubectl logs <pod> -c fix-permissions`
3. Check `managed_config.json` exists and is readable

### Changes Don't Appear

**After editing function files:**

```bash
npm run sync      # Sync functions to flows.json
# Re-import flows.json to Node-RED
# Deploy flow
```

---

## Quick Commands Reference

| Task                   | Command                                                                              |
| ---------------------- | ------------------------------------------------------------------------------------ |
| Start Node-RED (local) | `node-red --userDir .`                                                               |
| Sync functions         | `npm run sync`                                                                       |
| Watch mode             | `npm run watch`                                                                      |
| Test command           | `mosquitto_pub -h broker -p 1883 -t "data_command/station999/water_pump" -m '{...}'` |
| Monitor MQTT           | `mosquitto_sub -h broker -p 1883 -t "#" -v`                                          |
| Run abort tests        | `cd scripts && ./test-abort-feature.sh`                                              |

---

## Related Documentation

- [COMMAND-WATER-PUMP-LOGIC.md](./specs/COMMAND-WATER-PUMP-LOGIC.md) - Detailed water pump behavior
- [COMMAND-WATER-GATE-LOGIC.md](./specs/COMMAND-WATER-GATE-LOGIC.md) - Detailed water gate behavior
- [COMMAND-TRASH-SCREEN-LOGIC.md](./specs/COMMAND-TRASH-SCREEN-LOGIC.md) - Trash screen behavior
- [COMMAND-TRASH-CONVEYOR-LOGIC.md](./specs/COMMAND-TRASH-CONVEYOR-LOGIC.md) - Trash conveyor behavior
- [CHANGELOG.md](../CHANGELOG.md) - Version history
