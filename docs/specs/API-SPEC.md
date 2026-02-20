# REST API Specification — Node-RED Simulator Web UI

**Version:** v1.0.1
**Date:** February 20, 2026
**Auth:** Laravel Sanctum (token-based)
**Base paths:**
- Local: `http://127.0.0.1:8000/api/v1`
- Production: `https://admin-simulator.rpro.digitalsmart.city/api/v1`

---

## Table of Contents

1. [Quick Start](#1-quick-start)
2. [Authentication](#2-authentication)
3. [Key Concepts](#3-key-concepts)
4. [Response Format](#4-response-format)
5. [Stations](#5-stations)
6. [Devices](#6-devices)
7. [Templates](#7-templates)
8. [Deploy](#8-deploy)
9. [Error Reference](#9-error-reference)
10. [CI / E2E Workflow](#10-ci--e2e-workflow)

---

## 1. Quick Start

**Step 1 — Generate a token:**
- Local: `http://127.0.0.1:8000/api/v1`
```bash
cd web-ui
php artisan app:create-api-token <token-name>
# Output: API Token: 1|a1b2c3d4e5f6...
```

- Production: `https://admin-simulator.rpro.digitalsmart.city/api/v1`
```bash
kubectl get pod
kubectl exec -it <web-ui-pod-name> -- php artisan app:create-api-token <token-name>
# Output: API Token: 1|a1b2c3d4e5f6...
```

**Step 2 — Make your first request:**
```bash
TOKEN="1|a1b2c3d4e5f6..."

curl -s \
  -H "Authorization: Bearer $TOKEN" \
  http://127.0.0.1:8000/api/v1/stations \
  | python3 -m json.tool
```

That's it. No `Accept` header is required — the `ForceJsonResponse` middleware guarantees JSON responses on all `/api/*` routes.

---

## 2. Authentication

**Mechanism:** Laravel Sanctum token authentication

**Required header on every request:**
```
Authorization: Bearer {token}
```

**The `Accept: application/json` header is NOT required.** The `ForceJsonResponse` middleware forces JSON on all `/api/*` routes, including 404 and error pages. This means misconfigured clients will never receive HTML by accident.

**Token management:**
```bash
# Generate a new token
php artisan app:create-api-token {name}

# List all tokens (ID, name, user, created, last used)
php artisan app:list-api-tokens

# Revoke a token by ID
php artisan app:revoke-api-token {id}
```

The create command makes (or reuses) a service account user named `api-{name}` and returns a Sanctum personal access token. Tokens do not expire. The plain-text token is shown only at creation — it cannot be recovered from the database.

**Unauthenticated response (401):**
```json
{ "message": "Unauthenticated." }
```

---

## 3. Key Concepts

### Station identifiers — two fields, two purposes

Stations have two distinct identifier fields introduced to support external system integration:

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `station_id` | UUID v4 | Cross-platform unique ID. The API lookup key for show, update, delete. | `550e8400-e29b-41d4-a716-446655440000` |
| `station_code` | lowercase alphanumeric | Config object key + MQTT serial prefix. Used in `managed_config.json` and Node-RED. | `teststation001` |

Both are **immutable** after creation. `station_id` is supplied by the caller at create time (must be UUID v4). `station_code` is also supplied at create time (`alpha_num:ascii`, lowercase only — no hyphens, underscores, or spaces).

**MQTT serial format:** `{STATION_CODE_UPPERCASE}-{NNN}-{MEASUREMENT_KEY}`
Example: `TESTSTATION001-001-WATERPUMP`

### Device identifiers

| Field | Type | Purpose | Example |
|-------|------|---------|---------|
| `device_id` | string | Unique identifier supplied by caller. API lookup key. | `e2e-pump-001` |
| `commu_id` | string | Auto-generated on create from `station_code` + template. Never accepted as input. | `TESTSTATION001-001-WATERPUMP` |

`device_id` and `commu_id` are both immutable after creation.

### Template identifiers

Templates are identified by their `template_id` string (e.g., `WATER_PUMP_v1`). The Templates API is read-only.

### No pagination

The API returns all records on list endpoints. This is intentional — the use case is CI automation with small, controlled datasets.

---

## 4. Response Format

**Single resource:**
```json
{ "data": { ... } }
```

**Collection:**
```json
{ "data": [ {...}, {...} ] }
```

**HTTP status codes:**

| Status | When |
|--------|------|
| 200 | Successful read or update |
| 201 | Resource created |
| 204 | Resource deleted (empty body) |
| 401 | Missing or invalid token |
| 404 | Resource not found |
| 422 | Validation failed |
| 500 | Server error (deploy failure, file write error) |

---

## 5. Stations

### GET /stations

List all stations. Always includes `devices_count`.

```bash
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  http://127.0.0.1:8000/api/v1/stations \
  | python3 -m json.tool
```

**Response (200):**
```json
{
  "data": [
    {
      "station_id": "550e8400-e29b-41d4-a716-446655440000",
      "station_code": "e2etest001",
      "station_name": "E2E Test Station",
      "is_enabled": true,
      "area": 10000,
      "runoff": 0.3,
      "rain_to_rise_delay": 15,
      "passive_drainage_rate": 0.05,
      "simulate_mode": "1",
      "mqtt_targets": ["dev-cluster"],
      "devices_count": 2,
      "created_at": "2026-02-20T10:00:00.000000Z",
      "updated_at": "2026-02-20T10:00:00.000000Z"
    }
  ]
}
```

---

### GET /stations/{station_id}

Show a station by UUID. Optionally include its devices.

**Parameters:**

| Query param | Value | Effect |
|-------------|-------|--------|
| `include` | `devices` | Embed the station's devices in the response |

```bash
# Without devices
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  "http://127.0.0.1:8000/api/v1/stations/550e8400-e29b-41d4-a716-446655440000" \
  | python3 -m json.tool

# With devices embedded
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  "http://127.0.0.1:8000/api/v1/stations/550e8400-e29b-41d4-a716-446655440000?include=devices" \
  | python3 -m json.tool
```

**Response (200):**
```json
{
  "data": {
    "station_id": "550e8400-e29b-41d4-a716-446655440000",
    "station_code": "e2etest001",
    "station_name": "E2E Test Station",
    "is_enabled": true,
    "area": 10000,
    "runoff": 0.3,
    "rain_to_rise_delay": 15,
    "passive_drainage_rate": 0.05,
    "simulate_mode": "1",
    "mqtt_targets": ["dev-cluster"],
    "devices_count": 0,
    "created_at": "2026-02-20T10:00:00.000000Z",
    "updated_at": "2026-02-20T10:00:00.000000Z"
  }
}
```

---

### POST /stations

Create a station.

**Request body:**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `station_id` | string (UUID v4) | yes | Must be unique. Caller provides this — use `uuidgen` or equivalent. |
| `station_code` | string | yes | Lowercase ASCII alphanumeric only (`a-z`, `0-9`). No hyphens, underscores, or spaces. Must be unique. |
| `station_name` | string | yes | Display name. Max 255 chars. |
| `area` | number | yes | Station area in m². Used for rainfall calculations. |
| `runoff` | number | yes | Runoff coefficient. Min 0, max 1. |
| `rain_to_rise_delay` | number | yes | Seconds of delay before rain raises water level. Min 0. |
| `passive_drainage_rate` | number | yes | Natural drainage rate in cm/second. Min 0. |
| `simulate_mode` | boolean | no | `true` = realistic physics mode. Default: `true`. Stored as `"1"`/`"0"`. |
| `is_enabled` | boolean | no | Default: `true`. |
| `mqtt_targets` | array of strings | no | MQTT cluster names (e.g., `["dev-cluster", "prod-cluster"]`). |

```bash
curl -s -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "station_id": "550e8400-e29b-41d4-a716-446655440000",
    "station_code": "e2etest001",
    "station_name": "E2E Test Station",
    "area": 10000,
    "runoff": 0.3,
    "rain_to_rise_delay": 15,
    "passive_drainage_rate": 0.05,
    "simulate_mode": true,
    "mqtt_targets": ["dev-cluster"]
  }' \
  http://127.0.0.1:8000/api/v1/stations \
  | python3 -m json.tool
```

**Response (201):**
```json
{
  "data": {
    "station_id": "550e8400-e29b-41d4-a716-446655440000",
    "station_code": "e2etest001",
    "station_name": "E2E Test Station",
    "is_enabled": true,
    "area": 10000,
    "runoff": 0.3,
    "rain_to_rise_delay": 15,
    "passive_drainage_rate": 0.05,
    "simulate_mode": "1",
    "mqtt_targets": ["dev-cluster"],
    "devices_count": 0,
    "created_at": "2026-02-20T10:00:00.000000Z",
    "updated_at": "2026-02-20T10:00:00.000000Z"
  }
}
```

---

### PUT /stations/{station_id}

Update a station. `station_id` and `station_code` are **immutable** — they cannot be changed after creation.

**Mutable fields:** `station_name`, `area`, `runoff`, `rain_to_rise_delay`, `passive_drainage_rate`, `simulate_mode`, `is_enabled`, `mqtt_targets`

All fields are optional (partial update). Fields not included in the request retain their current values.

```bash
curl -s -X PUT \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "station_name": "E2E Test Station (Updated)",
    "is_enabled": false
  }' \
  "http://127.0.0.1:8000/api/v1/stations/550e8400-e29b-41d4-a716-446655440000" \
  | python3 -m json.tool
```

**Response (200):** Same shape as POST response.

---

### DELETE /stations/{station_id}

Delete a station and all its devices (cascade delete).

```bash
curl -s -X DELETE \
  -H "Authorization: Bearer $TOKEN" \
  "http://127.0.0.1:8000/api/v1/stations/550e8400-e29b-41d4-a716-446655440000" \
  -w "\nHTTP %{http_code}\n"
```

**Response (204):** Empty body.

---

## 6. Devices

### GET /devices

List all devices across all stations. Always includes `station_id`, `station_code`, and `template_id`.

```bash
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  http://127.0.0.1:8000/api/v1/devices \
  | python3 -m json.tool
```

**Response (200):**
```json
{
  "data": [
    {
      "device_id": "e2e-pump-001",
      "station_id": "550e8400-e29b-41d4-a716-446655440000",
      "station_code": "e2etest001",
      "template_id": "WATER_PUMP_v1",
      "commu_id": "E2ETEST001-001-WATERPUMP",
      "device_name": "E2E Pump 1",
      "measurement": "WATER_PUMP",
      "type": null,
      "is_offline": false,
      "overrides_json": [],
      "created_at": "2026-02-20T10:00:00.000000Z",
      "updated_at": "2026-02-20T10:00:00.000000Z"
    }
  ]
}
```

---

### GET /devices/{device_id}

Show a device by its `device_id` string.

```bash
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  "http://127.0.0.1:8000/api/v1/devices/e2e-pump-001" \
  | python3 -m json.tool
```

**Response (200):** Same shape as single item in the list response.

---

### POST /devices

Create a device. `commu_id` is auto-generated from the station's `station_code` and the template's measurement key. It is never accepted as input.

**Request body:**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `station_id` | string (UUID v4) | yes | UUID of the parent station. Must exist. |
| `template_id` | string | yes | Template identifier string (e.g., `WATER_PUMP_v1`). Must exist. |
| `device_id` | string | yes | Unique identifier for this device. Caller-supplied. Max 255 chars. |
| `device_name` | string | yes | Display name. Max 255 chars. |
| `is_offline` | boolean | no | Default: `false`. |

**commu_id generation:** The server calls `CommuIdGenerator::generate()` which produces `{STATION_CODE}-{NNN}-{MEASUREMENT_KEY}`. The running number (`NNN`) is scoped per station per measurement key and auto-increments. See [REQ-CID-001 in WEB-UI-REQUIREMENTS.md](./WEB-UI-REQUIREMENTS.md#req-cid-001-auto-generation-formula) for the full formula.

**measurement / type:** Auto-populated from the selected template's `config_json`. Not accepted as input.

```bash
curl -s -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "station_id": "550e8400-e29b-41d4-a716-446655440000",
    "template_id": "WATER_PUMP_v1",
    "device_id": "e2e-pump-001",
    "device_name": "E2E Pump 1"
  }' \
  http://127.0.0.1:8000/api/v1/devices \
  | python3 -m json.tool
```

**Response (201):**
```json
{
  "data": {
    "device_id": "e2e-pump-001",
    "station_id": "550e8400-e29b-41d4-a716-446655440000",
    "station_code": "e2etest001",
    "template_id": "WATER_PUMP_v1",
    "commu_id": "E2ETEST001-001-WATERPUMP",
    "device_name": "E2E Pump 1",
    "measurement": "WATER_PUMP",
    "type": null,
    "is_offline": false,
    "overrides_json": [],
    "created_at": "2026-02-20T10:00:00.000000Z",
    "updated_at": "2026-02-20T10:00:00.000000Z"
  }
}
```

---

### PUT /devices/{device_id}

Update a device. `station_id`, `template_id`, `device_id`, and `commu_id` are **immutable**.

**Mutable fields:** `device_name`, `is_offline`, `overrides_json`

```bash
curl -s -X PUT \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "device_name": "E2E Pump 1 (Offline)",
    "is_offline": true
  }' \
  "http://127.0.0.1:8000/api/v1/devices/e2e-pump-001" \
  | python3 -m json.tool
```

**Response (200):** Same shape as POST response.

---

### DELETE /devices/{device_id}

Delete a device.

```bash
curl -s -X DELETE \
  -H "Authorization: Bearer $TOKEN" \
  "http://127.0.0.1:8000/api/v1/devices/e2e-pump-001" \
  -w "\nHTTP %{http_code}\n"
```

**Response (204):** Empty body.

---

## 7. Templates

Read-only. Templates are pre-seeded and not modifiable via the API.

### GET /templates

List all device templates. Includes `devices_count`.

```bash
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  http://127.0.0.1:8000/api/v1/templates \
  | python3 -m json.tool
```

**Response (200):**
```json
{
  "data": [
    {
      "template_id": "WATER_PUMP_v1",
      "template_name": "Water Pump v1",
      "measurement": "WATER_PUMP",
      "type": null,
      "config_json": { "...": "..." },
      "devices_count": 3,
      "created_at": "2026-02-01T00:00:00.000000Z",
      "updated_at": "2026-02-01T00:00:00.000000Z"
    }
  ]
}
```

---

### GET /templates/{template_id}

Show a template by its `template_id` string. The identifier is case-sensitive.

```bash
curl -s \
  -H "Authorization: Bearer $TOKEN" \
  "http://127.0.0.1:8000/api/v1/templates/WATER_PUMP_v1" \
  | python3 -m json.tool
```

**Response (200):** Same shape as single item in the list response.

**Known template IDs:**

| template_id | measurement | type |
|-------------|-------------|------|
| `WATER_GATE_v1` | `WATER_GATE` | — |
| `WATER_PUMP_v1` | `WATER_PUMP` | — |
| `MOBILE_PUMP_v1` | `MOBILE_PUMP` | — |
| `WATER_LEVEL_SENSOR_v1` | `MEASUREMENT_DEVICE` | `WATER_LEVEL` |
| `RAINFALL_SENSOR_v1` | `MEASUREMENT_DEVICE` | `RAINFALL` |
| `WATER_QUALITY_SENSOR_v1` | `MEASUREMENT_DEVICE` | `WATER_QUALITY` |

---

## 8. Deploy

Trigger config export and optionally reload Node-RED.

### POST /deploy

Export `managed_config.json` and optionally reload Node-RED.

**Request body:**

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| `reload_nodered` | boolean | no | Default: `true`. Pass `false` to skip the HTTP call to Node-RED (use in CI/test environments). |

```bash
# Export only — no Node-RED reload (safe for CI)
curl -s -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"reload_nodered": false}' \
  http://127.0.0.1:8000/api/v1/deploy \
  | python3 -m json.tool
```

**Response (200):**
```json
{
  "success": true,
  "message": "Deployment completed successfully",
  "logs": [
    "Step 1: Exporting database to managed_config.json...",
    "✓ Exported 3 stations, 6 templates",
    "  → /path/to/config/managed_config.json",
    "✓ CCTV config reload triggered successfully",
    "Step 2: Triggering Node-RED config reload...",
    "✓ Node-RED config reload triggered successfully",
    "",
    "Step 3: Fetching pod logs for verification...",
    "✓ Node-RED logs:",
    "  [info] Device Templates loaded: 6",
    "✓ CCTV Simulator logs:",
    "  Reload trigger detected. Forcing config reload."
  ]
}
```

The `logs` array contains step-by-step deployment output. When `reload_nodered` is `false`, the Node-RED trigger step is skipped. When running outside Kubernetes the pod log entries will be absent (the K8s log fetch returns an error that is surfaced as a warning line, not a failure).

---

### POST /deploy/export

Export config only. Does not reload Node-RED. Returns template and station counts.

```bash
curl -s -X POST \
  -H "Authorization: Bearer $TOKEN" \
  http://127.0.0.1:8000/api/v1/deploy/export \
  | python3 -m json.tool
```

**Response (200):**
```json
{
  "success": true,
  "message": "Configuration exported successfully",
  "file": "/path/to/config/managed_config.json",
  "stats": {
    "templates": 6,
    "stations": 3
  }
}
```

The `file` field contains the absolute path where the config was written. In Docker/K8s environments this is `/shared-data/managed_config.json`; locally it is `{project-root}/config/managed_config.json`.

**Config output format (`managed_config.json`):**
```json
{
  "meta": {
    "version": "1.0",
    "exported_at": "2026-02-20T10:00:00+00:00",
    "exported_by": "Laravel Web UI"
  },
  "device_templates": {
    "WATER_PUMP_v1": { "...": "..." }
  },
  "stations": {
    "e2etest001": {
      "station_id": "550e8400-e29b-41d4-a716-446655440000",
      "station_code": "e2etest001",
      "station_name": "E2E Test Station",
      "enabled": true,
      "devices": [
        {
          "template": "WATER_PUMP_v1",
          "id": "e2e-pump-001",
          "commu_id": "001-WATERPUMP",
          "device_name": "E2E Pump 1",
          "offline": false
        }
      ],
      "area": 10000,
      "runoff": 0.3,
      "rain_to_rise_delay": 15,
      "passive_drainage_rate": 0.05,
      "simulate_mode": true,
      "mqtt_targets": ["dev-cluster"]
    }
  }
}
```

Note: `commu_id` in the exported config is the short form (without station prefix) because Node-RED prepends the station prefix internally. The full MQTT serial used at runtime is still `E2ETEST001-001-WATERPUMP`.

---

## 9. Error Reference

### 401 — Unauthenticated

```json
{ "message": "Unauthenticated." }
```

Cause: Missing `Authorization` header, or token is invalid/deleted.

### 404 — Not Found

```json
{ "message": "No query results for model [App\\Models\\Station]." }
```

Cause: The identifier supplied does not match any record. Always returned as JSON (not HTML) due to `ForceJsonResponse` middleware.

### 422 — Validation Error

```json
{
  "message": "The station code field must only contain ASCII letters and numbers.",
  "errors": {
    "station_code": [
      "The station code field must only contain ASCII letters and numbers."
    ]
  }
}
```

**Common validation errors:**

| Scenario | Field | Message |
|----------|-------|---------|
| `station_id` is not UUID v4 | `station_id` | "The station id field must be a valid UUID." |
| `station_id` already exists | `station_id` | "The station id has already been taken." |
| `station_code` already exists | `station_code` | "The station code has already been taken." |
| `station_code` contains hyphens or uppercase | `station_code` | "The station code field must only contain ASCII letters and numbers." |
| Station UUID not found (device create) | `station_id` | "Station not found." |
| Template ID not found (device create) | `template_id` | "Template not found." |
| `device_id` already exists | `device_id` | "The device id has already been taken." |
| `commu_id` collision (rare) | `commu_id` | "A device with serial number {commu_id} already exists." |

### 500 — Server Error

```json
{
  "success": false,
  "message": "Failed to write configuration file."
}
```

Cause: Deploy endpoint failed to write `managed_config.json` (e.g., file permission issue).

---

## 10. CI / E2E Workflow

The API is designed to support automated test pipelines. A typical Jenkins / CI job follows this pattern:

**1. Setup — create test resources with deterministic IDs:**

```bash
TOKEN="1|a1b2c3d4e5f6..."
BASE="http://127.0.0.1:8000/api/v1"
STATION_UUID="550e8400-e29b-41d4-a716-446655440000"

# Create station
curl -sf -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d "{
    \"station_id\": \"$STATION_UUID\",
    \"station_code\": \"e2etest001\",
    \"station_name\": \"CI Test Station\",
    \"area\": 10000,
    \"runoff\": 0.3,
    \"rain_to_rise_delay\": 15,
    \"passive_drainage_rate\": 0.05,
    \"simulate_mode\": true,
    \"mqtt_targets\": [\"dev-cluster\"]
  }" \
  "$BASE/stations"

# Add a water pump
curl -sf -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d "{
    \"station_id\": \"$STATION_UUID\",
    \"template_id\": \"WATER_PUMP_v1\",
    \"device_id\": \"ci-pump-001\",
    \"device_name\": \"CI Pump 1\"
  }" \
  "$BASE/devices"

# Add a water gate
curl -sf -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d "{
    \"station_id\": \"$STATION_UUID\",
    \"template_id\": \"WATER_GATE_v1\",
    \"device_id\": \"ci-gate-001\",
    \"device_name\": \"CI Gate 1\"
  }" \
  "$BASE/devices"

# Export config so Node-RED picks it up
curl -sf -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"reload_nodered": true}' \
  "$BASE/deploy"
```

**2. Run tests** against the simulator with known MQTT serials:
- `E2ETEST001-001-WATERPUMP`
- `E2ETEST001-001-WATERGATE`

**3. Teardown — delete the station (cascades to all its devices):**

```bash
curl -sf -X DELETE \
  -H "Authorization: Bearer $TOKEN" \
  "$BASE/stations/$STATION_UUID" \
  -w "\nHTTP %{http_code}\n"
```

**Key properties of this pattern:**
- `station_id` is a UUID the CI system generates and owns — no collision risk across environments.
- `station_code` drives MQTT serial prefixes — deterministic and testable.
- Delete is a single call that removes the station and all its devices.
- `"reload_nodered": false` skips the Node-RED HTTP call in unit/integration test environments where Node-RED is not running.

---

## Document History

| Version | Date | Changes |
|---------|------|---------|
| 1.0.1 | 2026-02-20 | Corrected deploy/export response (added `file` field, fixed message wording); corrected deploy response (`message` wording, `logs` is a string array not empty); added `meta` and `device_templates` top-level keys to config output format; added station field-level properties to config output; corrected `runoff` validation max (was undocumented, is `max:1`) |
| 1.0 | 2026-02-20 | Initial specification (v4.31) |

---

**End of REST API Specification**
