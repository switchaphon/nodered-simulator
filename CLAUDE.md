# CLAUDE.md - Complete Project Blueprint

**Project:** Node-RED Water Management Simulator
**Version:** 4.5.0
**Last Updated:** November 13, 2025
**Purpose:** Complete specification to recreate this project from scratch

---

## Table of Contents

1. [Project Overview](#project-overview)
2. [Technology Stack](#technology-stack)
3. [Project Structure](#project-structure)
4. [Installation & Setup](#installation--setup)
5. [Core Configuration Files](#core-configuration-files)
6. [Function Mapping System](#function-mapping-system)
7. [Device Types & Templates](#device-types--templates)
8. [Command Processing Logic](#command-processing-logic)
9. [Simulation Architecture](#simulation-architecture)
10. [MQTT Integration](#mqtt-integration)
11. [Development Workflow](#development-workflow)
12. [Testing Strategy](#testing-strategy)
13. [Recent Changes (v4.4.0)](#recent-changes-v440)
14. [Production Deployment](#production-deployment)

---

## Project Overview

### What This Project Does

A sophisticated Node-RED based simulator for water management infrastructure that:

1. **Simulates Physical Devices:**
   - Water gates with progressive movement (5cm increments)
   - Water pumps with realistic timing patterns
   - Mobile pumps with GPS and fuel tracking
   - Trash screens with motor control
   - Trash conveyors with belt operation
   - Sensor arrays (water level, rainfall, quality, etc.)

2. **Handles Command Execution:**
   - Processes MQTT commands with realistic timing
   - Supports 9+ execution modes (NORMAL, ERROR1-3, TIMEOUT1-3, INTERRUPT, DISCARDED)
   - Progressive acknowledgment loops for gate movement
   - Multi-phase KEEPALIVE sequences

3. **Generates Data Streams:**
   - Physics-based sensor simulation
   - Realistic noise and variations
   - Time-based behavior patterns
   - Multi-broker MQTT publishing

4. **Provides Management Interface:**
   - Laravel web UI for configuration
   - SQLite database backend
   - Station and device management
   - Export/import functionality

### Key Features

- **Auto-trigger capability** - Gates automatically move when target changes
- **Multi-checkpoint validation** - Validates mode/error state at 3+ checkpoints
- **Debug tracking** - `_debug_execution_id` in all messages
- **Duplicate command prevention** - 7-day TTL registry with MQTT retained message protection
- **Bidirectional sync** - Functions ↔ flows.json ↔ managed_config.json
- **Hot reload** - Update configurations without Node-RED restart

---

## Technology Stack

### Core Technologies

```yaml
Node-RED: v2.0+
Node.js: v14+
PHP: 8.1+
Composer: Latest
Database: SQLite 3
MQTT: Mosquitto compatible
Frontend: Laravel Blade + Alpine.js
```

### No External NPM Dependencies

All function nodes use **built-in Node.js modules only**:
- No `node_modules` required for simulation functions
- Pure JavaScript implementation
- Self-contained helper functions

---

## Project Structure

```
nodered-simulator/
├── README.md                        # Main documentation
├── CLAUDE.md                        # This file - complete blueprint
├── CHANGELOG.md                     # Version history
├── TESTING.md                       # Testing procedures
├── COMMAND-WATER-PUMP-LOGIC.md      # Water pump logic spec
├── COMMAND-WATER-GATE-LOGIC.md      # Water gate logic spec
├── package.json                     # Node.js package config
├── .gitignore                       # Git ignore rules
│
├── flows/                           # Node-RED flows
│   ├── flows.json                   # Main flow (current)
│   ├── flow.json                    # Legacy flow
│   └── settings.js                  # Node-RED settings
│
├── config/                          # Configuration files
│   ├── managed_config.json          # Master configuration
│   └── managed_config.example.json  # Example config
│
├── functions/                       # Function node code (29 files)
│   ├── function-mapping.json        # Node ID → Filename mapping
│   ├── global-utilities-function.js # Helper functions
│   ├── stations-configuration.js    # Station config loader
│   ├── devices-template.js          # Device template loader
│   ├── command-registry-helper.js   # Duplicate prevention (v1.1)
│   ├── command-registry-cleanup.js  # Registry cleanup (v1.0)
│   │
│   ├── simulate-*.js                # Simulation functions (12 files)
│   │   ├── simulate-water-level.js
│   │   ├── simulate-rainfall.js
│   │   ├── simulate-water-pump.js
│   │   ├── simulate-water-gate.js
│   │   ├── simulate-mobile-pump.js
│   │   ├── simulate-water-quality.js
│   │   ├── simulate-water-flow.js
│   │   ├── simulate-water-velocity.js
│   │   ├── simulate-air-quality.js
│   │   ├── simulate-trash-screen.js   # v1.0-TRASH-SCREEN-2025-11-01
│   │   └── simulate-trash-conveyor.js # v1.0-TRASH-CONVEYOR-2025-11-01
│   │
│   ├── command-*.js                 # Command handlers (4 files)
│   │   ├── command-water-pump.js    # v4.6-DUPLICATE-PREVENTION-2025-11-13
│   │   ├── command-water-gate.js    # v4.3-DUPLICATE-PREVENTION-2025-11-13
│   │   ├── command-trash-screen.js  # v1.2-DUPLICATE-PREVENTION-2025-11-13
│   │   └── command-trash-conveyor.js # v1.2-DUPLICATE-PREVENTION-2025-11-13
│   │
│   ├── testing-*.js                 # Testing variants (12 files)
│   │   ├── testing-water-level.js
│   │   ├── testing-rainfall.js
│   │   ├── testing-water-pump.js
│   │   ├── testing-water-gate.js
│   │   ├── testing-mobile-pump.js
│   │   ├── testing-water-quality.js
│   │   ├── testing-water-flow.js
│   │   ├── testing-water-velocity.js
│   │   ├── testing-air-quality.js
│   │   ├── testing-trash-screen.js
│   │   └── testing-trash-conveyor.js
│   │
│   └── utility-*.js                 # Utility functions
│       ├── prepare-mqtt-payload-simulate.js
│       ├── prepare-mqtt-payload-testing.js
│       ├── publish-to-mqtt-server.js
│       ├── build-data-command-payload.js
│       ├── calculate-water-level.js
│       ├── split-stations-devices-data.js
│       ├── manage-flow-context.js
│       ├── delete-all-flow-context.js
│       └── set-null-all-flow-context.js
│
├── scripts/                         # Development scripts
│   ├── sync-functions.js            # Sync functions → flows.json
│   ├── watch.js                     # File watcher for auto-sync
│   ├── merge-flows.py               # Merge registry nodes into flows
│   ├── update_flow.py               # Update WATER_PUMP flow
│   ├── update_both_flows.py         # Update multiple flows
│   ├── convert-json-to-configuration.js
│   ├── extract-existing-config.js
│   └── test-conversion.js
│
└── web-ui/                          # Laravel Web Interface
    ├── app/                         # Laravel application
    │   ├── Console/Commands/        # Artisan commands
    │   ├── Http/Controllers/        # Controllers
    │   ├── Models/                  # Eloquent models
    │   └── Services/                # Business logic
    ├── database/
    │   ├── migrations/              # Database migrations
    │   ├── seeders/                 # Database seeders
    │   └── database.sqlite          # SQLite database
    ├── resources/
    │   ├── views/                   # Blade templates
    │   └── css/                     # Stylesheets
    ├── routes/
    │   ├── web.php                  # Web routes
    │   └── api.php                  # API routes
    ├── composer.json                # PHP dependencies
    ├── package.json                 # Frontend dependencies
    └── artisan                      # Laravel CLI
```

---

## Installation & Setup

### Step 1: Clone Repository

```bash
git clone https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
cd nodered-simulator
```

### Step 2: Install Node-RED

```bash
# Install Node-RED globally (if not already installed)
npm install -g node-red

# No dependencies needed for function nodes
# All functions use built-in Node.js modules only
```

### Step 3: Set Up Web UI (Optional)

```bash
cd web-ui

# Install PHP dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Create database
touch database/database.sqlite

# Run migrations
php artisan migrate

# Start web server
php artisan serve --port=8001
```

Web UI will be available at: `http://127.0.0.1:8001/`

### Step 4: Configure Node-RED

```bash
cd /path/to/nodered-simulator

# Start Node-RED with custom userDir
node-red --userDir .
```

Node-RED UI available at: `http://127.0.0.1:1880/`

### Step 5: Import Flow

1. Open Node-RED UI: `http://127.0.0.1:1880/`
2. Menu → Import → Select file: `flows/flows.json`
3. Click "Deploy"

### Step 6: Configure MQTT Broker

Edit MQTT nodes in Node-RED:
- **Broker:** `dev.rpro.digitalsmart.city`
- **Port:** `1883`
- **Topics:**
  - Subscribe: `data_command/#`
  - Publish: `data_stream/#`, `data_ack/#`

---

## Core Configuration Files

### 1. managed_config.json

**Location:** `config/managed_config.json`
**Purpose:** Master configuration for all stations and devices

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
        },
        {
          "id": 9,
          "commu_id": "002-WATERGATE",
          "template": "water_gate_v1",
          "offline_sensors": []
        },
        {
          "id": 10,
          "commu_id": "003-TRASHSCREEN",
          "template": "trash_screen_v1",
          "offline_sensors": []
        },
        {
          "id": 11,
          "commu_id": "004-TRASHCONVEYOR",
          "template": "trash_conveyor_v1",
          "offline_sensors": []
        }
      ]
    }
  }
}
```

**Key Fields:**
- `area`: Catchment area (m²) for rainfall calculations
- `runoff`: Runoff coefficient (0.0-1.0)
- `rain_to_rise_delay`: Delay (seconds) between rainfall and water level rise
- `passive_drainage_rate`: Natural drainage rate (cm/second)
- `simulate_mode`: 1 = realistic simulation, 0 = static testing values
- `mqtt_targets`: List of MQTT broker clusters to publish to
- `commu_id`: Device communication ID (e.g., "001-WATERPUMP")
- `template`: Device template identifier

### 2. function-mapping.json

**Location:** `functions/function-mapping.json`
**Purpose:** Maps JavaScript files to Node-RED node IDs

```json
{
  "command-water-pump.js": {
    "nodeId": "1f42d26df5a01e57",
    "nodeName": "Command WATER_PUMP",
    "group": "8a87f018aeb67d26"
  },
  "command-water-gate.js": {
    "nodeId": "f46b1a783d51f253",
    "nodeName": "Command WATER_GATE",
    "group": "8a87f018aeb67d26"
  },
  "command-trash-screen.js": {
    "nodeId": "e5d5f6c07452bbdb",
    "nodeName": "Command TRASH_SCREEN",
    "group": "8a87f018aeb67d26"
  },
  "command-trash-conveyor.js": {
    "nodeId": "ebbd8d8984aeccf8",
    "nodeName": "Command TRASH_CONVEYOR",
    "group": "8a87f018aeb67d26"
  },
  "simulate-water-pump.js": {
    "nodeId": "19ec8b71e444efa9",
    "nodeName": "for \"WATER_PUMP\"",
    "group": "0d9b6b916e3f127c"
  },
  "simulate-water-gate.js": {
    "nodeId": "415a7875f11dbc42",
    "nodeName": "for \"WATER_GATE\"",
    "group": "0d9b6b916e3f127c"
  },
  "simulate-trash-screen.js": {
    "nodeId": "f9d7a9dc3bdb2b36",
    "nodeName": "for \"TRASH_SCREEN\"",
    "group": "0d9b6b916e3f127c"
  },
  "simulate-trash-conveyor.js": {
    "nodeId": "a8ec771abb4b7c71",
    "nodeName": "for \"TRASH_CONVEYOR\"",
    "group": "a6d6bcba881f179b"
  },
  "command-registry-helper.js": {
    "nodeId": "a576d44e5de621e4",
    "nodeName": "Command Registry Helper",
    "group": "69bce6bf58a8a979"
  },
  "command-registry-cleanup.js": {
    "nodeId": "fae20ec92f6ee980",
    "nodeName": "Command Registry Cleanup",
    "group": "69bce6bf58a8a979"
  }
}
```

**Group IDs (Node-RED UI Groups):**
- `8a87f018aeb67d26` - "Receive \"data_command\" & Return \"data_ack\""
- `0d9b6b916e3f127c` - "Simulate a realistic data"
- `a6d6bcba881f179b` - "Testing" variants
- `69bce6bf58a8a979` - Configuration loaders
- `94692f37c89a5386` - MQTT publishing
- `de9c0cb8d22c546b` - Flow context management

### 3. package.json

**Location:** `package.json`

```json
{
  "name": "nodered-simulator",
  "version": "4.3.0",
  "description": "Node-RED Water Management Simulator - IoT device simulation system",
  "main": "scripts/sync-functions.js",
  "scripts": {
    "sync": "node scripts/sync-functions.js",
    "watch": "node scripts/watch.js",
    "test": "echo \"Error: no test specified\" && exit 1"
  },
  "keywords": [
    "nodered",
    "simulator",
    "iot",
    "water-management",
    "mqtt"
  ],
  "author": "",
  "license": "ISC",
  "engines": {
    "node": ">=14.0.0"
  }
}
```

### 4. .gitignore

**Location:** `.gitignore`

```gitignore
# Node-RED files
.flows.json.backup
.config.json.backup
flows_cred.json
.sessions.json
context/
lib/flows/

# Node.js
node_modules/
npm-debug.log*
yarn-debug.log*
yarn-error.log*

# Configuration
config/managed_config.json
.env
*.env

# Database
*.sqlite
*.sqlite-journal

# IDE
.vscode/
.idea/
*.swp
*.swo
*~

# OS
.DS_Store
Thumbs.db

# Logs
*.log
/tmp/

# Web UI
web-ui/vendor/
web-ui/node_modules/
web-ui/public/hot
web-ui/public/storage
web-ui/storage/*.key
web-ui/.phpunit.result.cache
```

---

## Function Mapping System

### How It Works

```
┌─────────────────────────────────────────────────────────┐
│  Function Code Synchronization Flow                     │
└─────────────────────────────────────────────────────────┘

1. Edit Function Files
   └── functions/command-water-pump.js
          │
          │  File header contains metadata:
          │  /**
          │   * Function: Command WATER_PUMP
          │   * Node ID: 1f42d26df5a01e57
          │   * Group: 8a87f018aeb67d26
          │   */
          ↓

2. Function Mapping Registry
   └── functions/function-mapping.json
          │
          │  Maps filename → { nodeId, nodeName, group }
          ↓

3. Run Sync Script
   └── npm run sync
          │
          │  Executes: scripts/sync-functions.js
          │  • Reads all *.js files in functions/
          │  • Extracts Node ID from header comment
          │  • Removes header before inserting into flow
          │  • Finds matching node in flows.json by ID
          │  • Updates "func" property with new code
          ↓

4. Update flows.json
   └── flows/flows.json
          │
          │  {
          │    "id": "1f42d26df5a01e57",
          │    "type": "function",
          │    "name": "Command WATER_PUMP",
          │    "func": "... updated code ...",
          │    "g": "8a87f018aeb67d26"
          │  }
          ↓

5. Import to Node-RED
   └── Node-RED UI → Import → flows/flows.json
          ↓

6. Deploy
   └── Changes are live
```

### sync-functions.js Script

**Location:** `scripts/sync-functions.js`
**Usage:** `npm run sync`

```javascript
// Key functionality:
// 1. Read function-mapping.json
// 2. For each .js file in functions/:
//    - Read file content
//    - Extract Node ID from header
//    - Remove header comment
//    - Find node in flows.json
//    - Update "func" property
// 3. Write updated flows.json
```

---

## Device Types & Templates

### Field Naming Convention

**IMPORTANT:** All device command handlers follow this naming pattern:

| Device Type | Command Field | ACK Field | Flow Context | data_stream |
|-------------|---------------|-----------|--------------|-------------|
| WATER_PUMP | `switch_on` | `switch_on` | `STATUS_PUMP_ON` | `STATUS_PUMP_ON` |
| WATER_GATE | `target_door_level` | `door_level` | `SENSOR_DOOR_LEVEL` | `SENSOR_DOOR_LEVEL` |
| TRASH_SCREEN | `trash_screen_on` | `trash_screen_on` | `STATUS_SCREEN_ON` | `STATUS_SCREEN_ON` |
| TRASH_CONVEYOR | `trash_conveyor_on` | `trash_conveyor_on` | `STATUS_CONVEYOR_ON` | `STATUS_CONVEYOR_ON` |

**Naming Rules:**
1. **Command/ACK fields:** Lowercase, device-specific names (e.g., `trash_screen_on`, not `status_screen_on`)
2. **Flow context:** Uppercase with `STATUS_` or `SENSOR_` prefix (e.g., `STATUS_SCREEN_ON`)
3. **data_stream:** Same as flow context (uppercase)
4. **Consistency:** Command field name must match ACK field name exactly

**Why This Matters:**
- Applications send commands using device-specific field names
- Command handlers extract values using these exact field names
- Mismatched names result in `undefined` values in acknowledgments
- Follow the WATER_PUMP pattern: device-specific command fields, uppercase internal state

---

### Water Pump Template

**Flow Context Variables:**
- `prev_{SERIAL}_MODE` - Execution mode (NORMAL, ERROR1, TIMEOUT1, etc.)
- `prev_{SERIAL}_ERROR` - Error flag (0 or 1)
- `prev_{SERIAL}_STATUS_PUMP_ON` - Current pump state (0=OFF, 1=ON)

**Command Field Naming:**
- **Command payload:** `switch_on` (lowercase, device-specific)
- **ACK payload:** `switch_on` (lowercase, matches command)
- **Flow context:** `STATUS_PUMP_ON` (uppercase, internal state)
- **data_stream:** `STATUS_PUMP_ON` (uppercase)

**Execution Modes:**
- **NORMAL** - Standard operation (SUCCESS or ERROR based on error flag)
- **ERROR1** - Error before INITIATED phase
- **ERROR2** - Error after INITIATED phase (includes data_stream)
- **TIMEOUT1** - Timeout before INITIATED phase
- **TIMEOUT2** - Timeout after INITIATED phase
- **INTERRUPT1** - Early abort before INITIATED
- **INTERRUPT2** - Late abort after INITIATED
- **DISCARDED** - Immediate rejection

**Timing Sequence (3-second intervals):**
```
t=0s    : Command received
t=0s    : KEEPALIVE (Phase 1, #1)
t=3s    : KEEPALIVE (Phase 1, #2)
t=9s    : INITIATED
t=9s    : KEEPALIVE (Phase 2, #1)
t=12s   : KEEPALIVE (Phase 2, #2)
t=16s   : data_stream published (NORMAL and ERROR2 only)
t=18s   : SUCCESS/ERROR/TIMEOUT/INTERRUPT
```

### Water Gate Template

**Flow Context Variables:**
- `prev_{SERIAL}_MODE` - Execution mode
- `prev_{SERIAL}_ERROR` - Error flag
- `prev_{SERIAL}_SENSOR_DOOR_LEVEL` - Current gate position (cm)
- `prev_{SERIAL}_SENSOR_TARGET_DOOR_LEVEL` - Target gate position (cm)
- `prev_{SERIAL}_STATUS_GATE_ON` - Gate movement status (0=stopped, 1=opening, 2=closing)
- `prev_{SERIAL}_STATUS_FULLY_OPEN` - Fully open indicator (0 or 1)
- `prev_{SERIAL}_STATUS_FULLY_CLOSE` - Fully closed indicator (0 or 1)
- `prev_{SERIAL}_GATE_HEIGHT` - Maximum gate height (cm)

**Execution Modes:**
- **NORMAL** - Standard operation with ACKNOWLEDGE loop
- **ERROR1** - Error before INITIATED
- **ERROR2** - Error after INITIATED, before ACKNOWLEDGE loop
- **ERROR3** - Error during ACKNOWLEDGE loop
- **TIMEOUT1/2/3** - Timeout at different checkpoints
- **INTERRUPT1/2/3** - Abort at different stages
- **DISCARDED** - Immediate rejection

**ACKNOWLEDGE Loop (Progressive Movement):**
```
t=0s    : KEEPALIVE #1
t=3s    : KEEPALIVE #2
t=9s    : INITIATED
t=12s   : ACKNOWLEDGE (door_level: 55cm) ← Move +5cm
t=15s   : ACKNOWLEDGE (door_level: 60cm) ← Move +5cm
t=18s   : ACKNOWLEDGE (door_level: 65cm) ← Move +5cm
t=21s   : ACKNOWLEDGE (door_level: 70cm) ← Move +5cm
t=24s   : ACKNOWLEDGE (door_level: 75cm) ← Target reached
t=27s   : data_stream published
t=30s   : SUCCESS
```

**Auto-Trigger Feature:**
- Monitors `{ctxPrefix}_SENSOR_TARGET_DOOR_LEVEL` changes
- Automatically initiates ACKNOWLEDGE loop when target ≠ current
- No explicit command required after initial setup

### Trash Screen Template

**Flow Context Variables:**
- `prev_{SERIAL}_MODE` - Execution mode
- `prev_{SERIAL}_ERROR` - Error flag
- `prev_{SERIAL}_STATUS_SCREEN_ON` - Screen state (0=STOP, 1=UP, 2=DOWN)

**Command Field Naming:**
- **Command payload:** `trash_screen_on` (lowercase, device-specific)
- **ACK payload:** `trash_screen_on` (lowercase, matches command)
- **Flow context:** `STATUS_SCREEN_ON` (uppercase, internal state)
- **data_stream:** `STATUS_SCREEN_ON` (uppercase)

**Features:**
- Motor control simulation
- Electrical parameter simulation (voltage, current, power)
- Operating time tracking
- Error handling modes

### Trash Conveyor Template

**Flow Context Variables:**
- `prev_{SERIAL}_MODE` - Execution mode
- `prev_{SERIAL}_ERROR` - Error flag
- `prev_{SERIAL}_STATUS_CONVEYOR_ON` - Conveyor state (0=STOP, 1=FORWARD, 2=REVERSE)

**Command Field Naming:**
- **Command payload:** `trash_conveyor_on` (lowercase, device-specific)
- **ACK payload:** `trash_conveyor_on` (lowercase, matches command)
- **Flow context:** `STATUS_CONVEYOR_ON` (uppercase, internal state)
- **data_stream:** `STATUS_CONVEYOR_ON` (uppercase)

**Features:**
- Belt motor operation
- Speed control simulation
- Load monitoring
- Emergency stop handling

---

## Command Processing Logic

### Common Command Structure

All command handlers follow this pattern:

```javascript
/**
 * Function: Command {DEVICE_TYPE}
 * Node ID: {nodeId}
 * Group: {groupId}
 */

const DEBUG = false;
const CODE_VERSION = "vX.X-DESCRIPTION-YYYY-MM-DD";

// ===== HELPER FUNCTIONS =====

function sendAck(status, delayMs, execId) {
    // Build acknowledgment message
    // Send to data_ack/{station}/{device} topic
}

function triggerDataStreamPublish(stationId, serial, measurement, delayMs, execId) {
    // Trigger simulation node to publish data_stream
}

// ===== MAIN LOGIC =====

// 1. Extract execution ID
const executionId = `${msg.payload.id}_${Date.now()}`;

// 2. Load mode from flow context
const ctxPrefix = `prev_${msg.payload.serial}`;
const mode = flow.get(`${ctxPrefix}_MODE`) || 'NORMAL';
const error = flow.get(`${ctxPrefix}_ERROR`) || 0;

// 3. Handle special modes (DISCARDED, INTERRUPT1, etc.)
if (mode === 'DISCARDED') {
    sendAck('DISCARDED', 0, executionId);
    return null;
}

// 4. Validate command
// - Station exists
// - Device exists
// - Command status is 'CREATED'

// 5. Send Phase 1 KEEPALIVE messages
const numKeepAlive1 = Math.floor(Math.random() * 3) + 1; // 1-3
for (let i = 0; i < numKeepAlive1; i++) {
    sendAck('KEEPALIVE', i * 3000, executionId);
}

// 6. Check mode at checkpoint 1
const checkMode1 = flow.get(`${ctxPrefix}_MODE`) || 'NORMAL';
if (checkMode1 === 'TIMEOUT1' || checkMode1 === 'ERROR1') {
    const delay = numKeepAlive1 * 3000 + 3000;
    sendAck(checkMode1, delay, executionId);
    return null;
}

// 7. Send INITIATED
const initiatedDelay = numKeepAlive1 * 3000 + 3000;
sendAck('INITIATED', initiatedDelay, executionId);

// 8. Update device state in flow context
// flow.set(...)

// 9. Continue with device-specific logic
// (ACKNOWLEDGE loop for gates, Phase 2 KEEPALIVEs for pumps, etc.)

// 10. Trigger data_stream publish
// triggerDataStreamPublish(...)

// 11. Send final acknowledgment
// sendAck('SUCCESS' | 'ERROR', finalDelay, executionId);

return null;
```

### Multi-Checkpoint Validation

**Checkpoint 1: Pre-INITIATED**
```javascript
if (mode === 'DISCARDED' || mode === 'INTERRUPT1') {
    sendAck(mode, 0, executionId);
    return null;
}
```

**Checkpoint 2: Post-INITIATED**
```javascript
const checkMode2 = flow.get(`${ctxPrefix}_MODE`) || 'NORMAL';
if (checkMode2 === 'ERROR2' || checkMode2 === 'TIMEOUT2') {
    sendAck(checkMode2, delay, executionId);
    return null;
}
```

**Checkpoint 3: During Loop (Water Gate only)**
```javascript
// In ACKNOWLEDGE loop
const checkMode = flow.get(`${ctxPrefix}_MODE`) || 'NORMAL';
if (checkMode === 'ERROR3' || checkMode === 'INTERRUPT3') {
    sendAck(checkMode, currentDelay, executionId);
    return;
}
```

### Debug Tracking

All messages include `_debug_execution_id`:

```javascript
const executionId = `${msg.payload.id}_${Date.now()}`;

const ack = {
    id: msg.payload.id,
    status_command: status,
    serial: msg.payload.serial,
    _debug_execution_id: executionId  // Debug tracking
};
```

**Benefits:**
- Track message flow across MQTT
- Identify which Node-RED instance sent message
- Debug timing issues
- Detect ghost messages from other instances

### Duplicate Command Prevention

**Version:** v1.1-TTL-PERSISTENT-2025-11-13

All command handlers include duplicate detection to prevent:
1. **Concurrent duplicates** - Same command sent twice while processing
2. **MQTT retained message re-processing** - Old commands after Node-RED restart

**Registry Architecture:**

```javascript
// Stored in flow context: _command_registry
{
  "STATION999-001-WATERPUMP": {
    "cmd123": {
      "executionId": "cmd123_1699012345678",
      "startTime": 1699012345678,
      "completedTime": 1699012365678,  // null if in-progress
      "finalStatus": "SUCCESS"          // null if in-progress
    }
  }
}
```

**Global Functions (command-registry-helper.js):**

```javascript
// 1. Check if command already processed
const isProcessed = global.get("cmd_isCommandProcessed");
if (isProcessed && isProcessed(flow, node, commandId, serial)) {
    return null; // Silent rejection - no ACK sent
}

// 2. Register command as in-progress
const addRegistry = global.get("cmd_addCommandRegistry");
if (addRegistry) {
    addRegistry(flow, node, commandId, serial, executionId);
}

// 3. Mark command as completed (in sendAck helper)
const completeRegistry = global.get("cmd_completeCommandRegistry");
if (completeRegistry && isFinalStatus) {
    completeRegistry(flow, node, commandId, serial, finalStatus);
}
```

**TTL and Cleanup:**

- **Completed commands:** Kept for 7 days (configurable)
- **In-progress commands:** Kept indefinitely until completed
- **Cleanup trigger:** Daily via inject node → `command-registry-cleanup.js`
- **Cleanup function:** `cmd_cleanupExpiredCommands(flow, node, ttlDays)`

**Integration Pattern:**

```javascript
// At start of command handler (after executionId creation)
const isCommandProcessed = global.get("cmd_isCommandProcessed");
if (isCommandProcessed && isCommandProcessed(flow, node, msg.payload.id, msg.payload.serial)) {
    if (DEBUG) node.warn(`Duplicate command detected: ${msg.payload.id}`);
    return null; // Silent ignore - no ack sent
}

const addCommandRegistry = global.get("cmd_addCommandRegistry");
if (addCommandRegistry) {
    addCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, executionId);
}

// In sendAck() helper function
function sendAck(status, delayMs, execId) {
    const isFinal = ['SUCCESS', 'ERROR', 'ERROR1', 'ERROR2', 'ERROR3',
                     'TIMEOUT1', 'TIMEOUT2', 'TIMEOUT3',
                     'INTERRUPT1', 'INTERRUPT2', 'INTERRUPT3',
                     'DISCARDED'].includes(status);

    if (isFinal) {
        const completeCommandRegistry = global.get("cmd_completeCommandRegistry");
        if (completeCommandRegistry) {
            completeCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, status);
        }
    }
    // ... rest of sendAck logic
}
```

**Memory Usage:**

- ~200 bytes per command entry
- 1000 commands/day × 7 days = ~1.4 MB (negligible)
- Automatic cleanup prevents unbounded growth

**Silent Rejection Behavior:**

- Duplicates are ignored **without sending any ACK**
- Prevents duplicate ACKs from confusing applications
- Original acknowledgment remains valid

---

## Simulation Architecture

### Physics-Based Simulation

**Water Level Simulation:**

```javascript
// Rainfall impact
const rainfallRate = flow.get(`${ctxPrefix}_SENSOR_RAINFALL`) || 0;
const stationConfig = stations[stationId];
const area = stationConfig.area; // m²
const runoff = stationConfig.runoff; // 0.0-1.0

// Calculate rise rate (cm/second)
const volumePerSecond = (rainfallRate / 3600) * area * runoff; // m³/s
const riseRate = volumePerSecond / area * 100; // cm/s

// Apply with delay
const delay = stationConfig.rain_to_rise_delay; // seconds
setTimeout(() => {
    let currentLevel = flow.get(`${ctxPrefix}_SENSOR_WATER_LEVEL`);
    currentLevel += riseRate;
    flow.set(`${ctxPrefix}_SENSOR_WATER_LEVEL`, currentLevel);
}, delay * 1000);

// Natural drainage
const drainageRate = stationConfig.passive_drainage_rate; // cm/s
currentLevel -= drainageRate;
```

**Gate Movement Simulation:**

```javascript
// Progressive movement (5cm per ACKNOWLEDGE)
const INCREMENT = 5; // cm
const current = flow.get(`${ctxPrefix}_SENSOR_DOOR_LEVEL`);
const target = flow.get(`${ctxPrefix}_SENSOR_TARGET_DOOR_LEVEL`);

if (current < target) {
    // Opening
    const nextLevel = Math.min(current + INCREMENT, target);
    flow.set(`${ctxPrefix}_SENSOR_DOOR_LEVEL`, nextLevel);
    flow.set(`${ctxPrefix}_STATUS_GATE_ON`, 1); // Opening
} else if (current > target) {
    // Closing
    const nextLevel = Math.max(current - INCREMENT, target);
    flow.set(`${ctxPrefix}_SENSOR_DOOR_LEVEL`, nextLevel);
    flow.set(`${ctxPrefix}_STATUS_GATE_ON`, 2); // Closing
} else {
    // Target reached
    flow.set(`${ctxPrefix}_STATUS_GATE_ON`, 0); // Stopped
}
```

**Pump Flow Rate Simulation:**

```javascript
// Performance curve
const pumpStatus = flow.get(`${ctxPrefix}_STATUS_PUMP_ON`);
if (pumpStatus === 1) {
    const baseFlowRate = 100; // L/s
    const efficiency = 0.85;
    const variation = (Math.random() - 0.5) * 0.1; // ±5%

    const flowRate = baseFlowRate * efficiency * (1 + variation);
    flow.set(`${ctxPrefix}_SENSOR_FLOW_RATE`, flowRate);
}
```

### Realistic Variations

**Sensor Noise:**

```javascript
function addNoise(value, noisePercent) {
    const noise = (Math.random() - 0.5) * 2 * noisePercent;
    return value * (1 + noise);
}

// Example: ±2% noise on water level
const rawLevel = 50.0; // cm
const measuredLevel = addNoise(rawLevel, 0.02); // 49.0-51.0 cm
```

**Time-Based Patterns:**

```javascript
// Diurnal water quality variation
const hour = new Date().getHours();
const baseDO = 7.0; // mg/L
const amplitude = 1.5;
const phase = (hour - 6) * Math.PI / 12; // Peak at noon

const DO = baseDO + amplitude * Math.sin(phase);
```

---

## MQTT Integration

### Topic Structure

**Data Stream Topics:**
```
data_stream/{station_id}/measurement_device/water_level
data_stream/{station_id}/measurement_device/rainfall
data_stream/{station_id}/measurement_device/water_quality
data_stream/{station_id}/measurement_device/water_flow
data_stream/{station_id}/measurement_device/water_velocity
data_stream/{station_id}/measurement_device/air_quality
data_stream/{station_id}/water_gate
data_stream/{station_id}/water_pump
data_stream/{station_id}/mobile_pump
data_stream/{station_id}/trash_screen
data_stream/{station_id}/trash_conveyor
```

**Command Topics:**
```
data_command/{station_id}/water_pump
data_command/{station_id}/water_gate
data_command/{station_id}/trash_screen
data_command/{station_id}/trash_conveyor
```

**Acknowledgment Topics:**
```
data_ack/{station_id}/water_pump
data_ack/{station_id}/water_gate
data_ack/{station_id}/trash_screen
data_ack/{station_id}/trash_conveyor
```

### Message Formats

**Command Message:**
```json
{
  "id": "cmd123",
  "status": "CREATED",
  "serial": "STATION999-001-WATERPUMP",
  "stationCode": "STATION999",
  "measurement": "WATER_PUMP",
  "switch_on": 1,
  "timestamp": 1234567890
}
```

**Acknowledgment Message:**
```json
{
  "id": "cmd123",
  "status_command": "SUCCESS",
  "serial": "STATION999-001-WATERPUMP",
  "stationCode": "STATION999",
  "measurement": "WATER_PUMP",
  "timestamp": 1234567890,
  "_debug_execution_id": "cmd123_1699012345678"
}
```

**Data Stream Message (Water Pump):**
```json
{
  "serial": "STATION999-001-WATERPUMP",
  "stationCode": "STATION999",
  "measurement": "WATER_PUMP",
  "timestamp": 1234567890,
  "sensors": {
    "STATUS_PUMP_ON": 1,
    "SENSOR_FLOW_RATE": 95.3,
    "SENSOR_VOLTAGE": 380.2,
    "SENSOR_CURRENT": 45.7,
    "SENSOR_POWER": 17368.5
  }
}
```

**Data Stream Message (Water Gate):**
```json
{
  "serial": "STATION999-002-WATERGATE",
  "stationCode": "STATION999",
  "measurement": "WATER_GATE",
  "timestamp": 1234567890,
  "sensors": {
    "STATUS_GATE_ON": 1,
    "STATUS_FULLY_OPEN": 0,
    "STATUS_FULLY_CLOSE": 0,
    "SENSOR_DOOR_LEVEL": 65,
    "SENSOR_TARGET_DOOR_LEVEL": 75,
    "SENSOR_VOLTAGE": 220.5,
    "SENSOR_CURRENT": 12.3,
    "SENSOR_POWER": 2712.15
  }
}
```

### Multi-Broker Publishing

Configured in `managed_config.json`:

```json
{
  "mqtt_targets": ["dev-cluster", "test-cluster", "prod-cluster"]
}
```

Implementation in publish function:

```javascript
const mqttTargets = stationConfig.mqtt_targets || [];
for (const target of mqttTargets) {
    const brokerConfig = getBrokerConfig(target);
    node.send({
        topic: topic,
        payload: payload,
        broker: brokerConfig
    });
}
```

---

## Development Workflow

### Editing Function Code

```bash
# 1. Edit function file
vim functions/command-water-pump.js

# 2. Run sync script
npm run sync

# 3. Import updated flow to Node-RED
# - Open Node-RED UI: http://127.0.0.1:1880/
# - Menu → Import → flows/flows.json
# - Click "Deploy"
```

### Using File Watcher

```bash
# Auto-sync on file changes
npm run watch
```

The watcher monitors `functions/*.js` and automatically runs `npm run sync` when changes are detected.

### Testing Mode Changes

```javascript
// In Node-RED debug console or inject node
flow.set("prev_STATION999-001-WATERPUMP_MODE", "ERROR1");
flow.set("prev_STATION999-001-WATERPUMP_ERROR", 0);
```

Then send a command:

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_pump" \
  -m '{
    "id":"test123",
    "status":"CREATED",
    "serial":"STATION999-001-WATERPUMP",
    "stationCode":"STATION999",
    "measurement":"WATER_PUMP",
    "switch_on":1,
    "timestamp":1234567890
  }'
```

### Web UI Workflow

```bash
# 1. Start web UI
cd web-ui
php artisan serve --port=8001

# 2. Open browser
# http://127.0.0.1:8001/

# 3. Manage stations and devices

# 4. Click "Deploy to Node-RED"

# 5. Import exported flow
# - Downloads config/managed_config.json
# - Generates functions/stations-configuration.js
# - Generates functions/devices-template.js
# - Updates flows/flows.json

# 6. Import to Node-RED and deploy
```

---

## Testing Strategy

### Test Modes

**Water Pump Modes:**
1. **NORMAL** - Standard operation
2. **ERROR1** - Error before INITIATED
3. **ERROR2** - Error after INITIATED (with data_stream)
   - **Explicit (for testing):** Set `MODE = 'ERROR2'` - easier for testers
   - **Implicit (real errors):** Set `MODE = 'NORMAL'` + `ERROR = 1` - represents actual device errors
4. **TIMEOUT1** - Timeout before INITIATED
5. **TIMEOUT2** - Timeout after INITIATED (with data_stream)
6. **INTERRUPT1** - Early abort
7. **INTERRUPT2** - Late abort (with data_stream)
8. **DISCARDED** - Immediate rejection

**Water Gate Modes:**
1. **NORMAL** - Standard operation with ACKNOWLEDGE loop
2. **ERROR1/2/3** - Error at different checkpoints
3. **TIMEOUT1/2/3** - Timeout at different checkpoints
4. **INTERRUPT1/2/3** - Abort at different stages
5. **DISCARDED** - Immediate rejection

### Test Procedure

See [TESTING.md](TESTING.md) for comprehensive test cases.

**Quick Test:**

```bash
# 1. Set mode
# In Node-RED console:
flow.set("prev_STATION999-001-WATERPUMP_MODE", "ERROR1");

# 2. Send command
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_pump" \
  -m '{"id":"test001","status":"CREATED","serial":"STATION999-001-WATERPUMP","stationCode":"STATION999","measurement":"WATER_PUMP","switch_on":1,"timestamp":1234567890}'

# 3. Monitor acknowledgments
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_ack/station999/water_pump" -v

# 4. Verify sequence
# Expected for ERROR1:
# t=0s  : KEEPALIVE
# t=3s  : KEEPALIVE
# t=9s  : ERROR1
```

### Validation Checklist

- [ ] All messages have `_debug_execution_id`
- [ ] Timing follows specification (3s intervals)
- [ ] Mode transitions work correctly
- [ ] data_stream publishes at correct time
- [ ] Flow context variables update correctly
- [ ] No ghost messages from other instances
- [ ] ACKNOWLEDGE loop reaches target (gates)
- [ ] Auto-trigger works (gates)

---

## Recent Changes (v4.5.0)

### November 13, 2025 - v4.5.0

#### Added
- **Duplicate Command Prevention System**
  - New `command-registry-helper.js` (v1.1-TTL-PERSISTENT-2025-11-13)
    - Three global functions: `cmd_isCommandProcessed()`, `cmd_addCommandRegistry()`, `cmd_completeCommandRegistry()`
    - Prevents concurrent duplicate commands
    - Prevents MQTT retained message re-processing after Node-RED restart
    - 7-day TTL for completed commands
    - Persistent storage across Node-RED restarts
    - Silent duplicate rejection (no ACK sent)

  - New `command-registry-cleanup.js` (v1.0-TTL-CLEANUP-2025-11-13)
    - Periodic cleanup of expired commands (>7 days)
    - Triggered daily via inject node
    - Provides statistics: cleaned count, in-progress count, completed count, devices count

  - New `scripts/merge-flows.py`
    - Utility to merge registry nodes into existing flows
    - Handles tab ID updates, wiring fixes, group assignments

#### Changed
- **Command Handlers - Duplicate Prevention Integration**
  - `command-water-pump.js`: v4.5 → v4.6-DUPLICATE-PREVENTION-2025-11-13
  - `command-water-gate.js`: v4.2 → v4.3-DUPLICATE-PREVENTION-2025-11-13
  - `command-trash-screen.js`: v1.1 → v1.2-DUPLICATE-PREVENTION-2025-11-13
  - `command-trash-conveyor.js`: v1.1 → v1.2-DUPLICATE-PREVENTION-2025-11-13
  - All handlers now check for duplicates before processing
  - All handlers register commands and mark completion

- **Configuration Updates**
  - `function-mapping.json`: Added entries for registry nodes
  - `stations-configuration.js`: Updated node ID (342eaa418db1a479 → 44d26d0dbda7c4ab)
  - `devices-template.js`: Updated node ID (47db918f1534ce44 → 65f22e361dceef07)

- **Global Utilities**
  - Added version tracking: v1.0-SIMULATION-HELPERS-2025-11-18
  - Added global version registration for observability

#### Documentation
- Updated README.md with comprehensive Duplicate Prevention section
- Updated CLAUDE.md with registry system architecture
- Added integration examples and troubleshooting guides

---

### November 12, 2025 - v4.4.1

#### Fixed
- **Web UI Deploy Controller**
  - Fixed deployment script path in [DeployController.php](web-ui/app/Http/Controllers/DeployController.php:92)
  - Corrected path from `sync-functions.js` to `scripts/sync-functions.js`
  - Ensures proper execution of function synchronization during deployment

#### Changed
- **Configuration Management**
  - Updated station configuration from "station888" to "teststation001"
  - Reformatted station configuration JSON structure for better readability
  - Updated device template definitions with corrected units:
    - `GATE_WIDTH`: Changed from 200 (cm) to 2 (meters)
    - `GATE_HEIGHT`: Changed from 500 (cm) to 5 (meters)
    - `GATE_SILL_ELEVATION`: Maintained at 0
  - Removed TRASH_SCREEN_v1 template from devices-template.js (moved to managed_config.json)

#### Added
- **Configuration Export**
  - Generated `managed_config.json` from Laravel Web UI
  - Contains complete station and device template definitions
  - Exported on 2025-11-11 at 17:05:07+07:00
  - Includes templates for: WATER_GATE, WATER_PUMP, MOBILE_PUMP, and various sensors
  - Contains complete "teststation001" configuration with 8 devices

#### Database
- Updated SQLite database with new station configurations

---

### November 5, 2025 - v4.4.0

#### Added - Explicit ERROR2 Mode Support
- **Command WATER_PUMP v4.5**
  - Added explicit `ERROR2` mode check for easier testing
  - Preserved existing `NORMAL + ERROR=1` behavior (implicit ERROR2)
  - Testers can now use either approach:
    - `MODE = 'ERROR2'` (explicit, for testing)
    - `MODE = 'NORMAL' + ERROR = 1` (implicit, for real errors)
  - Both methods produce identical behavior

- **Command TRASH_SCREEN v1.1**
  - Added explicit `ERROR2` mode support
  - Updated code comments to document dual triggering methods
  - Maintains backward compatibility

- **Command TRASH_CONVEYOR v1.1**
  - Added explicit `ERROR2` mode support
  - Updated code comments to document dual triggering methods
  - Maintains backward compatibility

#### Documentation
- Updated [COMMAND-WATER-PUMP-LOGIC.md](COMMAND-WATER-PUMP-LOGIC.md):
  - Added ERROR2 explicit vs implicit documentation
  - Added test scenarios for both ERROR2 triggering methods
  - Updated component version to v4.5
- Updated [CLAUDE.md](CLAUDE.md):
  - Documented dual ERROR2 triggering approaches
  - Updated component versions
  - Updated project version to 4.4.0

#### Design Rationale
The dual ERROR2 implementation provides:
- **Testing flexibility:** Explicit mode (`ERROR2`) is easier for testers to set up
- **Production realism:** Implicit mode (`NORMAL + ERROR=1`) represents actual device error conditions
- **Code clarity:** Comments explain both approaches for future maintainers
- **No breaking changes:** Existing behavior preserved, new capability added

---

### November 3, 2025 - v4.3.0

#### Fixed
- **Function Mapping Corrections**
  - Fixed group IDs in `function-mapping.json`:
    - `simulate-trash-screen.js`: group changed to `0d9b6b916e3f127c`
    - `simulate-trash-conveyor.js`: group changed to `a6d6bcba881f179b`
    - `testing-trash-screen.js`: group changed to `a6d6bcba881f179b`
    - `testing-trash-conveyor.js`: group changed to `0d9b6b916e3f127c`
  - Removed orphaned `parse-command.js` entry
  - Added missing entries for `command-trash-screen.js` and `command-trash-conveyor.js`
  - Alphabetized all entries for maintainability

#### Documentation
- Enhanced [README.md](README.md) with:
  - Comprehensive "Function Code Sync Flow" diagram
  - Group organization reference
  - Updated MQTT topics (trash_screen, trash_conveyor)
  - Waste Management device types section
  - Component version tracking
- Created comprehensive `TESTING.md`
- Consolidated testing guides into single document

### November 1, 2025

#### Added
- **TRASH_SCREEN Support**
  - New command handler: `command-trash-screen.js` (v1.0)
  - New simulator: `simulate-trash-screen.js`
  - New testing variant: `testing-trash-screen.js`
  - data_stream support for trash screen devices
  - Motor control simulation (UP/DOWN/STOP)
  - Electrical parameter simulation

- **TRASH_CONVEYOR Support**
  - New command handler: `command-trash-conveyor.js` (v1.0)
  - New simulator: `simulate-trash-conveyor.js`
  - New testing variant: `testing-trash-conveyor.js`
  - data_stream support for trash conveyor devices
  - Belt motor operation (FORWARD/REVERSE/STOP)
  - Speed and load monitoring

#### Changed
- Updated sync script to use `flows.json` instead of `flow.json`

### October 31, 2025 - v4.2.0

#### Added - Command WATER_GATE v4.2
- **Complete ERROR Mode Suite**
  - ERROR1: Before INITIATED
  - ERROR2: After INITIATED, before ACKNOWLEDGE loop
  - ERROR3: During ACKNOWLEDGE loop
- **Auto-Trigger Feature**
  - Automatic gate movement on target change
  - Monitors `_SENSOR_TARGET_DOOR_LEVEL` changes
- **Enhanced Validation**
  - Multi-checkpoint validation (3 checkpoints)
  - Comprehensive mode handling
- **Improved Debugging**
  - `_debug_execution_id` in all messages
  - Detailed execution tracking

### October 29, 2025 - v4.1.0

#### Added - Command WATER_GATE v4.1
- **ACKNOWLEDGE Loop Implementation**
  - Progressive gate movement (5cm increments)
  - 3-second intervals between ACKNOWLEDGE messages
  - Continues until target reached
- **Multi-Checkpoint Validation**
  - Pre-execution validation
  - Runtime validation at multiple points
- **Enhanced State Management**
  - Comprehensive flow context variables

#### Added - Command WATER_PUMP v4.4
- **ERROR1/ERROR2 Modes**
  - Separate error scenarios
- **TIMEOUT1/TIMEOUT2 Modes**
  - Distinct timeout handling
- **INTERRUPT1/INTERRUPT2 Modes**
  - Early and late abort scenarios
- **Critical Fix**
  - data_stream now publishes BEFORE final acknowledgment

### October 27, 2025 - v4.0.0

#### Fixed
- **Device Lookup Bug**
  - Fixed `commuId` extraction from serial number
  - Changed from `serialParts[2]` to `serialParts.slice(1).join('-')`
- **Data Stream Timing**
  - Reorganized sequence: flow.set() → data_stream → ACK

#### Added
- **Git Infrastructure**
  - Created `.gitignore`
  - First git commit and version tag
- **Comprehensive Documentation**
  - Created command logic documentation
  - Created testing guides

---

## Production Deployment

### Station Filtering

Add to command handlers for production:

```javascript
// Only process commands for assigned stations
const assignedStations = ['STATION001', 'STATION002'];
const stationCode = msg.payload.stationCode.toUpperCase();

if (!assignedStations.includes(stationCode)) {
    if (DEBUG) node.warn(`Ignoring command for station: ${stationCode}`);
    return null; // Don't process
}
```

### Separate MQTT Brokers

Use different brokers for environments:

```javascript
const brokerConfig = {
    development: {
        host: 'dev.rpro.digitalsmart.city',
        port: 1883
    },
    production: {
        host: 'prod.rpro.digitalsmart.city',
        port: 1883
    }
};
```

### Error Handling

Always include proper error handling:

```javascript
try {
    // Command processing logic
} catch (err) {
    node.error(`[${executionId}] Error: ${err.message}`);
    sendAck('ERROR', 0, executionId);
    return null;
}
```

### Monitoring

Track execution metrics:

```javascript
// Log to external monitoring system
const metrics = {
    execution_id: executionId,
    command_id: msg.payload.id,
    station: msg.payload.stationCode,
    device: msg.payload.measurement,
    mode: mode,
    duration: Date.now() - startTime,
    status: 'SUCCESS'
};

// Send to monitoring endpoint
sendMetrics(metrics);
```

### Security Considerations

1. **MQTT Authentication**
   - Use username/password authentication
   - Consider TLS encryption

2. **Input Validation**
   - Validate all command fields
   - Sanitize station codes
   - Check serial number format

3. **Rate Limiting**
   - Limit commands per station
   - Prevent command flooding

4. **Access Control**
   - Web UI authentication
   - Role-based permissions
   - Audit logging

---

## Copy-Paste Quickstart

To recreate this exact project:

```bash
# 1. Clone repository
git clone https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
cd nodered-simulator

# 2. Install Node-RED (if needed)
npm install -g node-red

# 3. Set up Web UI (optional)
cd web-ui
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# 4. Start services
# Terminal 1: Node-RED
cd /path/to/nodered-simulator
node-red --userDir .

# Terminal 2: Web UI (optional)
cd /path/to/nodered-simulator/web-ui
php artisan serve --port=8001

# 5. Import flow to Node-RED
# Open: http://127.0.0.1:1880/
# Menu → Import → flows/flows.json
# Click "Deploy"

# 6. Send test command
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_pump" \
  -m '{"id":"test123","status":"CREATED","serial":"STATION999-001-WATERPUMP","stationCode":"STATION999","measurement":"WATER_PUMP","switch_on":1,"timestamp":1234567890}'

# 7. Monitor messages
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v
```

---

## Additional Resources

### Documentation Files
- [README.md](README.md) - Main documentation
- [CHANGELOG.md](CHANGELOG.md) - Version history
- [TESTING.md](TESTING.md) - Testing procedures
- [COMMAND-WATER-PUMP-LOGIC.md](COMMAND-WATER-PUMP-LOGIC.md) - Pump command logic
- [COMMAND-WATER-GATE-LOGIC.md](COMMAND-WATER-GATE-LOGIC.md) - Gate command logic

### Key Concepts

**Flow Context Variables:**
- Persistent storage across Node-RED flow executions
- Scoped to individual flow instance
- Used for device state management

**setTimeout Pattern:**
- Realistic timing simulation
- 3-second intervals for KEEPALIVE messages
- Calculated delays based on phase counts

**Multi-Checkpoint Validation:**
- Validates mode at multiple execution points
- Allows dynamic mode changes during execution
- Supports complex abort/error scenarios

**Auto-Trigger Feature:**
- Monitors flow context variable changes
- Automatically initiates device actions
- Useful for continuous operation simulation

**Debug Tracking:**
- `_debug_execution_id` field in all messages
- Format: `{command_id}_{timestamp}`
- Enables message flow tracking across MQTT

---

## Version Information

**Current Version:** 4.5.0
**Release Date:** November 13, 2025
**Node-RED Version:** 2.0+
**Node.js Version:** 14+
**PHP Version:** 8.1+

**Component Versions:**
- Command WATER_PUMP: v4.6-DUPLICATE-PREVENTION-2025-11-13
- Command WATER_GATE: v4.3-DUPLICATE-PREVENTION-2025-11-13
- Command TRASH_SCREEN: v1.2-DUPLICATE-PREVENTION-2025-11-13
- Command TRASH_CONVEYOR: v1.2-DUPLICATE-PREVENTION-2025-11-13
- Command Registry Helper: v1.1-TTL-PERSISTENT-2025-11-13
- Command Registry Cleanup: v1.0-TTL-CLEANUP-2025-11-13
- Global Utilities: v1.0-SIMULATION-HELPERS-2025-11-18

---

## License

Internal development tool - Not for public distribution

---

## Maintainers

Development Team @ Digital Smart City
Assisted by Claude (Anthropic)

---

**Last Updated:** November 13, 2025
**Repository:** https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator

---

**End of CLAUDE.md**
