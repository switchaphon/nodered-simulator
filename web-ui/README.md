# Node-RED Simulator - Web UI

**Version:** v4.31
**Last Updated:** February 20, 2026
**Framework:** Laravel 12 + PHP 8.2

A configuration management interface for the Node-RED Simulator with a terminal-inspired aesthetic.

---

## Quick Start

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+
- SQLite

### Installation

```bash
# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Create database
php artisan migrate

# Build assets
npm run build

# Start development servers
php artisan serve
npm run dev
```

Access at: http://127.0.0.1:8000

---

## Tech Stack

| Layer        | Technology                                      |
| ------------ | ----------------------------------------------- |
| **Backend**  | Laravel 12, PHP 8.2                             |
| **Database** | SQLite                                          |
| **Frontend** | Blade templates, Tailwind CSS v4, Alpine.js 3.x |
| **Build**    | Vite 7.x                                        |
| **Testing**  | PHPUnit 11, Playwright 1.58                     |

---

## Project Structure

```
web-ui/
├── app/
│   ├── Http/Controllers/
│   │   ├── StationController.php    # Station CRUD (web)
│   │   ├── DeviceController.php     # Device CRUD + sensor API (web)
│   │   ├── DeviceTemplateController.php
│   │   ├── DeployController.php     # Export to Node-RED
│   │   ├── SearchController.php     # Global search
│   │   └── Api/V1/                  # REST API controllers
│   │       ├── StationController.php
│   │       ├── DeviceController.php
│   │       ├── DeviceTemplateController.php
│   │       └── DeployController.php
│   ├── Models/
│   │   ├── Station.php
│   │   ├── Device.php
│   │   └── DeviceTemplate.php
│   └── Services/
│       └── CommuIdGenerator.php     # Auto-generate device IDs
├── resources/
│   ├── views/
│   │   ├── stations/                # Station views (index, show, create, edit)
│   │   ├── devices/                 # Device views (index, show, create, edit)
│   │   ├── templates/               # Template views (index, show)
│   │   ├── components/              # Blade components (terminal-card, etc.)
│   │   └── layouts/app.blade.php
│   ├── css/app.css                  # Tailwind CSS
│   └── js/app.js                    # Alpine.js setup
├── database/
│   ├── migrations/
│   ├── factories/                   # Model factories for testing
│   └── seeders/DeviceTemplateSeeder.php
├── tests/
│   ├── Feature/                     # PHPUnit feature tests
│   ├── Unit/                        # PHPUnit unit tests
│   └── Browser/                     # Playwright end-to-end tests
└── playwright.config.js
```

---

## Features

### Station Management

- Create, read, update, delete stations
- Configure: area, runoff, drainage rate, rain-to-rise delay
- Assign MQTT targets (dev-cluster, test-cluster)
- Toggle simulate mode
- Enable/disable stations (disabled stations skipped during simulation)

### Device Management

- Create devices from templates
- Auto-generated Communication ID (CommuID)
- Sensor override and offline toggle
- Position field for water level sensors

### Template Library

- Pre-defined device templates (Water Gate, Water Pump, Sensors, CCTV Snapshot)
- Filter by measurement type and device type
- View sensor configurations
- CCTV_v1 template with auto-generated FTP targets from template defaults

### Deploy to Node-RED

- Export configuration to `managed_config.json`
- Auto-generates concrete FTP targets for CCTV devices from template defaults
- Shared volume configuration for Docker

### Global Search

- Search stations, devices, templates
- Keyboard shortcut: `⌘K` / `Ctrl+K`

---

## Testing

### PHPUnit Tests (289 tests)

```bash
php artisan test
```

**Coverage:**

- Station CRUD operations
- Device CRUD operations
- Sensor API endpoints
- Deploy functionality (including CCTV config passthrough)
- Seed import (including CCTV template/device passthrough)
- CommuIdGenerator service
- REST API (56 tests: auth, station CRUD, device CRUD, templates, deploy)

### Playwright Tests (30 tests)

```bash
npx playwright test
```

**Coverage:**

- Navigation flow
- Station create/edit/delete/view/list
- Device CRUD + index
- Sensor CRUD
- Template browsing
- Theme toggle
- Search modal
- Deploy flow

---

## REST API (v1)

Token-authenticated JSON API for external system integration (CI/CD, scripts).

Full specification: **[API-SPEC.md](../docs/specs/API-SPEC.md)**

**Quick start:**
```bash
php artisan app:create-api-token ci-jenkins
# API Token: 1|a1b2c3d4e5f6...

curl -s -H "Authorization: Bearer 1|a1b2c3d4e5f6..." \
  http://127.0.0.1:8000/api/v1/stations | python3 -m json.tool
```

### REST API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/stations` | List all stations |
| POST | `/api/v1/stations` | Create station |
| GET | `/api/v1/stations/{station_id}` | Show station (UUID) |
| PUT | `/api/v1/stations/{station_id}` | Update station |
| DELETE | `/api/v1/stations/{station_id}` | Delete station + cascade |
| GET | `/api/v1/devices` | List all devices |
| POST | `/api/v1/devices` | Create device |
| GET | `/api/v1/devices/{device_id}` | Show device (UUID) |
| PUT | `/api/v1/devices/{device_id}` | Update device |
| DELETE | `/api/v1/devices/{device_id}` | Delete device |
| GET | `/api/v1/device-templates` | List templates |
| GET | `/api/v1/device-templates/{id}` | Show template |
| POST | `/api/v1/deploy` | Trigger deploy |
| GET | `/api/v1/deploy/export` | Export config JSON |

---

## Web Endpoints

### Stations

| Method | Endpoint         | Description       |
| ------ | ---------------- | ----------------- |
| GET    | `/stations`      | List all stations |
| GET    | `/stations/{id}` | View station      |
| POST   | `/stations`      | Create station    |
| PUT    | `/stations/{id}` | Update station    |
| DELETE | `/stations/{id}` | Delete station    |
| PATCH  | `/stations/{id}/toggle-enabled` | Toggle station enabled/disabled |

### Devices

| Method | Endpoint                     | Description            |
| ------ | ---------------------------- | ---------------------- |
| GET    | `/devices`                   | List all devices       |
| GET    | `/devices/{id}`              | View device            |
| POST   | `/devices`                   | Create device          |
| PUT    | `/devices/{id}`              | Update device          |
| DELETE | `/devices/{id}`              | Delete device          |
| POST   | `/api/sensors/{id}/override` | Override sensor values |
| POST   | `/api/sensors/{id}/reset`    | Reset to defaults      |

### Deploy

| Method | Endpoint  | Description                        |
| ------ | --------- | ---------------------------------- |
| POST   | `/deploy` | Export config and trigger Node-RED |

### Search

| Method | Endpoint                | Description         |
| ------ | ----------------------- | ------------------- |
| GET    | `/api/search?q={query}` | Search all entities |


---

## CLI Commands

### API Token Management

```bash
# Generate a new token
php artisan app:create-api-token {name}

# List all tokens (ID, name, user, created, last used)
php artisan app:list-api-tokens

# Revoke a token by ID
php artisan app:revoke-api-token {id}
```

### Database Seeding

```bash
# Full re-seed (wipes existing data)
php artisan seed:from-files --no-extract --force

# Merge mode (skips existing stations/templates)
php artisan seed:from-files --no-extract --force --merge
```

**Merge Mode Use Case:**
- DB has stations 1-5
- Config has stations 1-10
- After merge: DB has stations 1-10 (1-5 untouched, 6-10 added)

---

## Environment Variables

| Variable           | Description                    | Default                 |
| ------------------ | ------------------------------ | ----------------------- |
| `APP_URL`          | Application URL                | `http://localhost`      |
| `APP_ENV`          | Environment (local/production) | `local`                 |
| `NODERED_API_URL`  | Node-RED API endpoint          | `http://localhost:1880` |
| `SHARED_DATA_PATH` | Path to shared config volume   | `/shared-data`          |

---

## Design System

**Terminal Aesthetic:**

- Monospace font (JetBrains Mono)
- Traffic light dots on cards
- Command-style buttons (`$ create`, `$ search`)
- Dark mode with FOUC prevention

**Blade Components:**

- `<x-terminal-card>` - Card with traffic lights
- `<x-traffic-lights>` - Red/yellow/green dots
- `<x-command-button>` - Terminal-style button
- `<x-filter-pill>` - Toggle filter pill
- `<x-terminal-alert>` - Status alert

---

## Related Documentation

- [User Manual](../USER_MANUAL.md) - End-user guide for CRUD operations
- [REST API Spec](../docs/specs/API-SPEC.md) - REST API reference with curl examples
- [Deployment Checklist](../docs/DEPLOYMENT_CHECKLIST.md) - Production deployment
- [WEB-UI-REQUIREMENTS.md](../docs/specs/WEB-UI-REQUIREMENTS.md) - Requirements specification
