# Changelog - NodeRED Simulator

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

## [4.32.0] - 2026-03-12

### Added

- **Water Propulsion Device Type (Node-RED + web-ui)**
  - New `WATER_PROPULSION` device type with measurement `PROPULSION`
  - Three function files: `simulate-water-propulsion.js`, `testing-water-propulsion.js`, `command-water-propulsion.js`
  - `WATER_PROPULSION_v1` template in DeviceTemplateSeeder, DeviceTemplateFactory (`waterPropulsion()`), and `devices-template.js`
  - Flow routing: PROPULSION rule added to simulate (6→7), testing (6→7), and command (4→5) switch nodes
  - Command handler follows WATER_PUMP pattern (`switch_on` field, same execution modes)
  - Simulation follows MOBILE_PUMP pattern (engine, coolant, RPM, oil pressure, battery, fuel, GPS)
  - 3 new PHPUnit tests in `SeedWaterPropulsionTest.php` (seeder, sensor count, factory state)

### Docs

- **Command Logic Specification (`docs/specs/COMMAND-WATER-PROPULSION-LOGIC.md`)**
  - Full command behavior documentation modelled from COMMAND-WATER-PUMP-LOGIC.md
- Updated CLAUDE.md, README.md, USER_MANUAL.md with WATER_PROPULSION references

---

## [4.31.2] - 2026-02-20

### Fixed

- **Traefik Basic-Auth Intercepting API Bearer Tokens (web-ui / K8s)**
  - Traefik's basic-auth middleware was stripping `Authorization: Bearer` headers → 401 on all API calls
  - Added a separate `IngressRoute` for the `/api/` path prefix that bypasses the basic-auth middleware
  - Web UI routes retain basic-auth protection; API routes use Sanctum token auth exclusively

### Docs

- **API Specification Corrections (`docs/specs/API-SPEC.md` → v1.0.1)**
  - Corrected deploy response `message` string and `logs` field format
  - Added missing `file` field to deploy and export response examples
  - Added `meta` and `device_templates` top-level keys to config output example
  - Fixed `runoff` validation maximum (was listed incorrectly)

---

## [4.31.1] - 2026-02-20

### Fixed

- **SQLite Migration Crash on Existing Databases (web-ui / K8s)**
  - `add_station_code_to_stations_table` migration added a `NOT NULL` column without a default, which SQLite rejects when the table already has rows
  - Pod entered CrashLoopBackOff because `php artisan migrate --force` exits non-zero under `set -e` in the entrypoint
  - Fix: split migration into three steps — add column as `nullable` → backfill value from `station_name` → add unique index
  - New databases are unaffected; existing databases now migrate cleanly

---

## [4.31] - 2026-02-20

### Added

- **REST API for External System Integration (web-ui)**
  - Full CRUD API for stations, devices, and read-only device templates at `/api/v1/*`
  - Laravel Sanctum token authentication — `Authorization: Bearer {token}` on all API routes
  - `ForceJsonResponse` middleware ensures JSON-only responses (no HTML ever)
  - Artisan command `php artisan app:create-api-token {name}` for token generation
  - Deploy trigger via API — `POST /api/v1/deploy` proxies to existing web controller
  - JSON envelope `{"data": ...}` on all responses via API Resources

- **Dual Station Identifier System (web-ui)**
  - New `station_code` field — short lowercase alphanumeric, used as config object key + MQTT prefix
  - `station_id` becomes UUID v4 — cross-platform unique identifier, API lookup key
  - `CommuIdGenerator` now uses `station_code` (uppercased) for commu_id prefix
  - `DeployController` exports config keyed by `station_code`
  - Migration: `add_station_code_to_stations_table` (unique, not nullable)
  - All 8 Blade views updated with `station_code` field

- **API Specification Document**
  - New `docs/specs/API-SPEC.md` — full REST API reference with authentication, endpoints, curl examples, error responses

- **Test Coverage**
  - **PHPUnit:** +56 tests (6 auth + 21 station API + 14 device API + 4 template API + 4 deploy API + 7 station_code rename) → 241 → 289 tests (763 assertions)
  - **Total:** 372 tests GREEN (289 PHPUnit + 53 pytest + 30 Playwright)

### New Files (16)

- `web-ui/app/Http/Controllers/Api/V1/StationController.php` — Station CRUD API
- `web-ui/app/Http/Controllers/Api/V1/DeviceController.php` — Device CRUD API
- `web-ui/app/Http/Controllers/Api/V1/DeviceTemplateController.php` — Template read-only API
- `web-ui/app/Http/Controllers/Api/V1/DeployController.php` — Deploy proxy API
- `web-ui/app/Http/Resources/StationResource.php` — Station JSON transform
- `web-ui/app/Http/Resources/DeviceResource.php` — Device JSON transform
- `web-ui/app/Http/Resources/DeviceTemplateResource.php` — Template JSON transform
- `web-ui/app/Http/Middleware/ForceJsonResponse.php` — Force JSON on API routes
- `web-ui/app/Console/Commands/CreateApiToken.php` — Artisan token generator
- `web-ui/routes/api.php` — API v1 route definitions
- `web-ui/database/migrations/..._create_personal_access_tokens_table.php` — Sanctum tokens table
- `web-ui/database/migrations/..._add_station_code_to_stations_table.php` — station_code column
- `web-ui/tests/Feature/Api/AuthApiTest.php` — 6 auth tests
- `web-ui/tests/Feature/Api/StationApiTest.php` — 21 station API tests
- `web-ui/tests/Feature/Api/DeviceApiTest.php` — 14 device API tests
- `web-ui/tests/Feature/Api/DeployApiTest.php` — 4 deploy + 4 template API tests
- `docs/specs/API-SPEC.md` — REST API specification document

### Technical Details

**API Route Structure:**

```
POST   /api/v1/stations              → Create station
GET    /api/v1/stations              → List all stations
GET    /api/v1/stations/{station_id} → Show station (by UUID)
PUT    /api/v1/stations/{station_id} → Update station
DELETE /api/v1/stations/{station_id} → Delete station + cascade devices

POST   /api/v1/devices               → Create device
GET    /api/v1/devices               → List all devices
GET    /api/v1/devices/{device_id}   → Show device (by UUID)
PUT    /api/v1/devices/{device_id}   → Update device
DELETE /api/v1/devices/{device_id}   → Delete device

GET    /api/v1/device-templates      → List templates
GET    /api/v1/device-templates/{id} → Show template (by template_id string)

POST   /api/v1/deploy                → Trigger deploy
GET    /api/v1/deploy/export         → Export config JSON
```

**Station Identifier Split:**

```
station_code = "teststation001"     → config key, MQTT prefix (TESTSTATION001)
station_id   = "550e8400-e29b-..."  → UUID, API lookup key
```

---

## [4.30.2] - 2026-02-20

### Changed

- **Deploy Modal Sizing (web-ui)**
  - Widened deploy modal from `max-w-2xl` (672px) to `max-w-5xl` (1024px) to accommodate pod log output
  - Increased log area max height from `max-h-96` (384px) to `max-h-[32rem]` (512px)

---

## [4.30.1] - 2026-02-20

### Added

- **CCTV Reload URL Configuration**
  - Added `CCTV_RELOAD_URL` env var to `web-ui-0-app.yml` K8s manifest for intra-cluster HTTP reload
  - Added `CCTV_RELOAD_URL` to `.env.example` for local development reference

---

## [4.30] - 2026-02-20

### Added

- **CCTV HTTP Reload Endpoint (cctv-simulator)**
  - New `reload_server.py` — lightweight HTTP server using stdlib `http.server`, runs on port 8080 in a daemon thread
  - `POST /reload` triggers instant `CameraManager.force_reload()` — eliminates waiting for trigger-file poll interval
  - `GET /health` returns health check response for liveness probing
  - K8s Service `cctv-simulator-0-app` (ClusterIP, port 8080) added for intra-cluster communication
  - K8s manifest updated: added `containerPort: 8080` and Service definition to `cctv-simulator-0-app.yml`

- **Test Coverage**
  - **pytest:** +5 tests (reload server HTTP handling) → 48 → 53 tests

### Changed

- **DeployController (web-ui)**
  - Now POSTs to CCTV HTTP reload endpoint first, writes trigger file as fallback
  - Reduced `sleep()` before pod log retrieval from 3s to 1s (reload is now synchronous)

### Technical Details

**Reload Flow:**

```
DeployController writes managed_config.json
  → POST http://cctv-simulator-0-app:8080/reload
      → CameraManager.force_reload() (instant)
  → Write trigger file (fallback for non-HTTP environments)
  → sleep(1)
  → Fetch pod logs for verification
```

---

## [4.29.2] - 2026-02-20

### Fixed

- **Deploy Log Timing (web-ui)**
  - Added `sleep(3)` before pod log retrieval to allow CCTV reload log entries to propagate before capture
  - Superseded by the HTTP reload endpoint introduced in v4.30

---

## [4.29.1] - 2026-02-20

### Fixed

- **Pod Name Resolution (web-ui)**
  - Fixed 404 errors when fetching pod logs — K8s Deployment pods have random hash suffixes (e.g., `nodered-0-app-7b9f5d6c4-x2k9p`)
  - Added `resolvePodName()` method to `KubernetesLogService` using label selector API (`?labelSelector=app={name}&limit=1`)
  - Updated RBAC Role to include `pods list` permission (previously only `pods/log get`)

---

## [4.29] - 2026-02-20

### Added

- **Deploy Log Retrieval (web-ui)**
  - Deploy modal now shows Step 3: filtered pod logs for verification after each deploy
  - Displays Node-RED config-loaded entries and CCTV Simulator reload entries
  - New env vars: `K8S_NAMESPACE`, `NODERED_POD_NAME`, `CCTV_POD_NAME`

- **KubernetesLogService (web-ui)**
  - New `app/Services/KubernetesLogService.php` — cURL-based service using in-cluster ServiceAccount token for K8s API auth
  - Zero Composer dependencies — uses PHP built-in cURL extension only
  - Fetches pod logs filtered to relevant config-load and reload entries

- **RBAC (Infrastructure)**
  - New `web-ui/web-ui-rbac.yml` — ServiceAccount `web-ui-sa` with minimal permissions
  - Role grants: `pods list`, `pods/log get` — nothing broader
  - K8s manifest updated: `serviceAccountName: web-ui-sa` added to web-ui pod spec

- **CCTV Trigger-File Reload (cctv-simulator)**
  - Replaced 60-second mtime polling with instant trigger-file check every 5 seconds
  - Added `SIGHUP` signal handler for immediate config reload from the OS level
  - New env vars in CCTV K8s manifest for trigger-file path configuration

- **Test Coverage**
  - **PHPUnit:** +8 tests (5 unit — KubernetesLogService, 3 feature — deploy with logs) → 233 → 241 tests
  - **pytest:** +3 tests (trigger-file reload) → 45 → 48 tests
  - **Total:** 319 tests GREEN (241 PHPUnit + 53 pytest + 30 Playwright — after v4.30 pytest additions)

### Technical Details

**In-Cluster Auth Flow:**

```
web-ui pod (web-ui-sa ServiceAccount)
  → GET /api/v1/namespaces/{ns}/pods?labelSelector=app=nodered-0-app
  → GET /api/v1/namespaces/{ns}/pods/{pod}/log
Token source: /var/run/secrets/kubernetes.io/serviceaccount/token
CA bundle:    /var/run/secrets/kubernetes.io/serviceaccount/ca.crt
```

**RBAC Manifest (`web-ui-rbac.yml`):**

```yaml
# ServiceAccount, Role (pods list + pods/log get), RoleBinding
apiVersion: rbac.authorization.k8s.io/v1
kind: Role
rules:
  - apiGroups: [""]
    resources: ["pods"]
    verbs: ["list"]
  - apiGroups: [""]
    resources: ["pods/log"]
    verbs: ["get"]
```

**New Files:**

- `web-ui/app/Services/KubernetesLogService.php`
- `web-ui/web-ui-rbac.yml`

---

## [4.24] - 2026-02-15

### Changed

- **CCTV Image Overlay Redesign (cctv-simulator)**
  - Complete rewrite of image overlay system in `image_generator.py`
  - **New overlay design:** Semi-transparent black bar at bottom of image with RGBA composite
  - **Two-line overlay:** Device name (bold) + device ID + date/time
  - **Font sizing:** Proportional to image width (`width // 40`) for consistent appearance across image sizes
  - **Bold font support:** Extended `get_font()` with `bold: bool = False` parameter for DejaVuSans-Bold
  - **Old overlay:** White/red box at top-left with timestamp only
  - **New overlay:** Professional appearance with device metadata and precise timestamp

- **Background Image Pool (cctv-simulator)**
  - `resolve_background()` now implements background pool feature
  - When `background_image='default'`, scans directory for all `.jpg/.jpeg/.png` files
  - Picks random background via `random.choice()` for varied snapshots
  - Single background file: uses that file directly (backward compatible)
  - Enhances visual variety in generated snapshots

- **Device Name Export (web-ui)**
  - DeployController now exports `device_name` field in device array (line 194)
  - SeedFromExistingConfig imports `device_name` with fallback to `commu_id`
  - Added `device_name` to structural keys exclusion list (not stored in `overrides_json`)

- **Config Integration (cctv-simulator)**
  - Added `device_name: str = ''` field to `CameraConfig` dataclass in `config.py`
  - `merge_template_with_device()` extracts `device_name` from config with fallback to `commu_id`
  - `CameraThread` passes `device_name` and `device_id` kwargs to `create_image()`
  - `_config_changed()` now includes `device_name` comparison for hot-reload detection

### Added

- **Test Coverage**
  - **PHPUnit:** +3 tests (DeployCctvTest, SeedCctvTest) → 163 → 166 tests (433 assertions)
  - **Python pytest:** +6 tests across 4 files → 39 → 45 tests
    - `test_config.py`: +2 tests (device_name merge, fallback)
    - `test_image_generator.py`: +4 tests (metadata overlay, pool behavior)
    - `test_camera.py`: Updated helpers for device_name
  - **Total:** 223 tests GREEN (166 PHPUnit + 45 pytest + 12 Playwright)

### Technical Details

**Image Overlay Example (new design):**

```
┌────────────────────────────────────┐
│                                    │
│        [Background Image]          │
│                                    │
│ ╔════════════════════════════════╗ │
│ ║ Main Drainage Pump #1 (bold)   ║ │ ← Semi-transparent black bar
│ ║ station001-001-pump | 15:30:45 ║ │
│ ╚════════════════════════════════╝ │
└────────────────────────────────────┘
```

**Background Pool Logic:**

```python
# Single file (default.jpg): uses that file
background_image = "default" → /backgrounds/default.jpg

# Multiple files (pool):
background_image = "default" →
  /backgrounds/ contains [bg1.jpg, bg2.jpg, bg3.jpg]
  → random.choice([bg1, bg2, bg3])
```

**API Contract:**

```python
create_image(
    width: int,
    height: int,
    background_name: str = "default",
    device_name: str = "",          # NEW: displayed in overlay
    device_id: str = ""              # NEW: displayed in overlay
) -> Image
```

---


---

## [4.23] - 2026-02-15

### Added

- **Station Enable/Disable Toggle (web-ui)**
  - Added `is_enabled` boolean column to stations (default `true`)
  - `PATCH /stations/{id}/toggle-enabled` endpoint flips the flag
  - Index page: Enabled/Disabled badge per station
  - Show page: toggle button with flash message
  - DeployController exports `"enabled": true/false` per station (disabled stations included, not excluded)
  - SeedFromExistingConfig imports `enabled` key (defaults `true` for backward compat)
  - Node-RED `split-stations-devices-data.js`: skips stations where `enabled === false`
  - cctv-simulator `config.py`: skips stations where `enabled is False`
  - 8 new tests in `ToggleStationTest.php` + 3 deploy tests + 3 cctv-simulator tests

### Fixed

- **DeviceTemplateSeeder - Complete Sensor Lists**
  - Fixed all 7 device templates to include complete sensor data from `managed_config.default.json`
  - **WATER_PUMP_v1**: 1 → 36 sensors
    - Previously: Only `STATUS_PUMP_ON`
    - Now includes: All `TIME_*`, `POWER_*`, `SENSOR_*`, `ERROR_*`, `MODE`, `SELECTOR` fields (36 total)
  - **WATER_GATE_v1**: 1 → 26 sensors
    - Previously: Only `SENSOR_DOOR_LEVEL`
    - Now includes: `VELOCITY`, `FLOW_*`, `STATUS_*`, `ERROR_*`, `GATE_*`, `MODE`, `SELECTOR` fields (26 total)
  - **MOBILE_PUMP_v1**: 1 → 11 sensors
    - Previously: Only `STATUS_PUMP_ON`
    - Now includes: `SENSOR_TEMP_*`, `GPS_*`, `SELECTOR`, `TURN_OFF` fields (11 total)
  - **WATER_LEVEL_SENSOR_v1**: Added missing attributes `position` and `rate_per_hour` to match config
  - **RAINFALL_SENSOR_v1**: Added missing attribute `rate_per_hour` to match config
  - **WATER_QUALITY_SENSOR_v1**: 2 → 5 sensors + FIXED sensor names
    - Previously: Only `SENSOR_PH` and `SENSOR_DO` (incorrect names)
    - Now includes: `SENSOR_WATER_PH`, `SENSOR_WATER_O2`, `SENSOR_WATER_SALINITY`, `SENSOR_WATER_CONDUCTIVITY`, `SENSOR_WATER_TEMPERATURE` (5 total)
    - Corrected sensor names to match config: `SENSOR_PH` → `SENSOR_WATER_PH`, `SENSOR_DO` → `SENSOR_WATER_O2`
  - **CCTV_v1**: No changes (no sensors)

### Changed

- **DeviceTemplateFactory**: Updated all factory states to match seeder changes
  - All factory states now generate full sensor lists
  - Water quality sensor names corrected across all factory methods

- **Test Suite Updates**: Renamed sensor names across 5 test files
  - `SENSOR_PH` → `SENSOR_WATER_PH`
  - `SENSOR_DO` → `SENSOR_WATER_O2`
  - Updated files: `DeployTest.php`, `DeviceTest.php`, `SensorOverrideTest.php`, `SensorOfflineTest.php`, `SeedCctvTest.php`

- **UI Polish**
  - Device show: CCTV split-pane FTP layout (30% chips / divider / 70% config)
  - Device show: station card shows station_code, Dynamic/Static mode, enabled/disabled status
  - Template show: resolve FTP env vars, inline ftp_defaults beside label
  - Terminal-card: `text-white` → `text-foreground` (fixes light theme visibility)

- **Test Count**
  - PHPUnit: 140 → 163 tests (424 assertions)
  - Python pytest: 32 tests (unchanged)
  - Playwright: 12 tests (unchanged)
  - Total: 207 tests GREEN

### Production Deployment Note

After deploying v4.23 to production, run the following command to update existing device templates with complete sensor lists:

```bash
kubectl exec -it deployment/web-ui-0-app -- php artisan db:seed --class=DeviceTemplateSeeder
```

This will update all templates in the production database to include the full sensor lists.

---

## [4.22] - 2026-02-14

### Added

- **Default FTP Configuration for CCTV Devices (web-ui)**
  - Template-level `ftp_defaults` config replaces empty `ftp_targets` array in CCTV_v1 template
  - `ftp_defaults` structure: `host`, `port`, `password`, `remote_path`, `passive_mode` with env var placeholders (`${FTP_HOST}`, `${FTP_PORT}`, `${FTP_PASSWORD}`)
  - Username and remote_path are derived per mqtt_target at deploy time
  - DeployController auto-generates concrete `ftp_targets` array by combining `ftp_defaults` with station `mqtt_targets`
  - FTP username generation: strip `-cluster` suffix from mqtt_target, append `ftp` (e.g., `dev-cluster` → `devftp`)
  - FTP remote_path generation: replace `-` with `_` in mqtt_target, prepend `/` (e.g., `dev-cluster` → `/dev_cluster`)
  - Per-device FTP target overrides still supported (device config takes precedence)
  - Views updated: show page displays generated FTP config, edit page pre-fills from `ftp_defaults`, template page shows `ftp_defaults`

- **Infrastructure**
  - K8s manifest: Added `FTP_HOST`, `FTP_PORT`, `FTP_PASSWORD` environment variables to cctv-simulator deployment
  - CI/CD: Added FTP env vars to `deploy-cctv-simulator` job in `.gitlab-ci.yml`

### Changed

- **cctv-simulator (Python)**
  - Port type handling: Added string-to-int conversion for FTP port when loaded from env vars
  - Config validation: Port must be valid integer after env var resolution

- **Test Coverage**
  - PHPUnit: 111 → 140 tests (370 assertions)
  - Python config tests: 14 → 15 tests
  - Playwright: 12 tests (unchanged)
  - Total: 167 tests GREEN

### Technical Details

**FTP Target Generation Flow:**

```
Template ftp_defaults (blueprint):
  host: "${FTP_HOST}", port: "${FTP_PORT}", password: "${FTP_PASSWORD}"

Station mqtt_targets: ["dev-cluster", "test-cluster"]

DeployController generates per-target ftp_targets:
  → { host:"${FTP_HOST}", port:"${FTP_PORT}", username:"devftp",
      password:"${FTP_PASSWORD}", remote_path:"/dev_cluster" }
  → { host:"${FTP_HOST}", port:"${FTP_PORT}", username:"testftp",
      password:"${FTP_PASSWORD}", remote_path:"/test_cluster" }

cctv-simulator resolves ${VAR} from pod env vars at runtime.
```

**New Test Coverage:**

- FTP_001: Deploy generates ftp_targets from defaults
- FTP_002: Device override takes precedence
- FTP_003: No mqtt_targets → no ftp generated
- FTP_004: Device shows generated FTP from defaults
- FTP_005: Edit prefills from ftp_defaults

---


## [4.20] - 2026-02-13

### Added

- **CCTV Snapshot Simulator (cctv-simulator/)**
  - New Python 3.12 containerized service for generating JPEG snapshots with timestamp overlays
  - Per-camera daemon threads (`CameraThread`) with configurable snapshot intervals
  - FTP upload with retry (3 attempts, 5s delay) using stdlib `ftplib`
  - Config hot-reload via `CameraManager` with nanosecond mtime detection
  - Stale file cleanup (60-minute max age) to prevent disk exhaustion
  - Deep FTP target comparison detects credential changes on reload
  - FTP target validation with `ConfigError` context for helpful error messages
  - Background image support (default + per-camera)
  - Signal handling (SIGTERM/SIGINT) for graceful shutdown

- **CCTV_v1 Device Template (web-ui)**
  - New `CCTV_v1` template in DeviceTemplateSeeder
  - `cctv()` factory state in DeviceTemplateFactory
  - Config keys: `snapshot_interval_minutes`, `ftp_targets`, `background_image`
  - Per-device FTP target overrides supported
  - Added CCTV_v1 to `managed_config.default.json`

- **Config Passthrough Pattern (web-ui)**
  - DeployController: `array_diff_key` exports unknown `config_json` keys for forward-compatibility
  - SeedFromExistingConfig: passthrough for template extra keys and device overrides
  - Structural keys (`template`, `id`, `commu_id`, `offline`) excluded from passthrough
  - Existing templates verified unaffected by regression tests

- **Infrastructure**
  - `docker/cctv-simulator/Dockerfile` — Python 3.12-slim + Pillow + DejaVu fonts
  - `docker-compose.yml` — Added cctv-simulator service
  - `cctv-simulator/cctv-simulator-0-app.yml` — K8s Deployment manifest
  - `.gitlab-ci.yml` — Added `build-cctv-simulator` + `deploy-cctv-simulator` jobs

- **Test Coverage**
  - 8 new PHPUnit tests: DeployCctvTest (4) + SeedCctvTest (4)
  - 32 Python pytest tests: config (11), image_generator (7), ftp_uploader (6), camera (8)

### Changed

- **Test Count**
  - PHPUnit: 102 → 111 tests (265 assertions)
  - Python pytest: 0 → 32 tests (new)
  - Playwright: 12 tests (unchanged)
  - Total: 155 tests GREEN

---

## [4.19] - 2026-02-12

### Fixed

- **Database Persistence (docker/web-ui/entrypoint.sh)**
  - Resolved data loss on pod redeployment in Kubernetes environments
  - Database now stored on shared volume (`/shared-data/database.sqlite`) instead of container filesystem
  - Added symlink creation from app path to shared volume location
  - Fresh deploy: creates DB on shared volume, runs migrations, seeds from managed_config.json
  - Re-deploy: uses existing DB, runs migrations only, skips seeding
  - Manual reset: admin deletes `/mnt/data/nodered/shared/database.sqlite` on host

- **Sensor Display Labels (resources/views/devices/show.blade.php)**
  - Changed Source column labels from lowercase (`override`/`default`) to capitalized (`Overridden`/`Default`)
  - Fixed 3 pre-existing test failures in SensorDisplayTest.php

### Added

- **Bulk Station Import - Merge Mode (app/Console/Commands/SeedFromExistingConfig.php)**
  - Added `--merge` flag to `seed:from-files` command
  - Skips existing stations and templates (by station_id/template_id)
  - Inserts only new stations with their devices
  - Backward compatible: without `--merge`, command wipes all data and re-seeds
  - Usage: `php artisan seed:from-files --no-extract --force --merge`
  - Use case: Add stations 6-10 to existing DB containing stations 1-5 without data loss

- **Test Coverage (tests/Feature/Seed/SeedMergeTest.php)**
  - 8 new PHPUnit tests for merge behavior
  - Tests: skip existing stations, create new stations, skip existing templates, mixed scenarios

### Changed

- **Test Count**
  - PHPUnit: 94 → 102 tests (213 assertions)
  - Playwright: 12 tests (unchanged)
  - Total: 114 tests GREEN

### Technical Details

**Volume Mount Issue (Root Cause):**
- Previous mount: `webui-data` at `/app/storage` (Laravel storage directory)
- Database path: `/var/www/html/database/database.sqlite` (outside mount)
- Result: Database deleted on every container restart

**Solution:**
- Database symlinked to `/shared-data/database.sqlite` (shared volume)
- Entrypoint checks if DB exists before seeding
- Seeding only runs on fresh deployment (empty DB)

**Merge Logic:**
```php
// Inserts only if station_id not found in DB
$station = Station::firstOrCreate(
    ['station_id' => $stationId],
    [...stationData]
);
```

---

## [4.18] - 2026-02-10

### Changed

- **Station Index Page**
  - Removed "deploy new config" button, deploy modal, and associated JavaScript
  - Deploy functionality now exclusively accessible via the global navbar "deploy" button

- **Global Deploy Button (Navbar)**
  - Moved deploy modal and logic from station index to global layout (`app.blade.php`)
  - Deploy button now available on all pages, not just station index
  - Added CSRF meta tag to layout head for secure fetch requests
  - Changed deploy icon from refresh to upload style

- **Device Index Pagination**
  - Changed from `pagination::simple-tailwind` (basic prev/next) to `vendor.pagination.terminal` (numbered pages)
  - Wrapped pagination in `<x-terminal-card>` component for consistent styling with station index

- **Device Template Cards**
  - Added spacer line for templates without a `type` field (non-MEASUREMENT_DEVICE)
  - Ensures uniform card height across all template cards in the grid

---

## [4.17] - 2026-02-09

### Added

- **Comprehensive Documentation**
  - `USER_MANUAL.md` - End-user guide for CRUD operations with step-by-step instructions (~200 lines)
  - `NODERED_GUIDE.md` - Node-RED technical architecture, business logic, command processing (~450 lines)
  - `docs/DEPLOYMENT_CHECKLIST.md` - Production deployment steps with pre/post verification (~120 lines)
  - `docs/specs/WEB-UI-REQUIREMENTS.md` - Added Section 6: UI Design & Styling with design tokens, component patterns, layout specifications (+140 lines)

### Changed

- **README.md Overhaul**
  - Streamlined main README from ~1400 lines to ~170 lines
  - Added documentation reference table linking to USER_MANUAL, NODERED_GUIDE, web-ui/README
  - Removed duplicated content now in dedicated docs
- **web-ui/README.md Complete Rewrite**
  - Replaced default Laravel boilerplate with project-specific documentation (~220 lines)
  - Added: tech stack, project structure, features, API endpoints, environment variables
  - Added: testing guide for PHPUnit (94 tests) and Playwright (12 tests)
  - Added: design system documentation for terminal aesthetic

- **CLAUDE.md Updates**
  - Added documentation reference section
  - Updated version to 4.17

### Verified

- **Phase 4 Integration Testing Complete**
  - All 12 Playwright browser tests passing
  - Station screens verified (index, detail, hover effects, MQTT chips)
  - Device screens verified (card layout, detail 2-column, sensors table)
  - Template screens verified (grid layout, filter dropdowns, search)
  - Global navigation verified (search modal ⌘K, deploy button, theme toggle)

### Documentation

- Updated `CLAUDE.md` to version 4.17
- Updated `CHANGELOG.md` with v4.17 release notes

---

## [4.16] - 2026-02-06 (Evening Update)

### Changed

- **CommuID Format Update**
  - Changed from `NNN-MEASUREMENT` to `STATIONID-NNN-MEASUREMENT` format (e.g., `TESTSTATION001-001-WATERLEVEL`)
  - Updated `CommuIdGenerator::generate()` to include station prefix
  - Updated `CommuIdGenerator::getNextRunningNumber()` to parse new format with LIKE pattern
  - All 17 unit tests in `CommuIdGeneratorTest` updated and passing

- **Device Detail Screen (show.blade.php)**
  - Moved `device_id` from Device Configuration card to subtitle
  - Subtitle format: `{device_id} / {serial}` (UUID / STATIONID-NNN-MEASUREMENT)
  - Removed `device_id` and `commu_id` fields from Device Configuration JSON card
  - Changed grid layout from `lg:grid-cols-2` to `lg:grid-cols-[2fr_3fr]` (narrower device.json, wider sensors.json)
  - Changed table cell padding from `px-4` to `px-3` to fix Actions column overflow
  - Extended Min/Max input field width to `min-w-[70px]` for better visibility in edit mode
  - Added `min-w-0` to right pane wrapper to fix table overflow

- **Device Edit Screen (edit.blade.php) - Complete Rewrite**
  - Breadcrumb: `cd ../StationName/DeviceName` with both parts as clickable links to Station Detail and Device Detail
  - Title/subtitle same style as Device Detail screen
  - Hidden inputs for `station_id`, `device_id`, `commu_id` (not user-editable)
  - Serial number locked by default with toggle button to unlock
  - When editing serial, only `running_no` editable via segmented input: `STATIONID-[textfield]-MEASUREMENT`
  - Alpine.js x-data with computed `commuId` property: `get commuId() { return this.prefix + '-' + this.running + '-' + this.suffix; }`
  - Segmented input: readonly prefix/suffix spans + editable middle input (maxlength 3)

### Added

- **Device Model Accessor**
  - `Device::getSerialAttribute()` - Computes full serial by prepending station prefix to old-format commu_ids
  - Provides backward compatibility for legacy devices with short-format `commu_id` (e.g., `001-WATERLEVEL`)
  - Views use `$device->serial` instead of `$device->commu_id` for consistent display

- **Position Field for WATERLEVEL Devices**
  - Added "position" field with "inside" (default) and "outside" options
  - Displayed as checkbox on both device show and edit screens
  - Checkbox label: `position: outside // default: inside`
  - Only visible when `($device->deviceTemplate->config_json['type'] ?? '') === 'WATER_LEVEL'`
  - Stored in `overrides_json['position']`
  - `DeviceController::update()` handles position in overrides (sets when checked, removes when unchecked)

### Technical Details

**Files Modified:**

- `web-ui/app/Services/CommuIdGenerator.php`
  - `generate()`: Added Station model import, prepends `strtoupper(station_id)` to produce `STATIONID-NNN-MEASUREMENT`
  - `getNextRunningNumber()`: Accepts `$stationPrefix` param, uses LIKE pattern `$stationPrefix . '-%-' . $measurementKey`

- `web-ui/app/Models/Device.php`
  - Added `getSerialAttribute()`: Returns `{STATION_PREFIX}-{commu_id}` if commu_id doesn't already start with prefix

- `web-ui/app/Http/Controllers/DeviceController.php`
  - `update()`: Added position handling — sets `overrides['position'] = 'outside'` if checkbox checked, removes if unchecked

- `web-ui/resources/views/devices/show.blade.php`
  - Subtitle: `{{ $device->device_id }} / {{ $device->serial }}`
  - Removed device_id/commu_id from JSON card
  - Grid: `lg:grid-cols-[2fr_3fr]`
  - Inputs: `min-w-[70px]`
  - Cells: `px-3`
  - Added position display for WATERLEVEL devices in JSON card

- `web-ui/resources/views/devices/edit.blade.php`
  - Complete rewrite with Alpine.js
  - Breadcrumb: `cd ../{{ station_name }}/{{ device_name }}` with links
  - Serial toggle: `x-on:click="editSerial = !editSerial"`
  - Segmented input: `<span>PREFIX-</span><input x-model="running"><span>-SUFFIX</span>`
  - Position checkbox for WATERLEVEL devices

- `web-ui/tests/Unit/Services/CommuIdGeneratorTest.php`
  - All 17 tests updated: explicit `station_id` in factory creates, assertions updated for new format
  - Example: `'STATION001-001-WATERPUMP'` instead of `'001-WATERPUMP'`

- `web-ui/tests/Feature/Sensor/SensorDisplayTest.php`
  - Updated assertion: `assertSee('Initial')` (column header changed from "Initial Value")

- `docs/specs/WEB-UI-REQUIREMENTS.md`
  - Updated REQ-CID-001 examples with new format
  - Updated REQ-CID-007: Serial number IS the communication ID (not separate composition)
  - Added REQ-DEV-021: Position field specification for WATERLEVEL devices

**Test Results:**

- 94 PHPUnit tests pass (182 assertions)
- 12 Playwright browser tests pass
- Total: 106 tests GREEN
- Browser-verified: position checkbox save/load works end-to-end
- Browser-verified: serial number toggle edit works

---

## [4.15] - 2026-02-06

### Added

- **Web UI Terminal Aesthetic**
  - Terminal-inspired UI redesign across all 11 Blade views (skillsmp.com-inspired)
  - HSL-based semantic design tokens via Tailwind CSS v4 (`--color-bg-primary`, `--color-accent-orange`, etc.)
  - 5 reusable Blade components: `terminal-card`, `traffic-lights`, `command-button`, `filter-pill`, `terminal-alert`
  - Dark mode with FOUC prevention (inline `<script>` before `@vite()`)
  - Card hover dark glow, custom dark scrollbar styling
  - `:focus-visible` accessibility rings with accent-orange outline

- **Alpine.js Integration**
  - Alpine.js 3.x + @alpinejs/focus for interactive components
  - Replaced 221 lines of vanilla JavaScript
  - Theme toggle, global search modal (Cmd+K), mobile menu, flash message auto-dismiss

- **JetBrains Mono Font**
  - Self-hosted woff2 (400 + 600 weights, 182KB total)
  - No external DNS dependencies

- **TDD Foundation (94 PHPUnit Tests)**
  - 3 model factories: StationFactory, DeviceFactory, DeviceTemplateFactory (6 states)
  - DeviceTemplateSeeder for consistent test data
  - CommuIdGenerator service (`app/Services/CommuIdGenerator.php`)
  - Station CRUD tests (create, read, update, delete, validation)
  - Device CRUD tests (create with auto commu_id, template association)
  - Sensor API tests (update, reset, toggle offline, situations CRUD)
  - Deploy tests (export, reload)
  - Unit tests for models and services

- **Playwright Browser Tests (12 Tests)**
  - `station.spec.js`: Station index, create form, create + flash, show page
  - `device.spec.js`: Device create with pre-selected station, templates page
  - `navigation.spec.js`: Homepage redirect, navbar, dark mode toggle, Cmd+K search, nav links, footer
  - Playwright config: Chromium headless, auto-starts `php artisan serve --port=8001`

### Changed

- **Web UI Assets**
  - `resources/css/app.css`: Added design tokens, scrollbar styles, focus-visible, card hover effects
  - `resources/js/app.js`: Alpine.js setup with theme manager and search modal
  - Build output: CSS 40.9KB (7.5KB gzip), JS 97.5KB (35.6KB gzip)

### Technical Details

**Test Suite:**

- 94 PHPUnit tests (181 assertions) - SQLite in-memory
- 12 Playwright browser tests - Chromium headless
- Total: 106 tests GREEN

**Blade Components:**

- `terminal-card`: Card container with traffic-light header dots
- `traffic-lights`: Red/yellow/green dot decoration
- `command-button`: Terminal-styled action button (`> command_`)
- `filter-pill`: Clickable filter tag with active state
- `terminal-alert`: Flash message with auto-dismiss

**Build Output:**

- CSS: 40.93 kB (7.49 kB gzip)
- JS: 97.45 kB (35.58 kB gzip)
- Fonts: 182 kB woff2 (self-hosted)

---

## [4.14] - 2026-02-05

### Fixed

- **Kubernetes Deployment Issues**
  - Fixed "Could not resolve host: nodered" error in web-ui pod
    - Added `NODERED_API_URL=http://nodered-0-app:1880` environment variable to web-ui deployment
    - Web-ui now correctly resolves the Node-RED Kubernetes service name
  - Fixed empty flows display in Node-RED
    - Added shared-data volume mount (`/mnt/data/nodered/shared`) to both pods
    - Node-RED and Web-UI now share `managed_config.json` via common volume
  - Fixed "Permission denied" error when deploying config from web-ui
    - Added initContainer to Node-RED deployment that sets `chmod 777 /shared-data`
    - Ensures www-data user (web-ui) can write to shared volume

### Changed

- **Kubernetes Manifests**
  - `nodered/nodered-0-app.yml`:
    - Added initContainer `fix-permissions` for shared volume permissions
    - Added `shared-data` volume mount pointing to `/mnt/data/nodered/shared`
  - `web-ui/web-ui-0-app.yml`:
    - Added `NODERED_API_URL` and `TZ` environment variables
    - Added `shared-data` volume mount pointing to `/mnt/data/nodered/shared`
    - Changed data volume path from `/mnt/data/web-ui/storage` to `/mnt/data/web-ui/data`

- **CI/CD Pipeline**
  - `.gitlab-ci.yml`:
    - Updated `deploy-webui` job to create shared directory with proper permissions
    - Updated `deploy-nodered` job to create shared directory with proper permissions
    - Changed `WEBUI_DATA_DIR` from `/mnt/data/web-ui/storage` to `/mnt/data/web-ui/data`

### Documentation

- Updated `CLAUDE.md` with Kubernetes deployment section
- Updated `README.md` with Kubernetes deployment instructions and troubleshooting
- Added production URLs to documentation

### Technical Details

**Volume Structure (Production):**

```
/mnt/data/
├── nodered/
│   ├── data/          → Node-RED /data
│   └── shared/        → Shared /shared-data (both pods)
└── web-ui/
    └── data/          → Web-UI /app/storage
```

**Service Communication:**

- Web-UI → Node-RED: `http://nodered-0-app:1880` (Kubernetes service DNS)
- External → Node-RED: `http://mqtt-simulator.rpro.digitalsmart.city:1880`
- External → Web-UI: `https://admin-simulator.rpro.digitalsmart.city`

---

## [4.13] - 2026-01-30

### Fixed

- **Local Environment Station Configuration**
  - Resolved issue where stations failed to load when running Node-RED locally
  - Updated `functions/stations-configuration.js` to search for `config/managed_config.json` in local project directory
  - Removed duplicate `flows/settings.js` which caused configuration conflicts

---

## [4.12] - 2026-01-25

### Added

- **Docker Containerization**
  - Complete Docker support with `docker-compose.yml`
  - Services: `nodered` (Simulator) and `webui` (Laravel Controller)
  - Shared volume `shared-data` for runtime configuration exchange
  - Production-ready container builds for both services

- **Deployment Infrastructure**
  - New API config reload: `POST /deploy/reload` triggers Node-RED to re-read configuration
  - Runtime configuration loading: Node-RED reads `managed_config.json` directly from shared volume
  - Eliminated static JS file generation for configurations - simpler and more robust

### Documentation

- Updated `README.md` with Docker instructions and UI roadmap

---

## [4.10 / 4.8 / 1.4] - 2025-11-28

### Fixed

- **Timestamp Bug in All Command Handlers**
  - Fixed `timestamp` field in ACK messages to reflect actual send time instead of schedule time
  - Previously, timestamps were captured when `sendAck()` was called (schedule time)
  - Now timestamps are captured when messages are actually sent via MQTT
  - Impacts all delayed ACKs (KEEPALIVE, INITIATED, ACKNOWLEDGE, final statuses)

  **Example Fix:**
  - **Before:** KEEPALIVE at t+0s: `timestamp: 1764305915520`, INITIATED at t+6s: `timestamp: 1764305915521` (only 1ms difference!)
  - **After:** KEEPALIVE at t+0s: `timestamp: 1764305915520`, INITIATED at t+6s: `timestamp: 1764305921520` (correct 6000ms difference)

### Changed

- **Command WATER_GATE**
  - Version: v4.9-ABORT-ENHANCED-2025-11-28 → v4.10-TIMESTAMP-FIX-2025-11-28
  - Lines 94-183: Refactored `sendAck()` to use factory pattern for ACK object creation
  - Flow context values (sensor_door_level, status_fully_open, status_fully_close) now read at send time
  - Line 227: Fixed FIFO error ACK timestamp (inline error)

- **Command WATER_PUMP**
  - Version: v4.7-FIFO-RACE-FIX-2025-11-23 → v4.8-TIMESTAMP-FIX-2025-11-28
  - Lines 26-79: Refactored `sendAck()` to use factory pattern for ACK object creation
  - Line 210: Fixed FIFO error ACK timestamp (inline error)

- **Command TRASH_SCREEN**
  - Version: v1.3-FIFO-RACE-FIX-2025-11-23 → v1.4-TIMESTAMP-FIX-2025-11-28
  - Lines 31-84: Refactored `sendAck()` to use factory pattern for ACK object creation
  - Line 211: Fixed FIFO error ACK timestamp (inline error)

- **Command TRASH_CONVEYOR**
  - Version: v1.3-FIFO-RACE-FIX-2025-11-23 → v1.4-TIMESTAMP-FIX-2025-11-28
  - Lines 31-84: Refactored `sendAck()` to use factory pattern for ACK object creation
  - Line 211: Fixed FIFO error ACK timestamp (inline error)

### Technical Details

**Implementation Pattern:**

```javascript
// BEFORE (timestamp at schedule time):
function sendAck(status, delayMs, execId) {
  const ack = {
    timestamp: Date.now(), // ❌ Set when function called
    // ... other fields
  };
  setTimeout(() => {
    node.send([ackMsg, null]); // Sent later
  }, delayMs);
}

// AFTER (timestamp at send time):
function sendAck(status, delayMs, execId) {
  const createAck = () => ({
    timestamp: Date.now(), // ✓ Set when message sent
    // ... other fields
  });
  setTimeout(() => {
    const ack = createAck(); // ✓ Create at send time
    const ackMsg = { payload: ack };
    node.send([ackMsg, null]);
  }, delayMs);
}
```

**Flow Context Timing (WATER_GATE only):**

- Gate sensor values (door_level, fully_open, fully_close) now read inside setTimeout
- Ensures ACK reflects actual gate position when message sent, not when scheduled
- Critical for ACKNOWLEDGE loop progression tracking

**Backward Compatibility:**

- ✓ Fully backward compatible
- No changes to message structure or command processing logic
- Applications reading `timestamp` field now receive accurate values
- No impact on existing test suites

**Root Cause:**

- JavaScript closures captured ACK object reference at schedule time
- `Date.now()` executed during `sendAck()` initialization
- Delayed messages (setTimeout) sent with stale timestamps
- Applications unable to track actual message delivery times

**Benefits:**

- Accurate message timing for application-side logging
- Enables proper latency measurement
- Correct temporal ordering in MQTT message streams
- Debugging improvements for timing-sensitive scenarios

---

## [4.5.1] - 2025-11-22

### Fixed

- **Command WATER_GATE - Abort Feature Race Conditions**
  - Fixed registry completion tracking to mark commands complete immediately, not after setTimeout delay
  - Added early ABORT detection in ACKNOWLEDGE loop before scheduling timers
  - Fixed ABORT handler to properly check registry and exclude itself from active command search
  - Resolved race condition where ABORT could mark main command as complete before final status sent
  - Fixed timing issue where ABORT sent before main command registry completion could fail incorrectly

### Added

- **Test Infrastructure Improvements**
  - New comprehensive abort test suite (`scripts/test-abort-feature.sh`)
  - Event-driven test waits instead of hard-coded sleep delays
  - Real-time MQTT message monitoring with timeout protection
  - Diagnostic output for test debugging
  - Five complete test scenarios:
    - Test A: Successful Abort During Movement
    - Test B: Abort Failed (Gate Idle)
    - Test C: Abort Too Late (Command Completed)
    - Test D: Concurrent Commands (FIFO behavior)
    - Test E: Duplicate Commands (Same ID rejection)

### Changed

- **Command WATER_GATE**
  - Version: v4.3-DUPLICATE-PREVENTION-2025-11-13 → v4.5-ABORT-RACE-FIX-2025-11-22
  - Line 131-150: Moved `completeRegistry()` call to execute immediately after final status determination
  - Line 516-837: Enhanced ABORT handler with registry-aware active command detection
  - Line 7: Updated DEBUG flag and version constant
  - Improved error messages in ABORT handler for better diagnostics

### Technical Details

**Race Condition Fix:**

```javascript
// BEFORE (Race condition):
setTimeout(() => {
    completeRegistry(...);  // Executed after delay
}, delay);

// AFTER (Immediate completion):
completeRegistry(...);      // Execute immediately
setTimeout(() => {
    sendAck(...);           // Only ACK delayed
}, delay);
```

**Early ABORT Detection:**

- ACKNOWLEDGE loop now checks for ABORT mode before scheduling next timer
- Prevents unnecessary timer creation when command already aborted
- Reduces timing-dependent race conditions

**ABORT Handler Improvements:**

- Registry completion check before searching for active commands
- Excludes ABORT command itself from active command search
- Better error messages distinguish between "no active command" vs "already completed"

**Test Results:**

- All 5 test scenarios passing consistently
- Total runtime: ~60 seconds for complete test suite
- Zero timing-dependent failures
- Clean MQTT message flow validation

---

## [4.5.0] - 2025-11-13

### Added

- **Duplicate Command Prevention System**
  - New `command-registry-helper.js` (v1.1-TTL-PERSISTENT-2025-11-13)
    - Three global functions: `cmd_isCommandProcessed()`, `cmd_addCommandRegistry()`, `cmd_completeCommandRegistry()`
    - Prevents concurrent duplicate commands (same command sent twice while processing)
    - Prevents MQTT retained message re-processing after Node-RED restart
    - 7-day TTL (Time-To-Live) for completed commands
    - Persistent storage across Node-RED restarts (stored in flow context)
    - Silent duplicate rejection (no ACK sent to prevent application confusion)
    - Graceful degradation if registry functions not available (zero breaking changes)

  - New `command-registry-cleanup.js` (v1.0-TTL-CLEANUP-2025-11-13)
    - Periodic cleanup of expired commands (older than 7 days)
    - Triggered daily via inject node (recommended: midnight)
    - Provides statistics: cleaned count, in-progress count, completed count, devices count
    - Configurable TTL parameter (default: 7 days)

  - New `scripts/merge-flows.py`
    - Python utility to merge registry nodes into existing flows
    - Handles tab ID updates to match target flow
    - Fixes wiring connections between nodes
    - Updates group assignments
    - Expands group height to accommodate new nodes

### Changed

- **Command Handlers - Duplicate Prevention Integration**
  - `command-water-pump.js`: v4.5-EXPLICIT-ERROR2-MODE-2025-11-05 → v4.6-DUPLICATE-PREVENTION-2025-11-13
    - Added duplicate detection check at command start (lines ~180-193)
    - Added command registry tracking on entry
    - Added completion marking in sendAck() helper for final statuses

  - `command-water-gate.js`: v4.2-AUTO-TRIGGER-2025-10-31 → v4.3-DUPLICATE-PREVENTION-2025-11-13
    - Integrated duplicate prevention using same pattern as WATER_PUMP
    - All commands now tracked in registry before processing
    - Completion marked after final acknowledgment sent

  - `command-trash-screen.js`: v1.1-EXPLICIT-ERROR2-MODE-2025-11-05 → v1.2-DUPLICATE-PREVENTION-2025-11-13
    - Added duplicate prevention logic
    - Consistent integration pattern across all device types

  - `command-trash-conveyor.js`: v1.1-EXPLICIT-ERROR2-MODE-2025-11-05 → v1.2-DUPLICATE-PREVENTION-2025-11-13
    - Added duplicate prevention logic
    - Maintains backward compatibility

- **Configuration Updates**
  - `function-mapping.json`: Added entries for new registry nodes
    - `command-registry-helper.js` → Node ID: a576d44e5de621e4
    - `command-registry-cleanup.js` → Node ID: fae20ec92f6ee980
  - `stations-configuration.js`: Updated node ID (342eaa418db1a479 → 44d26d0dbda7c4ab)
  - `devices-template.js`: Updated node ID (47db918f1534ce44 → 65f22e361dceef07)

- **Global Utilities**
  - `global-utilities-function.js`: Added version tracking (v1.0-SIMULATION-HELPERS-2025-11-18)
  - Added global version registration for observability

### Documentation

- Updated `README.md` to version 4.5.0
  - Added comprehensive "What's New in v4.5" section
  - Updated all component versions
  - Duplicate Prevention section already present (lines 873-1080)
- Updated `CLAUDE.md` to version 4.5.0
  - Added "Duplicate Command Prevention" subsection in Command Processing Logic
  - Updated Recent Changes with v4.5.0 entry
  - Updated all component versions in Version Information section
- Updated `CHANGELOG.md` with v4.5.0 release notes

### Technical Details

**Registry Data Structure:**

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

**Memory Usage Estimate:**

- ~200 bytes per command entry
- 1000 commands/day × 7 days = ~1.4 MB (negligible for modern systems)
- Automatic cleanup prevents unbounded growth

**Design Decisions:**

- Silent rejection (no ACK) prevents duplicate acknowledgments
- 7-day TTL balances memory usage with MQTT retained message protection
- Optional integration (graceful degradation) ensures zero breaking changes
- Persistent storage survives Node-RED restarts

---

## [4.4.1] - 2025-11-12

### Fixed

- **Web UI Deploy Controller**
  - Fixed deployment script path in `DeployController.php` (line 92)
  - Corrected path from `sync-functions.js` to `scripts/sync-functions.js`
  - Ensures proper execution of function synchronization during deployment from Web UI

### Changed

- **Configuration Management**
  - Updated station configuration from "station888" to "teststation001"
  - Reformatted station configuration JSON structure for improved readability
  - Updated device template definitions with corrected measurement units:
    - `GATE_WIDTH`: Changed from 200 (cm) to 2 (m)
    - `GATE_HEIGHT`: Changed from 500 (cm) to 5 (m)
    - `GATE_SILL_ELEVATION`: Maintained at 0
  - Removed TRASH_SCREEN_v1 template from `devices-template.js` (moved to `managed_config.json`)

### Added

- **Configuration Export**
  - Generated `managed_config.json` from Laravel Web UI deployment feature
  - Contains complete station and device template definitions
  - Exported timestamp: 2025-11-11 at 17:05:07+07:00
  - Includes device templates: WATER_GATE, WATER_PUMP, MOBILE_PUMP, and various sensor types
  - Contains complete "teststation001" configuration with 8 devices:
    - 2x Water Level Sensors (inside/outside positions)
    - 1x Rainfall Sensor
    - 1x Water Quality Sensor
    - 1x Water Gate
    - 1x Water Pump
    - 1x Mobile Pump
  - Follows standard configuration format with device templates and station devices

### Database

- Updated SQLite database (`web-ui/database/database.sqlite`) with new station configurations

### Documentation

- Updated `CLAUDE.md` to version 4.4.1
- Updated `CHANGELOG.md` with v4.4.1 release notes

---

## [4.3.0] - 2025-11-03

### Fixed

- **Function Mapping Corrections**
  - Fixed group IDs in `function-mapping.json` for TRASH_SCREEN and TRASH_CONVEYOR functions
  - Corrected simulate-trash-screen.js: group `0d9b6b916e3f127c` → `a6d6bcba881f179b`
  - Corrected simulate-trash-conveyor.js: group `0d9b6b916e3f127c` → `a6d6bcba881f179b`
  - Corrected testing-trash-screen.js: group `a6d6bcba881f179b` → `0d9b6b916e3f127c`
  - Corrected testing-trash-conveyor.js: group `a6d6bcba881f179b` → `0d9b6b916e3f127c`
  - Removed orphaned `parse-command.js` entry (node not found in flows.json)
  - Added missing entries for command-trash-screen.js and command-trash-conveyor.js
  - Alphabetized all entries for better maintainability

### Documentation

- **Enhanced README.md**
  - Added comprehensive "Function Code Sync Flow" diagram showing npm run sync workflow
  - Documented the relationship between function files, function-mapping.json, and flows.json
  - Added group organization reference for Node-RED UI groups
  - Updated MQTT topics to include trash_screen and trash_conveyor
  - Added Waste Management device types section (Trash Screen, Trash Conveyor)
  - Updated component versions to include TRASH_SCREEN and TRASH_CONVEYOR

- **Consolidated Testing Documentation**
  - Created comprehensive `TESTING.md` combining all testing guides
  - Merged content from `MANUAL_TEST_PROCEDURE.md`, `QUICK_TEST_GUIDE.md`, `TEST_CASES_WATER_PUMP.md`, and `TEST_RESULTS_TEMPLATE.md`
  - Added quick reference commands for all test scenarios
  - Included hyperlinks to command logic documentation

- **Removed Obsolete Documentation**
  - Deleted `01-README.md` (consolidated into `README.md`)
  - Deleted multiple testing guides (merged into `TESTING.md`)
  - Deleted obsolete guides: `HOW_TO_SET_FLOW_CONTEXT.md`, `MACHINE_NOT_FOUND_FEATURE.md`, `QUICK_START_SCREENSHOT_GUIDE.md`, `SETUP_TEST_USING_FUNCTION_NODE.md`, `STATION_FILTERING_GUIDE.md`, `SUMMARY.md`

---

## [4.2.0] - 2025-10-31

### Added - Command WATER_GATE v4.2

**Version:** v4.2-AUTO-TRIGGER-2025-10-31

#### Complete ERROR Mode Suite

- **ERROR1** - Error before INITIATED phase
  - Sequence: KEEPALIVE → KEEPALIVE → ERROR (at 9s)
  - No INITIATED message
  - No state changes

- **ERROR2** - Error after INITIATED, before ACKNOWLEDGE loop
  - Sequence: KEEPALIVE → KEEPALIVE → INITIATED → ERROR (at 12s)
  - No ACKNOWLEDGE loop
  - No gate movement

- **ERROR3** - Error during ACKNOWLEDGE loop
  - Sequence: KEEPALIVE → KEEPALIVE → INITIATED → ACKNOWLEDGE → ERROR
  - Partial gate movement (1-3 ACKNOWLEDGE messages)
  - Gate stops at partial position

#### Auto-Trigger Feature

- **Automatic gate movement on target change**
  - Monitors `{ctxPrefix}_SENSOR_TARGET_DOOR_LEVEL` changes
  - Automatically initiates ACKNOWLEDGE loop when target differs from current position
  - No explicit command required after initial setup
  - Useful for continuous gate position tracking

#### Enhanced Validation

- **Multi-checkpoint validation** at:
  1. **Pre-INITIATED checkpoint** - Validates before entering main flow
  2. **ACKNOWLEDGE loop start** - Validates before starting movement
  3. **Each loop iteration** - Validates MODE and ERROR state per ACKNOWLEDGE

- **Comprehensive mode handling:**
  - TIMEOUT1, TIMEOUT2, TIMEOUT3 (at different checkpoints)
  - INTERRUPT1, INTERRUPT2, INTERRUPT3 (abort at different stages)
  - DISCARDED (immediate rejection)

#### Improved Debugging

- `_debug_execution_id` in all acknowledgment messages
- Detailed logging at each validation checkpoint
- Clear execution path tracking through debug logs

**File:** `functions/command-water-gate.js`

---

## [4.1.0] - 2025-10-29

### Added - Command WATER_GATE v4.1

**Version:** v4.1-ACKNOWLEDGE-LOOP-2025-10-29

#### ACKNOWLEDGE Loop Implementation

- **Progressive gate movement simulation**
  - Simulates realistic gate movement from current to target position
  - Movement increments: 5cm per ACKNOWLEDGE message
  - 3-second interval between ACKNOWLEDGE messages
  - Continues until gate reaches target position

#### Example Timeline (50cm → 75cm)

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

#### Multi-Checkpoint Validation

- **Pre-execution validation:**
  - Station configuration check
  - Device existence verification
  - Command status validation

- **Runtime validation:**
  - MODE check before INITIATED
  - MODE check before ACKNOWLEDGE loop
  - MODE check at each ACKNOWLEDGE iteration

#### State Management

- **Enhanced flow context variables:**
  - `{ctxPrefix}_SENSOR_DOOR_LEVEL` - Current position
  - `{ctxPrefix}_SENSOR_TARGET_DOOR_LEVEL` - Target position
  - `{ctxPrefix}_STATUS_GATE_ON` - Movement status (0/1/2)
  - `{ctxPrefix}_STATUS_FULLY_OPEN` - Fully open indicator
  - `{ctxPrefix}_STATUS_FULLY_CLOSE` - Fully closed indicator
  - `{ctxPrefix}_GATE_HEIGHT` - Maximum gate height

**File:** `functions/command-water-gate.js`

---

## [4.0.1] - 2025-10-29

### Added - Command WATER_PUMP v4.4

**Version:** v4.4-ERROR-TIMEOUT-MODES-2025-10-29

#### Enhanced Error Modes

- **ERROR1** - Error before INITIATED phase
  - Sequence: KEEPALIVE → KEEPALIVE → ERROR (at 9s)
  - No INITIATED message
  - No data_stream publication
  - Pump remains OFF

- **ERROR2** - Error after INITIATED phase
  - Sequence: KEEPALIVE → KEEPALIVE → INITIATED → KEEPALIVE → data_stream → ERROR (at 18s)
  - Includes data_stream publication (before ERROR)
  - Pump remains OFF
  - Full execution flow until final status

#### Enhanced Timeout Modes

- **TIMEOUT1** - Timeout before INITIATED phase
  - Sequence: KEEPALIVE → KEEPALIVE → TIMEOUT (at 9s)
  - Similar to ERROR1 but different status
  - No INITIATED message

- **TIMEOUT2** - Timeout after INITIATED phase
  - Sequence: KEEPALIVE → KEEPALIVE → INITIATED → KEEPALIVE → TIMEOUT (at 18s)
  - No data_stream publication (unlike ERROR2)
  - Aborts before state change

#### Timing Improvements

- **Refined execution sequence:**
  1. Phase 1: Random 1-3 KEEPALIVE messages (3s intervals)
  2. INITIATED: After Phase 1 + 3s
  3. Phase 2: Random 1-3 KEEPALIVE messages (3s intervals)
  4. **data_stream**: Phase2End + 1s (for NORMAL and ERROR2 only)
  5. **Final status**: Phase2End + 3s

#### Mode Coverage

Complete mode matrix:

- ✅ NORMAL (SUCCESS path with error=0)
- ✅ NORMAL (ERROR path with error=1)
- ✅ ERROR1 (before INITIATED)
- ✅ ERROR2 (after INITIATED, with data_stream)
- ✅ TIMEOUT1 (before INITIATED)
- ✅ TIMEOUT2 (after INITIATED, no data_stream)
- ✅ INTERRUPT1 (early abort)
- ✅ INTERRUPT2 (late abort)
- ✅ DISCARDED (immediate rejection)

**File:** `functions/command-water-pump.js`

---

## [4.0.0] - 2025-10-27

### Added

- **Comprehensive Documentation**
  - Created `COMMAND-WATER-PUMP-LOGIC.md` - Complete logic documentation with all modes
  - Created `COMMAND-WATER-GATE-LOGIC.md` - Water gate command logic reference
  - Created `MANUAL_TEST_PROCEDURE.md` - Step-by-step testing guide
  - Created `QUICK_TEST_GUIDE.md` - Quick reference for common tests
  - Created `TEST_CASES_WATER_PUMP.md` - Complete test case library
  - Created `TEST_RESULTS_TEMPLATE.md` - Standardized test result format

- **Simulator Functions**
  - Added/documented all simulator function files:
    - `simulate-water-level.js`
    - `simulate-rainfall.js`
    - `simulate-water-pump.js`
    - `simulate-water-gate.js`
    - `simulate-mobile-pump.js`
    - `simulate-water-quality.js`
  - Added corresponding testing functions:
    - `testing-water-level.js`
    - `testing-rainfall.js`
    - `testing-water-pump.js`
    - `testing-water-gate.js`
    - `testing-mobile-pump.js`
    - `testing-water-quality.js`

### Changed

- **Updated flow.json**
  - Synchronized with latest function code
  - Updated all function nodes with new implementations

---

## [3.0.0] - 2025-10-27 (Earlier same day)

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

---

## [2.0.0] - 2024-10-24 - Major Debugging Session & Code Improvements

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
   const assignedStations = ["STATION001", "STATION002"];
   if (!assignedStations.includes(msg.payload.stationCode.toUpperCase())) {
     return null; // Ignore commands for other stations
   }
   ```

2. **Add return null After Mode Checks**

   ```javascript
   if (mode === "DISCARDED" || mode === "INTERRUPT") {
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

_Problem solved through systematic debugging and collaboration!_

---

## [1.0.0] - 2025-06-20 - Initial Commit

### Added

- Initial project structure
- Basic Node-RED flow configuration
- Core simulation functions
- MQTT integration setup

---

## Version Summary

| Version | Date       | Key Features                                                                    |
| ------- | ---------- | ------------------------------------------------------------------------------- |
| 4.24    | 2026-02-15 | CCTV overlay redesign: device metadata, background pool, proportional fonts     |
| 4.23    | 2026-02-15 | Station enable/disable toggle, full template sensors, UI polish                |
| 4.22    | 2026-02-14 | Default FTP Configuration: ftp_defaults, auto-generated FTP targets for CCTV    |
| 4.20    | 2026-02-13 | CCTV Snapshot Simulator, CCTV_v1 template, config passthrough pattern            |
| 4.19    | 2026-02-12 | Database persistence fix, bulk station import --merge, sensor display labels     |
| 4.18    | 2026-02-10 | Global deploy button, device pagination, template card height consistency       |
| 4.17    | 2026-02-09 | Documentation overhaul - USER_MANUAL, NODERED_GUIDE, DEPLOYMENT_CHECKLIST       |
| 4.16    | 2026-02-06 | Device mgmt UX, CommuID format (STATIONID-NNN-MEASUREMENT), position field      |
| 4.15    | 2026-02-06 | Web UI terminal aesthetic, TDD suite (94 PHPUnit + 12 Playwright = 106 tests)   |
| 4.14    | 2026-02-05 | Kubernetes deployment fixes: shared volume, service DNS, permissions            |
| 4.13    | 2026-01-30 | Local environment station configuration fix                                     |
| 4.12    | 2026-01-25 | Docker containerization, deployment infrastructure                              |
| 4.5.1   | 2025-11-22 | WATER_GATE: Abort feature race condition fixes, comprehensive test suite        |
| 4.5.0   | 2025-11-13 | Duplicate command prevention system                                             |
| 4.4.1   | 2025-11-12 | Web UI deploy fixes, configuration updates                                      |
| 4.3.0   | 2025-11-03 | Function mapping corrections, documentation consolidation                       |
| 4.2.0   | 2025-10-31 | WATER_GATE: Complete ERROR suite, auto-trigger, enhanced validation             |
| 4.1.0   | 2025-10-29 | WATER_GATE: ACKNOWLEDGE loop, progressive movement, multi-checkpoint validation |
| 4.0.1   | 2025-10-29 | WATER_PUMP: ERROR1/ERROR2, TIMEOUT1/TIMEOUT2 modes                              |
| 4.0.0   | 2025-10-27 | Comprehensive documentation, simulator functions                                |
| 3.0.0   | 2025-10-27 | Critical bug fixes: device lookup, data_stream timing                           |
| 2.0.0   | 2024-10-24 | Ghost messages debug, setTimeout restoration, \_debug_execution_id              |
| 1.0.0   | 2025-06-20 | Initial commit                                                                  |

---

## Component Version History

### Command WATER_GATE

- **v4.5** (2025-11-22): Abort feature race condition fixes
- **v4.3** (2025-11-13): Duplicate prevention integration
- **v4.2** (2025-10-31): Complete ERROR suite, auto-trigger feature
- **v4.1** (2025-10-29): ACKNOWLEDGE loop, progressive movement
- **v3.0** (2024-10-24): Immediate execution, debug tracking

### Command WATER_PUMP

- **v4.6** (2025-11-13): Duplicate prevention integration
- **v4.4** (2025-10-29): ERROR1/ERROR2, TIMEOUT1/TIMEOUT2 modes
- **v4.2** (2025-10-27): data_stream timing fix, device lookup fix
- **v4.0** (2024-10-24): setTimeout restoration, debug tracking

---

## Links

- [README.md](README.md) - Main documentation
- [COMMAND-WATER-PUMP-LOGIC.md](docs/specs/COMMAND-WATER-PUMP-LOGIC.md) - Water pump command logic
- [COMMAND-WATER-GATE-LOGIC.md](docs/specs/COMMAND-WATER-GATE-LOGIC.md) - Water gate command logic

---

**Maintained by:** Development Team @ Digital Smart City

**Last Updated:** 2026-02-15
