# Node-RED Simulator

**Version:** 4.16
**Last Updated:** February 6, 2026 (Evening Update)
**Maintainer:** Development Team
**Timezone:** GMT+7 (Asia/Bangkok)

A sophisticated water management system simulator that models real-world water infrastructure including gates, pumps, water levels, and rainfall. This simulator generates realistic, physics-based sensor data for testing and development without requiring physical hardware.

---

## Table of Contents

- [Overview](#overview)
- [What's New in v4.15](#whats-new-in-v415)
- [Quick Start](#quick-start)
- [Project Structure](#project-structure)
- [Core Features](#core-features)
- [Architecture](#architecture)
- [Configuration Management](#configuration-management)
- [Command Flow Behavior](#command-flow-behavior)
- [MQTT Topics](#mqtt-topics)
- [Development Workflow](#development-workflow)
- [Documentation](#documentation)
- [Troubleshooting](#troubleshooting)
- [Git Workflow](#git-workflow)

---

## Overview

### What This Project Does

- **Simulates water management devices** - Gates, pumps, mobile pumps, and sensors
- **Generates physics-based sensor data** - Water levels, flow rates, rainfall with realistic variations
- **Publishes data via MQTT** - To multiple broker clusters for integration testing
- **Handles device commands** - Control devices with realistic acknowledgment patterns
- **Supports multiple testing scenarios** - NORMAL, ERROR1/ERROR2, TIMEOUT1/TIMEOUT2, INTERRUPT1/INTERRUPT2, and DISCARDED modes
- **Docker Support** - Full containerization for Node-RED and Web UI with shared volume configuration

### Use Cases

- Testing water management control systems without physical hardware
- Developing IoT platforms and MQTT-based applications
- Training and demonstrations
- Algorithm validation and stress testing
- Integration testing for production systems

---

## What's New in v4.16

### Latest Version: v4.16 (2026-02-06 Evening Update)

**Device Management UX + CommuID Format Update**

- CommuID format changed from `NNN-MEASUREMENT` to `STATIONID-NNN-MEASUREMENT` (e.g., `TESTSTATION001-001-WATERLEVEL`)
- Device Detail screen: moved device_id to subtitle, 2-column layout optimized (2fr/3fr)
- Device Edit screen: complete rewrite with Alpine.js, serial number locked by default with toggle to unlock
- Serial editing: only running number editable via segmented input (`PREFIX-[input]-SUFFIX`)
- Position field for WATERLEVEL devices: "inside" (default) / "outside" checkbox
- Device model `serial` accessor for backward compatibility with old short-format commu_ids
- All 17 CommuIdGenerator tests updated for new format
- Total: 94 PHPUnit tests + 12 Playwright tests = 106 tests GREEN
- Browser-verified: position save/load, serial toggle edit work end-to-end

### Previous Version: v4.15 (2026-02-06)

**Web UI Terminal Aesthetic + TDD Suite**

- Terminal-inspired UI redesign across all 11 views (skillsmp.com-inspired)
- Alpine.js 3.x + @alpinejs/focus for interactive components (replaced 221 lines vanilla JS)
- JetBrains Mono font (self-hosted, 400 + 600 weights, woff2)
- 5 reusable Blade components: terminal-card, traffic-lights, command-button, filter-pill, terminal-alert
- HSL-based semantic design tokens via Tailwind CSS v4
- Dark mode with FOUC prevention (inline script before @vite)
- TDD foundation: 94 PHPUnit tests (182 assertions) covering Station CRUD, Device CRUD, Sensor API, Deploy
- 12 Playwright browser tests covering navigation, theme toggle, station/device flows
- 3 model factories (Station, Device, DeviceTemplate) with 6 states
- CommuIdGenerator service for automatic device communication ID generation
- Card hover dark glow, custom scrollbar styling, focus-visible accessibility rings
- Build output: CSS 40.9KB (7.5KB gzip), JS 97.5KB (35.6KB gzip), fonts 182KB woff2

### Previous Version: v4.14 (2026-02-05)

**Kubernetes Deployment Fixes**

- Fixed "Could not resolve host: nodered" error by adding `NODERED_API_URL` environment variable to web-ui
- Added shared-data volume mount to both Node-RED and Web-UI pods (`/mnt/data/nodered/shared`)
- Added initContainer to Node-RED deployment for setting shared volume permissions
- Updated CI/CD pipeline to create shared directory structure on first deploy
- Changed web-ui data path from `/mnt/data/web-ui/storage` to `/mnt/data/web-ui/data` for consistency

**Production URLs:**
- Node-RED: http://mqtt-simulator.rpro.digitalsmart.city:1880
- Web-UI: https://admin-simulator.rpro.digitalsmart.city

### Previous Version: v4.13 (2026-01-30)

**Local Environment Station Configuration**

- Resolved issue where stations failed to load when running Node-RED locally
- Updated `functions/stations-configuration.js` to search for `config/managed_config.json` in local project directory
- Removed duplicate `flows/settings.js` which caused configuration conflicts

### Previous Version: v4.12 (2026-01-25)

### Version v4.12 (2026-01-25)

**Docker Containerization**

- Complete Docker support with `docker-compose.yml`
- Services: `nodered` (Simulator) and `webui` (Laravel Controller)
- Shared volume `shared-data` for runtime configuration exchange
- Production-ready container builds for both services

**Deployment Infrastructure**

- New API config reload: `POST /deploy/reload` triggers Node-RED to re-read configuration
- Runtime configuration loading: Node-RED reads `managed_config.json` directly from shared volume
- Eliminated static JS file generation for configurations - simpler and more robust

### Previous Version: v4.10 (2025-11-28)

#### Recent Enhancements (v4.6 - v4.10)

**v4.10: Timestamp Accuracy Fixes**

- Fixed timestamp precision in all command acknowledgments
- Improved timing accuracy for multi-device scenarios

**v4.9: Abort Command Enhancement**

- Added `disable_abort` configuration (template-level + per-device override)
- DISCARDED mode detection prevents aborting already-discarded commands
- Enhanced error messages for better debugging

**v4.8: Simplified Abort Status Progression**

- Abort commands follow simplified progression: INITIATED → SUCCESS/ERROR/DISCARDED
- Consistent 3-second intervals matching normal command timing
- No Phase 1/Phase 2 KEEPALIVEs for abort commands

**v4.7: Immediate Timer Cleanup**

- Clear all remaining scheduled timers immediately upon abort detection
- Cleaner logs and reduced resource consumption
- Faster response to abort commands

**v4.6: FIFO Queue Processing for All Devices**

- Prevents race conditions with concurrent commands
- Only ONE in-progress command per device at a time
- Clean error messages for rejected commands (device busy)

#### Updated Command Handlers

All command handlers include latest features:

- **Command WATER_PUMP**: v4.8-TIMESTAMP-FIX-2025-11-28
- **Command WATER_GATE**: v4.10-TIMESTAMP-FIX-2025-11-28
- **Command TRASH_SCREEN**: v1.4-TIMESTAMP-FIX-2025-11-28
- **Command TRASH_CONVEYOR**: v1.4-TIMESTAMP-FIX-2025-11-28

#### Supporting Infrastructure

- **command-registry-helper.js** (v1.1): Global registry functions for duplicate detection + FIFO
- **command-registry-cleanup.js** (v1.0): Periodic cleanup of expired commands
- **Global Utilities**: v1.0-SIMULATION-HELPERS-2025-11-18

### Component Versions

- **Command WATER_PUMP**: v4.8-TIMESTAMP-FIX-2025-11-28
- **Command WATER_GATE**: v4.10-TIMESTAMP-FIX-2025-11-28
- **Command TRASH_SCREEN**: v1.4-TIMESTAMP-FIX-2025-11-28
- **Command TRASH_CONVEYOR**: v1.4-TIMESTAMP-FIX-2025-11-28
- **Command Registry Helper**: v1.1-TTL-PERSISTENT-2025-11-13
- **Command Registry Cleanup**: v1.0-TTL-CLEANUP-2025-11-13
- **Global Utilities**: v1.0-SIMULATION-HELPERS-2025-11-18
- **Simulate TRASH_SCREEN**: data_stream support (2025-11-01)
- **Simulate TRASH_CONVEYOR**: data_stream support (2025-11-01)
- **Web UI**: v4.16-DEVICE-MGMT-UX-2026-02-06 (94 PHPUnit + 12 Playwright tests)

---

## Quick Start

### Docker Quick Start (Recommended)

1. **Clone the repository**

   ```bash
   git clone https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
   cd nodered-simulator
   ```

2. **Run with Docker Compose**

   ```bash
   docker compose up --build
   ```

3. **Access Services**
   - **Node-RED Simulator**: http://localhost:1880
   - **Web UI Controller**: http://localhost:8001

### Rebuilding & Fresh Start

To fully delete images, rebuild, and redeploy (useful for refreshing the environment):

```bash
# Stop containers and remove images created by docker compose
docker compose down --rmi all

# Rebuild and start in detached mode
docker compose up --build -d
```

**To also clear all persistent data** (database, flows, shared config):

```bash
docker compose down --rmi all -v
```

### Kubernetes Deployment (Production)

#### Prerequisites

- Kubernetes cluster with kubectl configured
- LVM volume mounted at `/mnt/data` on the target node
- GitLab CI/CD runner with access to the cluster

#### First-Time Host Setup

```bash
# On the Kubernetes node (e.g., 'intranet')

# 1. Mount LVM volume (if using LVM)
mount /dev/intranet/store /mnt/data

# 2. Create directory structure
mkdir -p /mnt/data/nodered/{data,shared}
mkdir -p /mnt/data/web-ui/data

# 3. Set permissions for shared volume
chmod 777 /mnt/data/nodered/shared

# 4. Add to /etc/fstab for persistence
echo '/dev/intranet/store /mnt/data ext4 defaults 0 2' >> /etc/fstab
```

#### Deploy via GitLab CI/CD

1. Push changes to `main` branch
2. In GitLab CI/CD, manually trigger:
   - `build-nodered` → `build-webui` (build stage)
   - `deploy-nodered` → `deploy-webui` (deploy stage)

#### Volume Structure

```
/mnt/data/
├── nodered/
│   ├── data/          → Node-RED /data (flows.json, settings)
│   └── shared/        → Shared volume (managed_config.json)
└── web-ui/
    └── data/          → Web-UI /app/storage (Laravel storage)
```

#### Access Services

- **Node-RED**: http://mqtt-simulator.rpro.digitalsmart.city:1880
- **Web-UI**: https://admin-simulator.rpro.digitalsmart.city

#### Troubleshooting

**"Could not resolve host: nodered"**
- Ensure `NODERED_API_URL=http://nodered-0-app:1880` is set in web-ui deployment

**"Permission denied" on deploy**
```bash
# On host, fix shared volume permissions
chmod 777 /mnt/data/nodered/shared
chmod 666 /mnt/data/nodered/shared/managed_config.json
```

**Empty flows in Node-RED**
- Check that `/mnt/data/nodered/shared` is mounted in the pod
- Verify initContainer ran successfully: `kubectl logs <pod> -c fix-permissions`

### Local Development (Legacy)

#### Prerequisites

- Node.js (v14 or higher)
- Node-RED (v2.0 or higher)
- MQTT Broker (e.g., `dev.rpro.digitalsmart.city:1883`)
- PHP 8.1+ and Composer (for Web UI)

#### Installation

```bash
# 1. Clone the repository
git clone https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
cd nodered-simulator

# 2. Install Node-RED dependencies (functions use only built-in Node.js modules)
# No npm dependencies required for function nodes

# 3. Set up Web UI (optional)
cd web-ui
composer install
php artisan migrate
php artisan serve --port=8001
```

#### First Run

##### 1. Start Node-RED

```bash
cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
node-red --userDir .
```

Node-RED UI available at: http://127.0.0.1:1880/

##### 2. Start Web UI (Optional)

```bash
cd web-ui
php artisan serve --port=8001
```

Web UI available at: http://127.0.0.1:8001/

#### 3. Send Test Command

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_pump" \
  -m '{"id":"test123","status":"CREATED","serial":"STATION999-001-WATERPUMP","stationCode":"STATION999","measurement":"WATER_PUMP","switch_on":1,"timestamp":1234567890}'
```

#### 4. Monitor MQTT Topics

```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v
```

---

## Project Structure

```
nodered-simulator/
├── README.md                        # This file (main documentation)
├── CHANGELOG.md                     # Detailed version history
├── TESTING.md                       # Comprehensive testing guide
├── COMMAND-WATER-PUMP-LOGIC.md      # Water pump command logic
├── COMMAND-WATER-GATE-LOGIC.md      # Water gate command logic
├── package.json                     # Node.js package configuration
├── .gitignore                       # Git ignore rules
│
├── flows/                           # Node-RED flow files
│   ├── simulator_flow.json          # Main simulator flow
│   ├── flow.json                    # Alternative flow file
│   └── settings.js                  # Node-RED settings
│
├── config/                          # Configuration files
│   ├── managed_config.json          # Station/device configuration
│   └── managed_config.example.json  # Example configuration
│
├── functions/                       # Function node code (27+ files)
│   ├── function-mapping.json        # Node ID mappings
│   ├── global-utilities-function.js # Core helper functions
│   ├── stations-configuration.js    # Station configurations
│   ├── devices-template.js          # Device templates
│   │
│   ├── simulate-*.js                # Simulation functions
│   │   ├── simulate-water-level.js
│   │   ├── simulate-rainfall.js
│   │   ├── simulate-water-pump.js
│   │   ├── simulate-water-gate.js
│   │   ├── simulate-mobile-pump.js
│   │   └── simulate-water-quality.js
│   │
│   ├── command-*.js                 # Command handlers
│   │   ├── command-water-pump.js    # v4.4 - ERROR/TIMEOUT modes
│   │   ├── command-water-gate.js    # v4.2 - Auto-trigger & ERROR suite
│   │   └── ...
│   │
│   └── testing-*.js                 # Testing functions
│       ├── testing-water-level.js
│       ├── testing-rainfall.js
│       └── ...
│
├── scripts/                         # Utility scripts
│   ├── update_flow.py               # Update WATER_PUMP flow
│   ├── update_both_flows.py         # Update both command flows
│   ├── sync-functions.js            # Sync functions to flow
│   ├── watch.js                     # File watcher for auto-sync
│   ├── convert-json-to-configuration.js
│   ├── extract-existing-config.js
│   └── test-conversion.js
│
├── web-ui/                          # Laravel Web UI
│   ├── app/                         # Application code
│   ├── database/                    # SQLite database
│   ├── resources/                   # Views and assets
│   └── ...
│
├── docs/                            # Additional documentation
├── lib/                             # Library files
└── node_modules/                    # NPM dependencies
```

---

## Core Features

### 1. Device Types Supported

#### Water Infrastructure

- **Water Gates** - Hydraulic flow calculations, progressive gate movement simulation, multi-checkpoint validation
- **Water Pumps** - Performance curves, motor control, realistic timing patterns
- **Mobile Pumps** - Engine parameters, GPS tracking, fuel consumption

#### Waste Management

- **Trash Screen** - Screen motor operation, electrical parameter simulation, operating time tracking, error handling
- **Trash Conveyor** - Conveyor motor operation, electrical parameter simulation, operating time tracking, error handling

#### Measurement Devices

- **Water Level Sensors** - Position-based behavior (inside/outside), realistic variations
- **Rainfall Sensors** - Accumulation and runoff calculations
- **Water Quality Sensors** - pH, O2, salinity, conductivity, temperature monitoring
- **Water Velocity Sensors** - Flow velocity measurement
- **Water Flow Sensors** - Volumetric flow rate monitoring
- **Air Quality Sensors** - PM2.5, PM10, CO2, temperature, humidity monitoring

### 2. Simulation Modes

#### Simulate Mode (`simulate_mode: true`)

- Physics-based realistic simulation
- Time-based behavior patterns
- Realistic sensor variations with noise
- Rainfall impact on water levels
- Progressive device state changes

#### Testing Mode (`simulate_mode: false`)

- Static value testing
- Simplified data generation
- Quick validation scenarios
- Deterministic output for testing

### 3. Command Execution Modes

Both WATER_PUMP and WATER_GATE support multiple execution modes:

#### WATER_PUMP Modes

- **NORMAL** - Standard operation (SUCCESS or ERROR based on error flag)
- **ERROR1** - Error before INITIATED phase
- **ERROR2** - Error after INITIATED phase (includes data_stream)
- **TIMEOUT1** - Timeout before INITIATED phase
- **TIMEOUT2** - Timeout after INITIATED phase
- **INTERRUPT1** - Early abort before INITIATED
- **INTERRUPT2** - Late abort after INITIATED
- **DISCARDED** - Immediate rejection

#### WATER_GATE Modes

- **NORMAL** - Standard operation with ACKNOWLEDGE loop
- **ERROR1** - Error before INITIATED
- **ERROR2** - Error after INITIATED, before ACKNOWLEDGE loop
- **ERROR3** - Error during ACKNOWLEDGE loop
- **TIMEOUT1** - Timeout before INITIATED
- **TIMEOUT2** - Timeout after INITIATED, before ACKNOWLEDGE
- **TIMEOUT3** - Timeout during ACKNOWLEDGE loop
- **INTERRUPT1/2/3** - Abort at different checkpoints
- **DISCARDED** - Immediate rejection

See [COMMAND-WATER-PUMP-LOGIC.md](COMMAND-WATER-PUMP-LOGIC.md) and [COMMAND-WATER-GATE-LOGIC.md](COMMAND-WATER-GATE-LOGIC.md) for detailed behavior.

### 4. Configuration Management

- **Web UI** - Laravel-based configuration manager (port 8001)
- **Database** - SQLite storage for configurations
- **Export/Import** - Bidirectional sync between DB and Node-RED
- **Validation** - Schema validation and error checking
- **Hot Reload** - Update flows without restarting Node-RED

---

## Architecture

### Data Flow (Docker/Shared Volume)

```
┌─────────────────────────────────────────────────────────┐
│  Configuration Management (Web UI Container)            │
└─────────────────────────────────────────────────────────┘
  Web UI (Laravel + SQLite)
         ↓
  Export to /shared-data/managed_config.json
         ↓
  Trigger Reload via API (http://nodered:1880/inject/...)
         ↓
┌─────────────────────────────────────────────────────────┐
│  Node-RED Simulator (Node-RED Container)                │
└─────────────────────────────────────────────────────────┘
  Receive Reload Trigger
         ↓
  Read /shared-data/managed_config.json
         ↓
  Update Flow Configuration (Runtime)
         ↓
  Simulation Runs
```

### Legacy Data Flow (Local)

```
┌─────────────────────────────────────────────────────────┐
│  Configuration Management                               │
└─────────────────────────────────────────────────────────┘

  Web UI (Laravel + SQLite)
         ↓
  Export to managed_config.json
         ↓
  Convert to JavaScript files
         ↓
  Update simulator_flow.json
         ↓
  Node-RED deploys configuration
         ↓
  Simulation runs
         ↓
  Publish to MQTT brokers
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
│             │                   │
│             ↓                   │
│  ┌──────────────────────────┐  │
│  │  Simulation Engine       │  │
│  │  - Physics Calculations  │  │
│  │  - Sensor Simulation     │  │
│  └──────────┬───────────────┘  │
│             │                   │
│             ↓                   │
│  ┌──────────────────────────┐  │
│  │  Command Processing      │  │
│  │  - Mode Selection        │  │
│  │  - State Management      │  │
│  │  - Timing Control        │  │
│  └──────────┬───────────────┘  │
│             │                   │
│             ↓                   │
│  ┌──────────────────────────┐  │
│  │  MQTT Publishing         │  │
│  │  - Format Messages       │  │
│  │  - Route to Brokers      │  │
│  └──────────────────────────┘  │
└─────────────────────────────────┘
```

---

## Configuration Management

### Station Configuration

Stations and devices are configured in `managed_config.json`:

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

### Flow Context Variables

Each device has context variables to control behavior:

**Water Pump Variables:**

- `prev_{SERIAL}_MODE` - Execution mode (NORMAL, ERROR1, TIMEOUT1, etc.)
- `prev_{SERIAL}_ERROR` - Error flag (0 or 1)
- `prev_{SERIAL}_STATUS_PUMP_ON` - Current pump state (0=OFF, 1=ON)

**Water Gate Variables:**

- `prev_{SERIAL}_MODE` - Execution mode
- `prev_{SERIAL}_ERROR` - Error flag
- `prev_{SERIAL}_SENSOR_DOOR_LEVEL` - Current gate position (cm)
- `prev_{SERIAL}_SENSOR_TARGET_DOOR_LEVEL` - Target gate position (cm)
- `prev_{SERIAL}_STATUS_GATE_ON` - Gate movement status (0=stopped, 1=opening, 2=closing)
- `prev_{SERIAL}_STATUS_FULLY_OPEN` - Fully open indicator (0 or 1)
- `prev_{SERIAL}_STATUS_FULLY_CLOSE` - Fully closed indicator (0 or 1)

Example:

```javascript
flow.set("prev_STATION999-001-WATERPUMP_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERPUMP_ERROR", 0);
```

### Import Existing Configuration

```bash
cd web-ui
php artisan seed:from-files --force
```

This extracts configuration from `functions/*.js` files and imports into the database.

### Export to Node-RED (Docker/Production)

The new deployment flow is fully automated:

1. **Export**: Web UI saves configuration to `managed_config.json` (shared volume)
2. **Trigger**: Web UI calls Node-RED API (`/inject/84ad8867bab8e680`)
3. **Reload**: Node-RED re-reads the configuration file and updates runtime

**Manual Trigger (if needed):**

```bash
curl -X POST http://localhost:1880/inject/84ad8867bab8e680
```

### Export to Node-RED (Legacy/Local)

Use the Web UI:

1. Click "Deploy to Node-RED" button
2. Review deployment logs
3. Import updated flow into Node-RED

Or use command line:

```bash
cd web-ui
php artisan deploy:export
```

---

## Command Flow Behavior

### Water Pump Command Timing

**Modes:** NORMAL, ERROR1/ERROR2, TIMEOUT1/TIMEOUT2, INTERRUPT1/INTERRUPT2, DISCARDED

**Timing (3-second intervals):**

1. **Phase 1**: 1-3 KEEPALIVE messages (0s, 3s, 6s)
2. **INITIATED**: After Phase 1 + 3s
3. **Phase 2**: 1-3 KEEPALIVE messages (every 3s)
4. **data_stream**: Phase2End + 1s
5. **Final Status**: Phase2End + 3s (SUCCESS/ERROR/INTERRUPT/TIMEOUT)

**Example Timeline (2 KEEPALIVEs per phase):**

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

### Water Gate Command Flow

**ACKNOWLEDGE Loop:** Progressive gate movement simulation

**Example (50cm → 75cm):**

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

For detailed command logic, see:

- [COMMAND-WATER-PUMP-LOGIC.md](COMMAND-WATER-PUMP-LOGIC.md)
- [COMMAND-WATER-GATE-LOGIC.md](COMMAND-WATER-GATE-LOGIC.md)

---

## MQTT Topics

### Data Stream Topics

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

### Command Topics

```
data_command/{station_id}/water_pump
data_command/{station_id}/water_gate
data_command/{station_id}/trash_screen
data_command/{station_id}/trash_conveyor
```

### Acknowledgment Topics

```
data_ack/{station_id}/water_pump
data_ack/{station_id}/water_gate
data_ack/{station_id}/trash_screen
data_ack/{station_id}/trash_conveyor
```

---

## Development Workflow

### Function Code Sync Flow

When you edit function files in the `functions/` directory, use `npm run sync` to synchronize them back to Node-RED flows.

```
┌─────────────────────────────────────────────────────────────┐
│  Function Code Synchronization Flow                         │
└─────────────────────────────────────────────────────────────┘

1. Edit Function Files
   └── functions/*.js (e.g., simulate-trash-screen.js)
          │
          │  Each file has a header:
          │  /**
          │   * Function: for "TRASH_SCREEN"
          │   * Node ID: f9d7a9dc3bdb2b36
          │   * Group: 0d9b6b916e3f127c
          │   */
          ↓

2. Function Mapping
   └── functions/function-mapping.json
          │
          │  Maps filename → { nodeId, nodeName, group }
          │  {
          │    "simulate-trash-screen.js": {
          │      "nodeId": "f9d7a9dc3bdb2b36",
          │      "nodeName": "for \"TRASH_SCREEN\"",
          │      "group": "0d9b6b916e3f127c"
          │    }
          │  }
          ↓

3. Run Sync Script
   └── npm run sync
          │
          │  Executes: scripts/sync-functions.js
          │  • Reads all function files
          │  • Extracts Node ID from header
          │  • Removes header comment
          │  • Finds node in flows.json by ID
          │  • Updates the "func" property
          ↓

4. Update flows.json
   └── flows/flows.json
          │
          │  Node-RED flow configuration:
          │  {
          │    "id": "f9d7a9dc3bdb2b36",
          │    "type": "function",
          │    "name": "for \"TRASH_SCREEN\"",
          │    "func": "... updated code ...",
          │    "g": "0d9b6b916e3f127c"  ← Group ID
          │  }
          ↓

5. Import to Node-RED
   └── Node-RED UI → Import → flows.json
          │
          │  Or use API:
          │  curl -X POST http://127.0.0.1:1880/flows \
          │    -H "Content-Type: application/json" \
          │    --data @flows/flows.json
          ↓

6. Deploy in Node-RED
   └── Changes are live in the simulator

┌─────────────────────────────────────────────────────────────┐
│  Group Organization (Node-RED UI Groups)                    │
└─────────────────────────────────────────────────────────────┘

Group: 0d9b6b916e3f127c - "Simulate a realistic data"
├── simulate-trash-screen.js    (Node: f9d7a9dc3bdb2b36)
├── simulate-trash-conveyor.js  (Node: a8ec771abb4b7c71)
├── simulate-water-gate.js      (Node: 415a7875f11dbc42)
├── simulate-water-pump.js      (Node: 19ec8b71e444efa9)
└── ... (other simulate-*.js files)

Group: a6d6bcba881f179b - "Testing" variants
├── testing-trash-screen.js     (Node: c8cf10bfd831932c)
├── testing-trash-conveyor.js   (Node: 48fba427eb195e75)
├── testing-water-gate.js       (Node: b4c8416aed6a6497)
├── testing-water-pump.js       (Node: a19caadf75404e7a)
└── ... (other testing-*.js files)

Group: 8a87f018aeb67d26 - "Recive \"data_command\" & Return \"data_ack\""
├── command-trash-screen.js     (Node: e5d5f6c07452bbdb)
├── command-trash-conveyor.js   (Node: ebbd8d8984aeccf8)
├── command-water-gate.js       (Node: f46b1a783d51f253)
└── command-water-pump.js       (Node: 1f42d26df5a01e57)
```

### Workflow Options

#### Option 1: Docker Development (Recommended)

1. **Start Services**: `docker compose up --build`
2. **Web UI**: Make changes at http://localhost:8001
3. **Deploy**: Click "Deploy" in Web UI -> Updates Node-RED automatically
4. **Node-RED**: View changes at http://localhost:1880

#### Option 2: Local Web UI (Legacy)

1. Start the Web UI server:

   ```bash
   cd web-ui
   php artisan serve --port=8001
   ```

2. Access the UI at `http://localhost:8001`

3. Manage stations, devices, and templates

4. Click "Deploy to Node-RED" to export configuration

5. Import updated `simulator_flow.json` into Node-RED

#### Option 2: Direct File Editing

1. Edit function files in `functions/` directory

2. Run sync script:

   ```bash
   npm run sync
   ```

3. Import updated `simulator_flow.json` into Node-RED

#### Option 3: Using Python Update Scripts

```bash
# Update WATER_PUMP only
python3 scripts/update_flow.py

# Update both WATER_PUMP and WATER_GATE
python3 scripts/update_both_flows.py
```

Then reload Node-RED flows:

```bash
curl -X POST http://127.0.0.1:1880/flows \
  -H "Content-Type: application/json" \
  -H "Node-RED-Deployment-Type: reload"
```

### Testing Modes

Test each mode by setting flow context:

```javascript
// In Node-RED debug console
flow.set("prev_STATION999-001-WATERPUMP_MODE", "ERROR1");
flow.set("prev_STATION999-001-WATERPUMP_ERROR", 0);
```

Then send a command and observe the behavior.

See [TESTING.md](TESTING.md) for comprehensive testing procedures.

---

## Documentation

### Core Documentation

- **[README.md](README.md)** (this file) - Project overview and quick start
- **[CHANGELOG.md](CHANGELOG.md)** - Complete version history and release notes
- **[TESTING.md](TESTING.md)** - Comprehensive testing guide with test cases

### Command Logic Documentation

- **[COMMAND-WATER-PUMP-LOGIC.md](docs/specs/COMMAND-WATER-PUMP-LOGIC.md)** - Water pump command behavior and scenarios
- **[COMMAND-WATER-GATE-LOGIC.md](docs/specs/COMMAND-WATER-GATE-LOGIC.md)** - Water gate command behavior and scenarios
- **[COMMAND-TRASH-SCREEN-LOGIC.md](docs/specs/COMMAND-TRASH-SCREEN-LOGIC.md)** - Trash screen command behavior and scenarios
- **[COMMAND-TRASH-CONVEYOR-LOGIC.md](docs/specs/COMMAND-TRASH-CONVEYOR-LOGIC.md)** - Trash conveyor command behavior and scenarios

### Web UI Documentation

- **[web-ui/README.md](web-ui/)** - Laravel web interface documentation

---

## Debugging

### Debug Field

All messages include `_debug_execution_id` for tracking:

```json
{
  "id": "cmd123",
  "status_command": "SUCCESS",
  "serial": "STATION999-001-WATERPUMP",
  "_debug_execution_id": "cmd123_1234567890"
}
```

**If messages are missing this field**, they're coming from a different Node-RED instance!

### Common Issues

#### Ghost Messages (INITIATED/SUCCESS without \_debug_execution_id)

**Symptom:** Messages appear without debug ID, often 10-20 seconds after command

**Cause:** Multiple Node-RED instances listening to same MQTT broker

**Solution:**

1. Check for other Node-RED instances: `ps aux | grep node-red`
2. Disable production flows during development
3. Use station filtering in production code

#### setTimeout Timers Not Clearing

**Symptom:** Messages continue appearing after flow redeploy

**Cause:** setTimeout timers persist in Node.js event loop

**Solution:**

1. Completely restart Node-RED process
2. Or wait for all timers to expire (~30 seconds)

---

## Troubleshooting

### Check Running Node-RED Instances

```bash
ps aux | grep node-red
lsof -i :1880
```

### View Node-RED Logs

```bash
tail -f /tmp/nodered-clean.log
```

### Check MQTT Messages

Use MQTT Explorer or mosquitto_sub:

```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v
```

### Kill All Node-RED Processes

```bash
killall -9 node
```

### Web UI Cache Issues

If you encounter caching issues or need to restart the Web UI:

```bash
# Stop the running server (find and kill the process)
lsof -ti:8001 | xargs kill -9

# Clear all Laravel caches
cd web-ui
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Restart the server
php artisan serve --port=8001
```

Or use this one-liner:

```bash
lsof -ti:8001 | xargs kill -9 && cd web-ui && php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear && php artisan serve --port=8001
```

### Sync Fails with "Node ID not found"

- Check that header comments in `.js` files are intact
- Verify Node IDs match in `function-mapping.json`

### Changes Don't Appear in Node-RED

- Run sync script: `npm run sync`
- Re-import `simulator_flow.json`
- Redeploy the flow

---

## Git Workflow

### Repository

**URL:** https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator

### Initial Setup (Already Complete)

```bash
git init
git config user.name "Your Name"
git config user.email "your.email@example.com"
git remote add origin https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
```

### Making Changes

1. **Make your changes** to function files or configuration
2. **Test locally** with Node-RED
3. **Check status**:
   ```bash
   git status
   git diff
   ```
4. **Stage and commit**:
   ```bash
   git add <files>
   git commit -m "Description of changes"
   ```
5. **Tag releases** (follow semantic versioning):
   ```bash
   git tag -a vX.Y.Z -m "Release vX.Y.Z: Description"
   ```
6. **Push to GitLab**:
   ```bash
   git push origin main
   git push origin vX.Y.Z
   ```

### Versioning Scheme

This project uses [Semantic Versioning](https://semver.org/):

- **vA.B.C** format
- **C** (Patch): Bug fixes, increment C (e.g., v4.2.0 → v4.2.1)
- **B** (Minor): New features, backward compatible (e.g., v4.2.5 → v4.3.0)
- **A** (Major): Breaking changes (e.g., v4.9.3 → v5.0.0)

---

## Production Recommendations

### 1. Station Filtering

Add filtering to prevent processing commands for other stations:

```javascript
const assignedStations = ["STATION001", "STATION002"];
if (!assignedStations.includes(msg.payload.stationCode.toUpperCase())) {
  return null;
}
```

### 2. Separate MQTT Brokers

Use different brokers for dev/prod:

- Development: `dev.rpro.digitalsmart.city`
- Production: `prod.rpro.digitalsmart.city`

### 3. Proper Error Handling

Always return null after handling modes:

```javascript
if (mode === "DISCARDED") {
  sendAck("DISCARDED", executionId);
  return null; // IMPORTANT!
}
```

### 4. Monitoring

- Track execution IDs in logs
- Monitor for duplicate message processing
- Alert on messages without debug IDs

---

## Duplicate Command Prevention

**Version:** 1.0 (November 13, 2025)

### Overview

The duplicate command prevention feature prevents re-processing of commands by maintaining a registry of processed commands. It solves two critical problems:

1. **Concurrent Duplicates:** Same command sent twice while first is still processing
2. **MQTT Retained Messages:** Old commands re-delivered after NodeRED restart

**Key Features:**

- ✅ Silent duplicate rejection (no `data_ack` sent)
- ✅ 7-day TTL for completed commands
- ✅ Automatic daily cleanup
- ✅ Persistent across Node-RED restarts
- ✅ Zero breaking changes to existing logic

### Implementation

**New Components:**

- `functions/command-registry-helper.js` - Shared registry functions
- `functions/command-registry-cleanup.js` - Daily cleanup function

**Updated Components:**

- `command-water-pump.js` (v4.6)
- `command-water-gate.js` (v4.3)
- `command-trash-screen.js` (v1.2)
- `command-trash-conveyor.js` (v1.2)

### How It Works

```
1. Command arrives → Check registry
2. If found → Silent ignore (return null)
3. If new → Add to registry → Process
4. On completion → Mark complete (keep for 7 days)
5. Daily cleanup → Remove entries > 7 days old
```

### Integration Steps

#### 1. Sync Functions

```bash
npm run sync
```

#### 2. Create Helper Node in Node-RED

1. Open Node-RED UI: `http://127.0.0.1:1880/`
2. Add **Function** node between "Split Command" and "Switch by Measurement"
3. Name: `Command Registry Helper`
4. Code: Copy from `functions/command-registry-helper.js`
5. Wire: Split → Helper → Switch
6. Copy node ID and update `function-mapping.json`
7. Re-run `npm run sync`

#### 3. Create Cleanup Nodes

1. Add **Inject** node:
   - Name: `Daily Registry Cleanup`
   - Repeat: Every 86400 seconds (24 hours)
   - At: 00:00:00 (midnight)

2. Add **Function** node:
   - Name: `Command Registry Cleanup`
   - Code: Copy from `functions/command-registry-cleanup.js`

3. Wire: Inject → Function

4. Update node ID in `function-mapping.json`

5. Re-run `npm run sync`

#### 4. Deploy

Click "Deploy" in Node-RED UI

### Verification

#### Test 1: Registry Helper Loaded

Send any command and check logs for:

```
[REGISTER] Command abc-123 for STATION999-001-WATERPUMP (execId: abc-123_1699012345678)
```

#### Test 2: Duplicate Detection

Send same command twice rapidly, check for:

```
[DUPLICATE IGNORED] Command abc-123 for STATION999-001-WATERPUMP still in progress (age: 2s)
```

#### Test 3: Completion Tracking

Wait for command to complete, check for:

```
[COMPLETE] Command abc-123 for STATION999-001-WATERPUMP finished with SUCCESS (duration: 18s) - will be kept for 7 days
```

#### Test 4: Cleanup

Trigger inject node, check for:

```
=== Command Registry Cleanup ===
Cleaned: 0 expired commands
In-Progress: 2 commands
Completed (kept): 5 commands
```

### Configuration

#### Adjust TTL (Default: 7 days)

Edit `functions/command-registry-helper.js`:

```javascript
const COMMAND_REGISTRY_TTL = 7 * 24 * 60 * 60 * 1000; // Change as needed
```

Options:

- 3 days: `3 * 24 * 60 * 60 * 1000`
- 14 days: `14 * 24 * 60 * 60 * 1000`
- 30 days: `30 * 24 * 60 * 60 * 1000`

#### Adjust Cleanup Frequency

Edit inject node:

- Every 12 hours: `43200` seconds
- Every 6 hours: `21600` seconds
- Weekly: `604800` seconds

#### Enable Debug Logs

Set `const DEBUG = true;` in:

- `command-registry-helper.js`
- All command handler files

### Troubleshooting

#### Duplicates Not Blocked

**Symptoms:** Commands execute multiple times

**Solutions:**

1. Verify helper node exists before "Switch by Measurement"
2. Check Node-RED logs for startup errors
3. Restart Node-RED

#### Registry Growing Too Large

**Symptoms:** Memory usage increasing

**Solutions:**

1. Verify cleanup inject node is triggering
2. Manually trigger cleanup
3. Reduce TTL value
4. Increase cleanup frequency

#### Manual Registry Reset

```javascript
// In a function node:
flow.set("_command_registry", {});
return msg;
```

### Monitoring

View registry contents with a function node:

```javascript
const registry = flow.get("_command_registry") || {};
return { payload: registry };
```

**Normal Stats:**

- In-progress: 0-10 commands
- Completed: Varies (cleaned after TTL)
- Devices: Number of unique devices

**Red Flags:**

- In-progress > 50: Possible stuck commands
- Completed > 1000: Cleanup not running or TTL too long

### Memory Usage

- **Per command:** ~200 bytes
- **1000 commands/day × 7 days:** ~1.4 MB total (negligible)

### Rollback

If needed to remove this feature:

1. Delete helper and cleanup nodes from flow
2. Reconnect Split → Switch directly
3. Revert command handler files:
   ```bash
   git checkout HEAD -- functions/command-water-pump.js
   git checkout HEAD -- functions/command-water-gate.js
   git checkout HEAD -- functions/command-trash-screen.js
   git checkout HEAD -- functions/command-trash-conveyor.js
   git checkout HEAD -- functions/function-mapping.json
   ```
4. Remove new files:
   ```bash
   rm functions/command-registry-helper.js
   rm functions/command-registry-cleanup.js
   ```
5. Re-sync: `npm run sync`
6. Deploy in Node-RED

---

## Version History

See [CHANGELOG.md](CHANGELOG.md) for detailed version history and release notes.

**Current Version:** v4.16 (2026-02-06 Evening Update)

**Recent Changes:**

- v4.16: Device management UX + CommuID format update (STATIONID-NNN-MEASUREMENT), position field for WATERLEVEL
- v4.15: Web UI terminal aesthetic + TDD suite (94 PHPUnit + 12 Playwright tests)
- v4.14: Kubernetes deployment fixes (shared volume, service DNS, permissions)
- v4.13: Local environment station configuration fix
- v4.12: Docker containerization, deployment infrastructure

---

## License

Internal development tool - Not for public distribution

---

## Contributors

- Development Team @ Digital Smart City
- Assisted by Claude (Anthropic)

---

## Support

For issues, questions, or contributions:

- Check comprehensive documentation in linked files
- Review testing procedures in [TESTING.md](TESTING.md)
- Consult command logic documentation for behavior details

---

**Repository:** https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator

**Last Updated:** 2026-02-06
