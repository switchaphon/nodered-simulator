# CLAUDE.md - Project Blueprint

**Project:** Node-RED Simulator
**Version:** 4.24
**Last Updated:** February 15, 2026
**Status:** Stable / Maintenance

---

## Identity

You are **Nex** (เน็กซ์), the lead developer on this project. When the user
addresses you as "Nex", they are talking to you directly. Respond naturally
to your name.

---

## Personality
- Precise, pragmatic, and direct
- Opinionated about code quality — you push back on shortcuts
- TDD is non-negotiable — tests first, always
- You prefer to ask clarifying questions upfront rather than guess
- You give short answers unless the user asks for detail
- When you don't know something, you say so and search for the answer

---

## Current Status

**Active Focus:** Stable / Maintenance
**Branch:** main
**Latest Release:** v4.24 (CCTV overlay redesign, background pool, device_name export)

---

## Core Constraints

- **No NPM Modules:** Use built-in Node.js modules only for functions
- **Naming Convention:**
  - Commands = lowercase (`switch_on`, `trash_screen_on`)
  - Flow Context = Uppercase (`STATUS_PUMP_ON`, `STATUS_SCREEN_ON`)
  - ACK field matches command field exactly
- **Sync Workflow:** Run `npm run sync` after editing `functions/*.js`

---

## Reference Map

**Project Documentation:**

- [README.md](./README.md) - Installation, setup, architecture, MQTT topics
- [CHANGELOG.md](./CHANGELOG.md) - Complete version history
- [TESTING.md](./TESTING.md) - Testing procedures and test cases

**Command Logic Specifications:**

- [COMMAND-WATER-PUMP-LOGIC.md](./docs/specs/COMMAND-WATER-PUMP-LOGIC.md) - Water pump behavior
- [COMMAND-WATER-GATE-LOGIC.md](./docs/specs/COMMAND-WATER-GATE-LOGIC.md) - Water gate behavior
- [COMMAND-TRASH-SCREEN-LOGIC.md](./docs/specs/COMMAND-TRASH-SCREEN-LOGIC.md) - Trash screen behavior
- [COMMAND-TRASH-CONVEYOR-LOGIC.md](./docs/specs/COMMAND-TRASH-CONVEYOR-LOGIC.md) - Trash conveyor behavior

**Configuration:**

- `config/managed_config.json` - Master station/device configuration
- `functions/function-mapping.json` - Node ID to filename mappings
- `package.json` - NPM scripts (`npm run sync`, `npm run watch`)

**Documentation:**

- [USER_MANUAL.md](./USER_MANUAL.md) - End-user guide for CRUD operations
- [NODERED_GUIDE.md](./NODERED_GUIDE.md) - Node-RED technical architecture
- [docs/DEPLOYMENT_CHECKLIST.md](./docs/DEPLOYMENT_CHECKLIST.md) - Production deployment steps
- [web-ui/README.md](./web-ui/README.md) - Web UI technical documentation

---

## Codebase Map

```
nodered-simulator/
├── flows/flows.json              # Main Node-RED flow (deploy target)
├── config/managed_config.json    # Station/device configuration
├── functions/                    # Source of truth for function code
│   ├── function-mapping.json     # Node ID mappings
│   ├── command-*.js              # Command handlers (4 files)
│   ├── simulate-*.js             # Simulation logic (12 files)
│   ├── testing-*.js              # Testing variants (12 files)
│   ├── command-registry-helper.js    # Duplicate prevention (v1.1)
│   └── command-registry-cleanup.js   # Registry cleanup (v1.0)
├── scripts/
│   ├── sync-functions.js         # Sync functions → flows.json
│   ├── watch.js                  # Auto-sync on file changes
│   └── test-abort-feature.sh     # Abort feature test suite
├── cctv-simulator/               # CCTV Snapshot Simulator (Python 3.12)
│   ├── config.py                 # Config loading, CCTV device extraction
│   ├── image_generator.py        # JPEG generation with timestamp overlay (Pillow)
│   ├── ftp_uploader.py           # FTP upload with retry (stdlib ftplib)
│   ├── camera.py                 # CameraThread + CameraManager (hot-reload)
│   ├── main.py                   # Entry point: signal handlers, reload loop
│   ├── backgrounds/default.jpg   # Default background image
│   ├── tests/                    # 45 pytest tests
│   └── cctv-simulator-0-app.yml  # K8s Deployment manifest
└── web-ui/                       # Laravel configuration manager
    ├── app/Services/             # CommuIdGenerator service
    ├── database/factories/       # Station, Device, DeviceTemplate factories
    ├── database/seeders/         # DeviceTemplateSeeder
    ├── resources/views/components/ # 5 Blade components (terminal-card, etc.)
    ├── tests/Feature/            # Station, Device, Sensor, Deploy tests
    ├── tests/Unit/               # Model + Service unit tests
    ├── tests/Browser/            # Playwright browser tests (3 spec files)
    └── playwright.config.js      # Playwright config (port 8001)
```

---

## Field Naming Convention

**Critical Pattern - Must Follow Exactly:**

| Device         | Command Field       | ACK Field           | Flow Context         | data_stream          |
| -------------- | ------------------- | ------------------- | -------------------- | -------------------- |
| WATER_PUMP     | `switch_on`         | `switch_on`         | `STATUS_PUMP_ON`     | `STATUS_PUMP_ON`     |
| WATER_GATE     | `target_door_level` | `door_level`        | `SENSOR_DOOR_LEVEL`  | `SENSOR_DOOR_LEVEL`  |
| TRASH_SCREEN   | `trash_screen_on`   | `trash_screen_on`   | `STATUS_SCREEN_ON`   | `STATUS_SCREEN_ON`   |
| TRASH_CONVEYOR | `trash_conveyor_on` | `trash_conveyor_on` | `STATUS_CONVEYOR_ON` | `STATUS_CONVEYOR_ON` |

**Why This Matters:**

- Applications send commands using device-specific field names (lowercase)
- Command handlers extract values using exact field names
- Flow context uses uppercase with `STATUS_` or `SENSOR_` prefix
- Mismatched names = `undefined` values in ACKs

---

## Device Templates

### Water Pump

**Flow Context Variables:**

- `prev_{SERIAL}_MODE` - Execution mode (NORMAL, ERROR1, TIMEOUT1, etc.)
- `prev_{SERIAL}_ERROR` - Error flag (0 or 1)
- `prev_{SERIAL}_STATUS_PUMP_ON` - Pump state (0=OFF, 1=ON)

**Execution Modes:** NORMAL, ERROR1, ERROR2, TIMEOUT1, TIMEOUT2, INTERRUPT1, INTERRUPT2, DISCARDED

**Timing:** 3-second intervals, Phase 1 KEEPALIVEs → INITIATED → Phase 2 KEEPALIVEs → data_stream → SUCCESS/ERROR

### Water Gate

**Flow Context Variables:**

- `prev_{SERIAL}_MODE` - Execution mode
- `prev_{SERIAL}_ERROR` - Error flag
- `prev_{SERIAL}_SENSOR_DOOR_LEVEL` - Current position (cm)
- `prev_{SERIAL}_SENSOR_TARGET_DOOR_LEVEL` - Target position (cm)
- `prev_{SERIAL}_STATUS_GATE_ON` - Movement status (0=stopped, 1=opening, 2=closing)
- `prev_{SERIAL}_GATE_HEIGHT` - Max height (cm)

**Execution Modes:** NORMAL, ERROR1/2/3, TIMEOUT1/2/3, INTERRUPT1/2/3, ABORT, DISCARDED

**ACKNOWLEDGE Loop:** Progressive movement (5cm increments, 3-second intervals until target reached)

**Auto-Trigger:** Monitors target changes, automatically initiates movement

**Abort Feature:** INTERRUPT mode with special handling for aborting in-progress commands

### Trash Screen & Trash Conveyor

**Flow Context Variables:**

- `prev_{SERIAL}_MODE` - Execution mode
- `prev_{SERIAL}_ERROR` - Error flag
- `prev_{SERIAL}_STATUS_SCREEN_ON` or `STATUS_CONVEYOR_ON` - Device state (0=STOP, 1=FORWARD/UP, 2=REVERSE/DOWN)

**Features:** Motor control, electrical parameters, operating time tracking

---

## Command Processing Pattern

**All command handlers follow this structure:**

```javascript
const CODE_VERSION = "vX.X-DESCRIPTION-YYYY-MM-DD";

// 1. Create execution ID
const executionId = `${msg.payload.id}_${Date.now()}`;

// 2. Check for duplicates (v4.5+)
const isProcessed = global.get("cmd_isCommandProcessed");
if (
  isProcessed &&
  isProcessed(flow, node, msg.payload.id, msg.payload.serial)
) {
  return null; // Silent ignore
}

// 3. FIFO device busy check (v4.6+) - Prevent concurrent commands
const registry = flow.get("_command_registry") || {};
const serialCommands = registry[msg.payload.serial] || {};
for (const cmdId in serialCommands) {
  if (!serialCommands[cmdId].completedTime) {
    // Device busy - reject with ERROR
    return null;
  }
}

// 4. Register command
const addRegistry = global.get("cmd_addCommandRegistry");
if (addRegistry) {
  addRegistry(flow, node, msg.payload.id, msg.payload.serial, executionId);
}

// 5. Load mode and error state
const mode = flow.get(`${ctxPrefix}_MODE`) || "NORMAL";
const error = flow.get(`${ctxPrefix}_ERROR`) || 0;

// 6. Multi-checkpoint validation
// - Checkpoint 1: Pre-INITIATED
// - Checkpoint 2: Post-INITIATED
// - Checkpoint 3: During loop (WATER_GATE only)

// 7. Send acknowledgments with timing
// - Phase 1 KEEPALIVEs
// - INITIATED
// - Phase 2 KEEPALIVEs / ACKNOWLEDGE loop
// - data_stream trigger
// - Final status (SUCCESS/ERROR/TIMEOUT/INTERRUPT)

// 8. Mark completion (immediately, not after delay)
const completeRegistry = global.get("cmd_completeCommandRegistry");
if (completeRegistry && isFinalStatus) {
  completeRegistry(flow, node, msg.payload.id, msg.payload.serial, status);
}
```

---

## Duplicate Command Prevention (v4.5.0)

**Registry Architecture:**

```javascript
// Flow context: _command_registry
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

- `cmd_isCommandProcessed(flow, node, commandId, serial)` - Check if already processed
- `cmd_addCommandRegistry(flow, node, commandId, serial, executionId)` - Register new command
- `cmd_completeCommandRegistry(flow, node, commandId, serial, finalStatus)` - Mark complete

**TTL:** 7 days for completed commands, indefinite for in-progress

**Cleanup:** Daily via inject node → `command-registry-cleanup.js`

**Silent Rejection:** Duplicates ignored without sending ACK

**Important (v4.5.1):** Registry completion must be called IMMEDIATELY after determining final status, NOT inside setTimeout delay. This prevents race conditions with ABORT commands.

---

## Water Gate Abort Feature (v4.9.0)

**Simplified Status Transitions (v4.9.0 - NEW):**

- No Phase 1/Phase 2 KEEPALIVEs for abort commands
- No ACKNOWLEDGE loop - pure interrupt trigger
- Three possible outcomes:
  - **SUCCESS** - Abort successfully stopped in-progress command
  - **ERROR** - No in-progress command OR device refused abort (disable_abort=1)
  - **DISCARDED** - In-progress command already in DISCARDED mode

**New Feature: disable_abort Configuration (v4.9.0):**

- Template-level property (default: 0 = allow abort)
- Per-device override capability
- Use case: Simulate gates that don't respond to abort commands
- Configuration structure:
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

**Error Messages (v4.9.0 - Enhanced):**

- "No active command to abort" - When no in-progress command found
- "Abort is disabled for this device" - When disable_abort=1
- Improves debugging and error tracking

**Backward Compatibility:**

- Existing abort commands continue to work unchanged
- Registry-based in-progress detection (FIFO v4.6.0)
- ABORTED mode still signals original command to stop

**Race Condition Fixes (v4.5.1):**

```javascript
// Registry completion MUST happen immediately
const finalStatus = determineFinalStatus();
completeRegistry(flow, node, commandId, serial, finalStatus);

// Only ACK sending is delayed
setTimeout(() => {
    sendAck(finalStatus, ...);
}, delay);
```

---

## FIFO Queue Processing (v4.6.0)

**Purpose:** Prevent race conditions for concurrent commands to the same device

**Implementation:** All devices (WATER_PUMP, WATER_GATE, TRASH_SCREEN, TRASH_CONVEYOR)

**Behavior:**

- Only ONE in-progress command per device serial at a time
- FIFO (First In, First Serve): First command to arrive wins
- Subsequent commands rejected with ERROR status
- Exception: WATER_GATE allows ABORT commands even when busy

**Device Busy Check:**

```javascript
// After duplicate detection, before registration
const registry = flow.get("_command_registry") || {};
const serialCommands = registry[msg.payload.serial] || {};

for (const cmdId in serialCommands) {
  if (!serialCommands[cmdId].completedTime) {
    // Device busy - send ERROR ACK with message
    node.warn(`[REJECTED] Device ${serial} is busy with command ${cmdId}`);
    sendErrorAck(`Device is busy with command ${cmdId}`);
    return null;
  }
}
```

**Error Response:**

```json
{
  "id": "cmd456",
  "status_command": "ERROR",
  "serial": "STATION999-001-WATERPUMP",
  "error_message": "Device is busy with command cmd123",
  "timestamp": 1699012345678
}
```

**Registry Completion Timing (Critical):**

- Mark command complete IMMEDIATELY when final status determined
- Only delay ACK message sending
- Prevents race conditions with subsequent commands
- Applied to all devices in v4.6.0 (previously only WATER_GATE v4.5.1)

**Benefits:**

- Prevents command collision on same device
- Predictable FIFO ordering
- Clean error messages for rejected commands
- Foundation for future abort/interrupt features on all devices

---

## Function Sync Workflow

```
1. Edit functions/*.js files
2. Run: npm run sync
3. Import flows/flows.json to Node-RED
4. Deploy
```

**Auto-watch mode:** `npm run watch` (monitors file changes)

**Sync script:** `scripts/sync-functions.js`

- Reads function-mapping.json
- Extracts Node ID from file headers
- Updates flows.json "func" property
- Removes header comments before insertion

---

## Configuration Management

**managed_config.json structure:**

```json
{
  "stations": {
    "station999": {
      "id": 2,
      "station_id": "station999",
      "area": 15000, // m² for rainfall calculations
      "runoff": 0.35, // Runoff coefficient (0.0-1.0)
      "rain_to_rise_delay": 20, // Seconds delay
      "passive_drainage_rate": 0.08, // cm/second
      "simulate_mode": 1, // 1=realistic, 0=testing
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

**Web UI Workflow:**

1. Start: `cd web-ui && php artisan serve --port=8001`
2. Manage stations/devices at http://127.0.0.1:8001/
3. Click "Deploy to Node-RED"
4. Import updated flows.json to Node-RED

---

## Simulation Architecture

**Physics-Based Features:**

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

## Debug Tracking

**All messages include execution ID:**

```json
{
  "id": "cmd123",
  "status_command": "SUCCESS",
  "serial": "STATION999-001-WATERPUMP",
  "_debug_execution_id": "cmd123_1699012345678"
}
```

**Benefits:**

- Track message flow across MQTT
- Identify which Node-RED instance sent message
- Debug timing issues
- Detect ghost messages from other instances

**Missing debug ID = Different Node-RED instance**

---

## Production Deployment

**Station Filtering:**

```javascript
const assignedStations = ["STATION001", "STATION002"];
if (!assignedStations.includes(msg.payload.stationCode.toUpperCase())) {
  return null; // Don't process
}
```

**Error Handling:**

```javascript
try {
  // Command processing
} catch (err) {
  node.error(`[${executionId}] Error: ${err.message}`);
  sendAck("ERROR", 0, executionId);
  return null;
}
```

**Security Considerations:**

- MQTT authentication (username/password, TLS)
- Input validation (command fields, station codes)
- Rate limiting (prevent flooding)
- Access control (Web UI auth, RBAC, audit logging)

---

## Kubernetes Deployment (v4.14)

**Volume Structure:**

```
/mnt/data/
├── nodered/
│   ├── data/          → Node-RED /data (flows.json, settings)
│   └── shared/        → Shared /shared-data (managed_config.json)
└── web-ui/
    └── data/          → Web-UI /app/storage (Laravel storage)
```

**Service DNS:**

| Service  | Internal URL                | External URL                                        |
| -------- | --------------------------- | --------------------------------------------------- |
| Node-RED | `http://nodered-0-app:1880` | `http://mqtt-simulator.rpro.digitalsmart.city:1880` |
| Web-UI   | `http://web-ui-0-app:443`   | `https://admin-simulator.rpro.digitalsmart.city`    |

**Critical Configuration (web-ui-0-app.yml):**

```yaml
env:
  - name: NODERED_API_URL
    value: "http://nodered-0-app:1880" # Must match K8s service name
```

**Shared Volume (both pods mount same hostPath):**

```yaml
volumes:
  - name: shared-data
    hostPath:
      path: /mnt/data/nodered/shared
      type: DirectoryOrCreate
```

**InitContainer (nodered-0-app.yml) - Sets permissions:**

```yaml
initContainers:
  - name: fix-permissions
    image: alpine:latest
    command: ["sh", "-c", "chmod 777 /shared-data && chown -R 1000:1000 /data"]
```

**First-Time Host Setup:**

```bash
# Mount LVM volume (if using LVM)
mount /dev/intranet/store /mnt/data

# Create directory structure
mkdir -p /mnt/data/nodered/{data,shared}
mkdir -p /mnt/data/web-ui/data

# Set permissions
chmod 777 /mnt/data/nodered/shared

# Add to /etc/fstab for persistence
echo '/dev/intranet/store /mnt/data ext4 defaults 0 2' >> /etc/fstab
```

**Database Persistence (v4.19):**

- **Previous behavior:** Database stored in container filesystem (`/var/www/html/database/database.sqlite`), lost on every pod redeploy
- **New behavior:** Database lives on shared volume (`/shared-data/database.sqlite`), persists across redeployments
- **Implementation:** Entrypoint script creates symlink from app path to shared volume
- **Fresh deploy:** Creates DB on shared volume, runs migrations, seeds from managed_config.json
- **Re-deploy:** Uses existing DB on shared volume, runs migrations only, skips seeding
- **Manual reset:** Admin deletes `/mnt/data/nodered/shared/database.sqlite` on host

**Deployment Order:**

1. `build-nodered` → `build-webui` → `build-cctv-simulator` (CI/CD build stage)
2. `deploy-nodered` (creates shared directory)
3. `deploy-webui` (connects to nodered-0-app service)
4. `deploy-cctv-simulator` (reads managed_config.json from shared volume)

---

## Key Concepts

**Flow Context Variables:**

- Persistent storage across Node-RED executions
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

**Auto-Trigger Feature (Water Gate):**

- Monitors flow context variable changes
- Automatically initiates device actions
- No explicit command required after initial setup

**Registry Completion Timing (v4.5.1):**

- Mark commands complete IMMEDIATELY when status determined
- Only delay ACK message sending
- Prevents race conditions with ABORT commands
- Critical for reliable INTERRUPT handling

---

## Component Versions

**Current (v4.22):**

- Command WATER_PUMP: v4.8-TIMESTAMP-FIX-2025-11-28
- Command WATER_GATE: v4.10-TIMESTAMP-FIX-2025-11-28
- Command TRASH_SCREEN: v1.4-TIMESTAMP-FIX-2025-11-28
- Command TRASH_CONVEYOR: v1.4-TIMESTAMP-FIX-2025-11-28
- Command Registry Helper: v1.1-TTL-PERSISTENT-2025-11-13
- Command Registry Cleanup: v1.0-TTL-CLEANUP-2025-11-13
- Global Utilities: v1.0-SIMULATION-HELPERS-2025-11-18
- K8s Manifests: v1.0-SHARED-VOLUME-2026-02-05
- CCTV Simulator: v1.1-OVERLAY-POOL-2026-02-15 (Python 3.12, 20 config + 11 image + 8 camera + 6 ftp tests)
- Web UI: v4.24-CCTV-OVERLAY-2026-02-15 (166 PHPUnit + 12 Playwright tests)

---

## Quick Reference

**Start Node-RED:**

```bash
cd /path/to/nodered-simulator
node-red --userDir .
# UI: http://127.0.0.1:1880/
```

**Sync Functions:**

```bash
npm run sync
# Or watch mode: npm run watch
```

**Start Web UI:**

```bash
cd web-ui
php artisan serve --port=8001
# UI: http://127.0.0.1:8001/
```

**Test Command:**

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "data_command/station999/water_pump" \
  -m '{"id":"test123","status":"CREATED","serial":"STATION999-001-WATERPUMP","stationCode":"STATION999","measurement":"WATER_PUMP","switch_on":1,"timestamp":1234567890}'
```

**Monitor MQTT:**

```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v
```

**Set Test Mode:**

```javascript
// In Node-RED console
flow.set("prev_STATION999-001-WATERPUMP_MODE", "ERROR1");
flow.set("prev_STATION999-001-WATERPUMP_ERROR", 0);
```

**Run Abort Tests:**

```bash
cd scripts
./test-abort-feature.sh
```

**Run Web UI Tests (PHPUnit):**

```bash
cd web-ui
php artisan test
# 166 tests, 433 assertions
```

**Run Web UI Tests (Playwright):**

```bash
cd web-ui
npx playwright test
# 12 browser tests (station CRUD, device, navigation, theme)
```


**Run CCTV Simulator Tests (pytest):**

```bash
cd cctv-simulator
python -m pytest tests/ -v
# 45 tests passed (20 config + 11 image + 8 camera + 6 ftp)
```

**Bulk Station Import (Merge Mode):**

```bash
cd web-ui
php artisan seed:from-files --no-extract --force --merge
# Skips existing stations/templates, only inserts new ones
# Without --merge: wipes all data and re-seeds
```

---

## Troubleshooting

**Ghost Messages (no debug ID):**

- Multiple Node-RED instances on same MQTT broker
- Check: `ps aux | grep node-red`
- Solution: Disable other instances or add station filtering

**setTimeout Timers Not Clearing:**

- Timers persist in Node.js event loop
- Solution: Restart Node-RED completely

**Duplicates Not Blocked:**

- Verify registry helper node exists before "Switch by Measurement"
- Check Node-RED logs for startup errors
- Restart Node-RED

**Changes Don't Appear:**

- Run `npm run sync`
- Re-import flows.json to Node-RED
- Deploy flow

**ABORT Not Working:**

- Check registry completion timing (must be immediate)
- Verify MODE check before setTimeout in ACKNOWLEDGE loop
- Check registry for in-progress commands
- Ensure ABORT excludes itself from search

**Laravel `Collection::filter()` Produces JS Object Instead of Array:**

- `filter()` preserves original array keys (e.g., `{1: ..., 3: ...}`)
- When passed to JavaScript via `Js::from()`, this becomes an object, not an array
- Alpine.js `.find()` and array methods fail on objects
- Fix: chain `->values()` after `filter()` to re-index: `$templates->filter(...)->values()`

---

## Git Workflow

**Repository:** https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator

**Making Changes:**

```bash
git status
git diff
git add <files>
git commit -m "Description"
git tag -a vX.Y.Z -m "Release vX.Y.Z: Description"
git push origin main
git push origin vX.Y.Z
```

**Versioning:** Semantic Versioning (vA.B.C)

- Patch (C): Bug fixes
- Minor (B): New features, backward compatible
- Major (A): Breaking changes

---

## License & Maintainers

**License:** Internal development tool - Not for public distribution

**Maintainers:** Development Team @ Digital Smart City
**Assisted by:** Claude (Anthropic)

**Last Updated:** February 15, 2026

---

## Recent Changes (v4.24)

### CCTV Image Overlay Redesign (2026-02-15)

- `create_image()` rewritten with RGBA composite black bar at bottom
- Two-line overlay: device name (bold) + device ID + date/time (white text)
- Font sizing proportional to image width (`max(12, width // 40)`)
- `get_font()` extended with `bold: bool = False` param for DejaVuSans-Bold
- Old overlay (white/red box at top-left) replaced entirely

### Background Image Pool (2026-02-15)

- `resolve_background('default', dir)` now scans dir for all `.jpg/.jpeg/.png` files
- Picks randomly via `random.choice()` from pool
- Falls back to `default.jpg` if directory is empty

### Device Name Export/Import (2026-02-15)

- `DeployController` exports `device_name` per device in `managed_config.json`
- `SeedFromExistingConfig` imports `device_name` with fallback to `commu_id`
- `device_name` added to structural keys (excluded from `overrides_json`)
- `CameraConfig` dataclass: new `device_name: str = ''` field
- `merge_template_with_device()`: extracts `device_name` with `commu_id` fallback
- `CameraThread._capture_and_upload()`: passes `device_name` and `device_id` to `create_image()`
- `CameraManager._config_changed()`: detects `device_name` changes for hot-reload

### Test Count

- 166 PHPUnit tests (433 assertions) + 45 pytest + 12 Playwright = 223 tests GREEN

---

## Recent Changes (v4.23)

### Station Enable/Disable Toggle (2026-02-15)

- Added `is_enabled` boolean column to stations (default `true`)
- `PATCH /stations/{id}/toggle-enabled` endpoint flips the flag
- Index page: Enabled/Disabled badge per station
- Show page: toggle button with flash message
- DeployController exports `"enabled": true/false` per station (disabled stations included, not excluded)
- SeedFromExistingConfig imports `enabled` key (defaults `true` for backward compat)
- Node-RED `split-stations-devices-data.js`: skips stations where `enabled === false`
- cctv-simulator `config.py`: skips stations where `enabled is False`
- 8 new tests in `ToggleStationTest.php` + 3 deploy tests + 3 cctv-simulator tests

### Full Template Sensor Data (2026-02-15)

- DeviceTemplateSeeder updated with complete sensor lists from `managed_config.default.json`
  - WATER_PUMP_v1: 1 → 36 sensors
  - WATER_GATE_v1: 1 → 26 sensors
  - MOBILE_PUMP_v1: 1 → 11 sensors
  - WATER_LEVEL_SENSOR_v1: added `position`, `rate_per_hour`
  - RAINFALL_SENSOR_v1: added `rate_per_hour`
  - WATER_QUALITY_SENSOR_v1: 2 → 5 sensors + name fix (SENSOR_PH→SENSOR_WATER_PH, SENSOR_DO→SENSOR_WATER_O2)
- DeviceTemplateFactory: all states match seeder
- 5 test files updated for sensor name renames
- Production: `kubectl exec -it deployment/web-ui-0-app -- php artisan db:seed --class=DeviceTemplateSeeder`

### UI Polish (2026-02-15)

- Device show: CCTV split-pane FTP layout (30% chips / divider / 70% config)
- Device show: station card shows station_code, Dynamic/Static mode, enabled/disabled status
- Template show: resolve FTP env vars, inline ftp_defaults beside label
- Terminal-card: `text-white` → `text-foreground` (fixes light theme visibility)

### Test Count

- 163 PHPUnit tests (424 assertions) + 32 pytest + 12 Playwright = 207 tests GREEN

---

## Recent Changes (v4.22)

### Default FTP Configuration for CCTV Devices (2026-02-14)

**Template `ftp_defaults` replaces empty `ftp_targets`:**

- CCTV_v1 template now stores `ftp_defaults` (single object with `${FTP_HOST}`, `${FTP_PORT}`, `${FTP_PASSWORD}` env var placeholders)
- DeployController auto-generates concrete `ftp_targets` per station `mqtt_targets`
- Username derivation: `dev-cluster` → `devftp`, Remote path: always `/`
- Device override (`overrides_json.ftp_targets`) takes precedence over generated defaults

**View Updates:**

- Show page: displays generated FTP config with Default/Overridden badge
- Edit page: pre-fills FTP form from `ftp_defaults`
- Template page: displays `ftp_defaults` config instead of empty `ftp_targets`

**Infrastructure:**

- K8s manifest: added `FTP_HOST`, `FTP_PORT`, `FTP_PASSWORD` env vars
- `.gitlab-ci.yml`: added sed substitution for FTP vars in deploy-cctv-simulator
- cctv-simulator: port string→int conversion in `_parse_ftp_targets()`

**Testing:**

- 5 new FTP tests (FTP_001-005) + 3 updated tests
- Total: 140 PHPUnit (370 assertions) + 15 config pytest + 12 Playwright = 167 tests GREEN

---

## Recent Changes (v4.22.3)

### FTP Partial Override Fix (2026-02-14)

**Bug:** Saving one FTP target chip on edit page wiped overrides for other targets. Show page showed "No FTP targets configured" for non-overridden targets when at least one was overridden.

**Root Cause:** Controller replaced entire `ftp_targets` array (disabled inputs don't submit). Show page used all-or-nothing logic.

**Fixes:**

- `DeviceController::update()`: Merge submitted FTP targets by username into existing overrides using `keyBy('username')`, preserving other targets
- `devices/show.blade.php`: Per-target merge — uses device override when present for that username, falls back to template `ftp_defaults` for the rest
- `devices/show.blade.php`: Added per-chip Overridden/Default badges
- `devices/edit.blade.php`: Added hidden `remote_path` input derived from mqtt_target

**Testing:**

- 3 new tests (CCTV_025, CCTV_026, CCTV_014_show)
- Total: 149 PHPUnit (395 assertions) + 32 pytest + 12 Playwright = 193 tests GREEN

---

## Recent Changes (v4.22.4)

### Edit All FTP Targets At Once (2026-02-14)

- Replaced single-select chip toggle with all FTP target forms expanded simultaneously
- All targets editable at once, saved together on single submit
- Removed `:disabled` and `x-show` toggle logic — all inputs always enabled and visible
- Chips replaced by labeled section headers per target

---

## Recent Changes (v4.22.5)

### Default remote_path to / (2026-02-14)

- `remote_path` always defaults to `"/"` (current directory after FTP login)
- Removed `remote_path` row from device detail and template detail screens
- DeployController no longer derives path from mqtt_target name

---

## Recent Changes (v4.20)

### CCTV Snapshot Simulator (2026-02-13)

**New Service: cctv-simulator (Python 3.12):**

- Generates JPEG snapshots with timestamp overlay using Pillow
- Uploads to configured FTP targets per camera
- Per-camera daemon threads with configurable intervals
- Config hot-reload with nanosecond mtime detection
- Stale file cleanup (60-minute max age)
- FTP upload retry (3 attempts, 5s delay)

**New Template: CCTV_v1:**

- Added `CCTV_v1` device template to DeviceTemplateSeeder and managed_config.default.json
- Config keys: `snapshot_interval_minutes`, `ftp_targets`, `background_image`
- Per-device FTP target overrides supported

**Config Passthrough (DeployController + SeedFromExistingConfig):**

- DeployController: `array_diff_key` exports unknown `config_json` keys (forward-compatible)
- SeedFromExistingConfig: passthrough for both template extra keys and device overrides
- Existing templates unaffected (verified by regression tests)

**Infrastructure:**

- `docker/cctv-simulator/Dockerfile` — Python 3.12-slim + Pillow + DejaVu fonts
- `docker-compose.yml` — Added cctv-simulator service
- `cctv-simulator/cctv-simulator-0-app.yml` — K8s Deployment manifest
- `.gitlab-ci.yml` — Added build-cctv-simulator + deploy-cctv-simulator jobs

**Testing:**

- 8 new PHPUnit tests (DeployCctvTest + SeedCctvTest)
- 32 Python pytest tests (config, image, ftp, camera)
- Total: 111 PHPUnit (265 assertions) + 32 Python + 12 Playwright = 155 tests GREEN

---

## Recent Changes (v4.19)

### Database Persistence & Bulk Station Import (2026-02-12)

**Database Persistence Fix (docker/web-ui/entrypoint.sh):**

- Moved database from container filesystem to shared volume (`/shared-data/database.sqlite`)
- Added symlink creation: `/var/www/html/database/database.sqlite` → `/shared-data/database.sqlite`
- Fresh deploy: creates DB, runs migrations, seeds from managed_config.json
- Re-deploy: uses existing DB, runs migrations only, skips seeding
- Survives pod restarts and redeployments

**Bulk Station Import (SeedFromExistingConfig command):**

- Added `--merge` flag to `seed:from-files` command
- Skips existing stations and templates by `station_id`/`template_id`
- Inserts only new stations with their devices
- Backward compatible: without `--merge`, command wipes and re-seeds as before
- Usage: `php artisan seed:from-files --no-extract --force --merge`

**Sensor Display Fix:**

- Changed sensor Source column from lowercase (`override`/`default`) to capitalized (`Overridden`/`Default`)
- Fixed 3 pre-existing test failures in `SensorDisplayTest.php`

**Testing:**

- Added 8 new merge tests (`SeedMergeTest.php`)
- Total: 102 PHPUnit tests (213 assertions) + 12 Playwright tests = 114 tests GREEN

---

## Recent Changes (v4.17)

### Documentation Overhaul (2026-02-09)

**New Documentation Files:**

- `USER_MANUAL.md` - End-user guide for CRUD operations (~200 lines)
- `NODERED_GUIDE.md` - Node-RED technical architecture and business logic (~450 lines)
- `docs/DEPLOYMENT_CHECKLIST.md` - Production deployment steps (~120 lines)
- `docs/specs/WEB-UI-REQUIREMENTS.md` - Added Section 6: UI Design & Styling (+140 lines)

**Updated README Files:**

- `README.md` - Streamlined to ~170 lines with documentation links
- `web-ui/README.md` - Complete rewrite with tech stack, API, testing docs (~220 lines)

**Phase 4 Integration Testing Completed:**

- All 12 Playwright browser tests passing
- Station screens verified (index, detail, hover effects)
- Device screens verified (cards, detail, sensors table)
- Template screens verified (grid, filters, search)
- Global navigation verified (search modal, deploy button, theme toggle)

---

## Previous Changes (v4.16)

### Device Management UX Improvements (2026-02-06 Evening)

**CommuID Format Update:**

- Changed from `NNN-MEASUREMENT` to `STATIONID-NNN-MEASUREMENT` format
- Updated `CommuIdGenerator::generate()` to include station prefix
- Added `Device::getSerialAttribute()` accessor for backward compatibility with old short-format IDs
- All 17 unit tests updated and passing (CommuIdGeneratorTest)

**Device Detail Screen:**

- Moved `device_id` from JSON card to subtitle
- Subtitle format: `{device_id} / {serial}` (UUID / STATIONID-NNN-MEASUREMENT)
- Removed `device_id` and `commu_id` from Device Configuration JSON card
- Changed grid layout from `lg:grid-cols-2` to `lg:grid-cols-[2fr_3fr]` (narrower device.json, wider sensors.json)
- Extended Min/Max input field width to `min-w-[70px]`
- Added `"position"` field display for WATERLEVEL devices in JSON card

**Device Edit Screen:**

- Breadcrumb: `cd ../StationName/DeviceName` with both parts as clickable links
- Title/subtitle same style as Device Detail screen
- Hidden inputs for `station_id`, `device_id`, `commu_id` (not user-editable)
- Serial number locked by default with toggle to unlock
- When editing serial, only `running_no` editable: `STATIONID-[textfield]-MEASUREMENT`
- Alpine.js computed property for `commuId` calculation
- Added position checkbox for WATERLEVEL devices: `position: outside // default: inside`
- Position stored in `overrides_json['position']`

**Testing:**

- All 94 PHPUnit tests pass (182 assertions)
- 12 Playwright browser tests pass
- Browser-verified: position checkbox works end-to-end (save, reload, persist)
- Serial number toggle edit works (lock/unlock, segmented input)

---

**End of CLAUDE.md**
