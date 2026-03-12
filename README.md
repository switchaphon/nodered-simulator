# Node-RED Simulator

**Version:** 4.32
**Last Updated:** March 12, 2026
**Maintainer:** Development Team
**Timezone:** GMT+7 (Asia/Bangkok)

A sophisticated water management system simulator that models real-world water infrastructure including gates, pumps, water levels, and rainfall. This simulator generates realistic, physics-based sensor data for testing and development without requiring physical hardware.

---

## Table of Contents

- [Overview](#overview)
- [Quick Start](#quick-start)
- [Project Structure](#project-structure)
- [Documentation](#documentation)
- [Development](#development)
- [Deployment](#deployment)

---

## Overview

### What This Project Does

- **Simulates water management devices** - Gates, pumps, mobile pumps, water propulsion, and sensors
- **Generates physics-based sensor data** - Water levels, flow rates, rainfall with realistic variations
- **Publishes data via MQTT** - To multiple broker clusters for integration testing
- **Handles device commands** - Control devices with realistic acknowledgment patterns
- **Supports multiple testing scenarios** - NORMAL, ERROR, TIMEOUT, INTERRUPT modes
- **Simulates CCTV cameras** - Generates JPEG snapshots with timestamps, uploads via FTP

### Use Cases

- Testing water management control systems without physical hardware
- Developing IoT platforms and MQTT-based applications
- Training and demonstrations
- Algorithm validation and stress testing
- Integration testing for production systems

---

## Quick Start

### Docker (Recommended)

```bash
# Clone and run
git clone https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
cd nodered-simulator
docker compose up --build
```

**Access:**

- **Node-RED:** http://localhost:1880
- **Web UI:** http://localhost:8000

### Local Development

```bash
# Node-RED
node-red --userDir .

# Web UI (separate terminal)
cd web-ui
composer install && npm install
php artisan migrate
php artisan serve
npm run dev
```

---

## Project Structure

```
nodered-simulator/
├── README.md                 # This file
├── CLAUDE.md                 # AI assistant reference
├── CHANGELOG.md              # Version history
├── docker-compose.yml        # Docker configuration
│
├── flows/                    # Node-RED flow files
│   └── flows.json            # Main simulator flow
│
├── config/                   # Configuration files
│   └── managed_config.json   # Station/device configuration
│
├── functions/                # Node-RED function code (27+ files)
│   ├── command-*.js          # Command handlers
│   ├── simulate-*.js         # Simulation logic
│   └── testing-*.js          # Testing variants
│
├── scripts/                  # Utility scripts
│
├── USER_MANUAL.md            # End-user guide
├── NODERED_GUIDE.md          # Node-RED technical guide
│
├── cctv-simulator/           # CCTV Snapshot Simulator (Python 3.12)
│   ├── *.py                  # Config, image gen, FTP upload, camera threads
│   ├── tests/                # 45 pytest tests
│   └── backgrounds/          # Background images for snapshots
│
├── web-ui/                   # Laravel Web UI (see web-ui/README.md)
│
└── docs/                     # Documentation
    ├── DEPLOYMENT_CHECKLIST.md
    └── specs/                # Technical specifications
```

---

## Documentation

| Document                                                 | Description                                                            |
| -------------------------------------------------------- | ---------------------------------------------------------------------- |
| **[User Manual](USER_MANUAL.md)**                        | Step-by-step guide for creating stations, devices, and deploying       |
| **[Node-RED Guide](NODERED_GUIDE.md)**                   | Technical guide for Node-RED simulator architecture and business logic |
| **[Web UI README](web-ui/README.md)**                    | Web UI technical documentation, API endpoints, testing                 |
| **[REST API Spec](docs/specs/API-SPEC.md)**              | REST API reference — authentication, endpoints, curl examples          |
| **[Deployment Checklist](docs/DEPLOYMENT_CHECKLIST.md)** | Production deployment steps                                            |
| **[Changelog](CHANGELOG.md)**                            | Version history                                                        |

### Command Logic Specifications

| Document                                                                      | Description                     |
| ----------------------------------------------------------------------------- | ------------------------------- |
| [COMMAND-WATER-PUMP-LOGIC.md](docs/specs/COMMAND-WATER-PUMP-LOGIC.md)               | Water pump command behavior         |
| [COMMAND-WATER-GATE-LOGIC.md](docs/specs/COMMAND-WATER-GATE-LOGIC.md)               | Water gate command behavior         |
| [COMMAND-TRASH-SCREEN-LOGIC.md](docs/specs/COMMAND-TRASH-SCREEN-LOGIC.md)           | Trash screen command behavior       |
| [COMMAND-TRASH-CONVEYOR-LOGIC.md](docs/specs/COMMAND-TRASH-CONVEYOR-LOGIC.md)       | Trash conveyor command behavior     |
| [COMMAND-WATER-PROPULSION-LOGIC.md](docs/specs/COMMAND-WATER-PROPULSION-LOGIC.md)   | Water propulsion command behavior   |

---

## Development

### Function Sync Workflow

```bash
# Edit functions/*.js files
npm run sync      # Sync to flows.json
npm run watch     # Auto-sync on changes
```

### Testing

**Node-RED:**

```bash
# Monitor MQTT
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v

# Send test command
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_pump" \
  -m '{"id":"test123","status":"CREATED","serial":"STATION999-001-WATERPUMP","stationCode":"STATION999","measurement":"WATER_PUMP","switch_on":1}'
```

**Web UI:**

```bash
cd web-ui
php artisan test          # PHPUnit (289 tests)
npx playwright test       # Browser tests (30 tests)
```

**CCTV Simulator:**

```bash
cd cctv-simulator
python -m pytest tests/ -v  # Python tests (53 tests)
```

---

## Deployment

### Production URLs

- **Node-RED:** http://mqtt-simulator.rpro.digitalsmart.city:1880
- **Web UI:** https://admin-simulator.rpro.digitalsmart.city

### Kubernetes

```bash
# CI/CD triggers (GitLab)
build-nodered → build-webui → build-cctv-simulator → deploy-nodered → deploy-webui → deploy-cctv-simulator
```

### Volume Structure

```
/mnt/data/
├── nodered/
│   ├── data/          → Node-RED flows
│   └── shared/        → managed_config.json
└── web-ui/
    └── data/          → Laravel storage
```

See [Deployment Checklist](docs/DEPLOYMENT_CHECKLIST.md) for detailed steps.

---

## Component Versions

| Component                  | Version                          |
| -------------------------- | -------------------------------- |
| Web UI                     | v4.32-WATER-PROPULSION-2026-03-12 |
| CCTV Simulator             | v1.2-HTTP-RELOAD-2026-02-20      |
| Command WATER_PUMP         | v4.8-TIMESTAMP-FIX-2025-11-28    |
| Command WATER_GATE         | v4.10-TIMESTAMP-FIX-2025-11-28   |
| Command TRASH_SCREEN       | v1.4-TIMESTAMP-FIX-2025-11-28    |
| Command TRASH_CONVEYOR     | v1.4-TIMESTAMP-FIX-2025-11-28    |
| Command WATER_PROPULSION   | v1.0-WATER-PROPULSION-2026-03-12 |
| Command Registry Helper    | v1.1-TTL-PERSISTENT-2025-11-13   |

---

## License

Internal development tool - Not for public distribution.

**Maintainers:** Development Team @ Digital Smart City
