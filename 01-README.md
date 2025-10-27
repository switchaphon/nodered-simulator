# Node-RED Water Management Simulator

**Version:** 1.0
**Last Updated:** October 14, 2025
**Maintainer:** SWP
**Timezone:** GMT+7 (Asia/Bangkok)

A sophisticated water management system simulator that models real-world water infrastructure including gates, pumps, water levels, and rainfall. This simulator generates realistic, physics-based sensor data for testing and development without requiring physical hardware.

---

## Table of Contents

- [Project Overview](#project-overview)
- [Quick Start](#quick-start)
- [Project Structure](#project-structure)
- [Core Features](#core-features)
- [Architecture](#architecture)
- [Getting Started](#getting-started)
- [Configuration Management](#configuration-management)
- [Documentation](#documentation)

---

## Project Overview

### What This Project Does

- **Simulates water management devices** - Gates, pumps, and sensors
- **Generates physics-based sensor data** - Water levels, flow rates, rainfall
- **Publishes data via MQTT** - To multiple broker clusters
- **Handles device commands** - Control devices and receive acknowledgments
- **Supports testing scenarios** - Test water management control systems

### Use Cases

- Testing water management control systems
- Developing IoT platforms without physical hardware
- Training and demonstrations
- Algorithm validation and testing

---

## Quick Start

### Prerequisites

- Node.js (v14 or higher)
- Node-RED (v2.0 or higher)
- MQTT Broker (Mosquitto, HiveMQ, etc.)
- PHP 8.1+ and Composer (for Web UI)

### Installation

```bash
# 1. Clone the repository
git clone [your-repo-url]
cd nodered-simulator

# 2. Install Node-RED dependencies (no npm dependencies for functions)
# Functions use only Node.js built-in modules

# 3. Import flow into Node-RED
# Import simulator_flow.json via Node-RED UI

# 4. Set up Web UI (optional)
cd web-ui
composer install
php artisan migrate
php artisan serve --port=8001
```

### First Run

1. Open Node-RED at `http://localhost:1880`
2. Deploy the imported flow
3. Access Web UI at `http://localhost:8001` (if using)
4. Monitor MQTT topics for simulated data

---

## Project Structure

```
nodered-simulator/
├── 01-README.md                     # This file (main documentation)
├── 02-DEVELOPMENT-GUIDE.md          # Developer reference
├── 03-WEB-UI-GUIDE.md               # Web UI documentation
├── 04-AI-ASSISTANT-CONTEXT.md       # AI assistant reference
│
├── simulator_flow.json              # Main Node-RED flow
├── managed_config.json              # Configuration JSON (exported from Web UI)
│
├── functions/                       # Function node code (27 files)
│   ├── function-mapping.json        # Node ID mappings
│   ├── global-utilities-function.js # Core helper functions
│   ├── stations-configuration.js    # Station configurations
│   ├── devices-template.js          # Device templates
│   ├── simulate-*.js                # Simulation functions
│   ├── command-*.js                 # Command handlers
│   ├── testing-*.js                 # Testing functions
│   └── ...
│
├── scripts/                         # Utility scripts
│   ├── convert-json-to-configuration.js    # JSON → JS converter
│   ├── extract-existing-config.js          # JS → JSON extractor
│   └── ...
│
├── web-ui/                          # Laravel Web UI
│   ├── app/                         # Application code
│   ├── database/                    # SQLite database
│   ├── resources/                   # Views and assets
│   └── ...
│
└── docs/                            # Additional documentation
    └── archive/                     # Archived docs
```

---

## Core Features

### 1. Device Types Supported

#### Water Infrastructure
- **Water Gates** - Hydraulic flow calculations, gate position control
- **Water Pumps** - Performance curves, motor control
- **Mobile Pumps** - Engine parameters, GPS tracking

#### Measurement Devices
- **Water Level Sensors** - Position-based behavior (inside/outside)
- **Rainfall Sensors** - Accumulation and runoff calculations
- **Water Quality Sensors** - pH, O2, salinity, conductivity, temperature

### 2. Simulation Modes

#### Simulate Mode (simulate_mode: true)
- Physics-based realistic simulation
- Time-based behavior patterns
- Realistic sensor variations
- Rainfall impact on water levels

#### Testing Mode (simulate_mode: false)
- Static value testing
- Simplified data generation
- Quick validation scenarios

### 3. Configuration Management

- **Web UI** - Laravel-based configuration manager
- **Database** - SQLite storage for configurations
- **Export/Import** - Bidirectional sync between DB and Node-RED
- **Validation** - Schema validation and error checking

---

## Architecture

### Data Flow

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
│  │  MQTT Publishing         │  │
│  │  - Format Messages       │  │
│  │  - Route to Brokers      │  │
│  └──────────────────────────┘  │
└─────────────────────────────────┘
```

---

## Getting Started

### Workflow Options

#### Option 1: Use Web UI (Recommended)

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

#### Option 3: Auto-Sync During Development

1. Start file watcher:
   ```bash
   npm run watch
   ```

2. Edit any `.js` file - auto-syncs on save

3. Import to Node-RED when ready

---

## Configuration Management

### Import Existing Configuration

```bash
cd web-ui
php artisan seed:from-files --force
```

This extracts configuration from `functions/*.js` files and imports into the database.

### Export to Node-RED

Use the Web UI:
1. Click "Deploy to Node-RED" button
2. Review deployment logs
3. Import updated flow into Node-RED

Or use command line:
```bash
cd web-ui
php artisan deploy:export
```

### Configuration Schema

See `02-DEVELOPMENT-GUIDE.md` for complete schema documentation.

---

## Documentation

- **`01-README.md`** (this file) - Project overview and quick start
- **`02-DEVELOPMENT-GUIDE.md`** - Developer reference, schemas, APIs
- **`03-WEB-UI-GUIDE.md`** - Web UI usage and features
- **`04-AI-ASSISTANT-CONTEXT.md`** - Context for AI assistants

Additional documentation in `docs/archive/` folder.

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
```

### Command Topics
```
data_command/{station_id}/water_pump
data_command/{station_id}/water_gate
```

### Acknowledgment Topics
```
data_ack/{station_id}/water_pump
data_ack/{station_id}/water_gate
```

---

## Common Tasks

### Add a New Station

1. Open Web UI at `http://localhost:8001`
2. Click "New Station"
3. Fill in station details
4. Add devices
5. Click "Deploy to Node-RED"

### Edit Device Configuration

1. Navigate to station in Web UI
2. Click on device
3. Edit sensor overrides
4. Save changes
5. Deploy to Node-RED

### Test Simulation

1. Deploy flow in Node-RED
2. Monitor MQTT topics using MQTT Explorer or similar tool
3. Observe simulated data
4. Send commands to test device control

---

## Troubleshooting

### Sync fails with "Node ID not found"
- Check that header comments in `.js` files are intact
- Verify Node IDs match in `function-mapping.json`

### Changes don't appear in Node-RED
- Run sync script: `npm run sync`
- Re-import `simulator_flow.json`
- Redeploy the flow

### Web UI deployment fails
- Check deployment logs in modal
- Verify file permissions
- Ensure `managed_config.json` is writable

### Web UI cache issues or unexpected behavior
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

Alternatively, use this one-liner to restart with cache clearing:
```bash
lsof -ti:8001 | xargs kill -9 && cd web-ui && php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear && php artisan serve --port=8001
```

### MQTT messages not publishing
- Check MQTT broker connection
- Verify station `mqtt_targets` configuration
- Check `simulate_mode` setting

---

## Support

For issues, questions, or contributions:
- Review documentation in `02-DEVELOPMENT-GUIDE.md`
- Check `04-AI-ASSISTANT-CONTEXT.md` for AI assistance
- Contact: SWP

---

**Last Updated:** October 14, 2025 (GMT+7)
