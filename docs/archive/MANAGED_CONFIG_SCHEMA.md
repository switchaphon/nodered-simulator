# Managed Config Schema Documentation

This document describes the JSON schema for `managed_config.json`, which is the master configuration file exported from the Laravel web application's SQLite database.

## Purpose

The `managed_config.json` file serves as an intermediate format that:
1. Is exported from the Laravel application's SQLite database
2. Is converted by `convert-json-to-configuration.js` into Node-RED compatible files
3. Contains all device templates and station configurations in a single, flat structure

## File Structure

```json
{
  "meta": {
    "version": "1.0.0",
    "exported_at": "2025-10-11T10:30:00.000Z",
    "exported_by": "Web UI Manager"
  },
  "device_templates": {
    "TEMPLATE_ID": { ... }
  },
  "stations": {
    "STATION_ID": { ... }
  }
}
```

## Schema Definition

### Root Object

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `meta` | Object | Yes | Metadata about the export |
| `device_templates` | Object | Yes | Dictionary of device templates keyed by template ID |
| `stations` | Object | Yes | Dictionary of stations keyed by station ID |

### Meta Object

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `version` | String | Yes | Schema version (semantic versioning) |
| `exported_at` | String | Yes | ISO 8601 timestamp of export |
| `exported_by` | String | No | Source of the export (e.g., "Web UI Manager") |

### Device Template Object

Each device template is keyed by its unique template ID (e.g., `WATER_GATE_v1`).

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `template_name` | String | Yes | Human-readable name |
| `measurement` | String | Yes | Measurement type (e.g., "WATER_GATE", "MEASUREMENT_DEVICE") |
| `type` | String or null | Yes | Sub-type for measurement devices (e.g., "WATER_LEVEL", "RAINFALL") or null |
| `version` | Number | Yes | Template version number |
| `sensors` | Object | Yes | Dictionary of sensor configurations keyed by sensor key |

#### Sensor Configuration Object (in Template)

Each sensor in a template has the following structure:

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `initial_value` | Number or String | No | Default initial value for the sensor |
| `min` | Number | Yes | Minimum allowed value |
| `max` | Number | Yes | Maximum allowed value |
| `rate_per_hour` | Number | No | Default rate of change per hour |
| `position` | String | No | Position for water level sensors ("inside" or "outside") |

### Station Object

Each station is keyed by its unique station ID.

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `station_name` | String | Yes | Human-readable station name |
| `devices` | Array | Yes | Array of device instances for this station |
| `runoff` | Number | No | Rainfall runoff coefficient (0-1), default: 0.3 |
| `rain_to_rise_delay` | Number | No | Minutes delay for rainfall impact, default: 15 |
| `passive_drainage_rate` | Number | No | Passive drainage rate in m³/s, default: 0.05 |
| `mqtt_targets` | Array | Yes | Array of MQTT broker cluster names |
| `simulate_mode` | Boolean | Yes | True for physics-based simulation, false for testing mode |

#### Device Instance Object (in Station)

Each device in a station's devices array has the following structure:

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `template` | String | Yes | Reference to template ID (must exist in device_templates) |
| `id` | String | Yes | Unique device ID (UUID) |
| `commu_id` | String | Yes | Communication ID (e.g., "001-WATERLEVEL") |
| `device_name` | String | No | Human-readable device name (used in UI only) |
| `bias_factor` | Number | No | Tendency to return to initial value (0-1), default: 0.1 |
| `override_sensors` | Object | No | Dictionary of sensor overrides keyed by sensor key |
| `offline` | Boolean | Yes | True if device is offline, false if online |
| `offline_sensors` | Array | Yes | Array of sensor keys that should be simulated as offline |

#### Sensor Override Object (in Device)

Each sensor override can include any of these fields:

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `initial_value` | Number or String | No | Override initial value |
| `min` | Number | No | Override minimum value |
| `max` | Number | No | Override maximum value |
| `rate_per_hour` | Number | No | Override rate of change |
| `position` | String | No | Override position ("inside" or "outside") |
| `situation` | Array | No | Array of time-based behavior rules |

#### Situation Object (in Sensor Override)

Each situation defines time-based behavior for a sensor:

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `from` | String | Yes | Start time in "HH:MM" format (24-hour) |
| `to` | String | Yes | End time in "HH:MM" format (24-hour) |
| `case` | String | Yes | Behavior case (e.g., "up", "down", "stable", "alert", "burst") |
| `rate_per_hour` | Number | No | Rate of change for this time period |

## Example

See `managed_config.example.json` for a complete working example.

## Conversion Process

The conversion script (`convert-json-to-configuration.js`) performs the following:

1. Reads `managed_config.json`
2. Validates the schema
3. Generates `functions/devices-template.js`:
   - Adds Node-RED function node header
   - Converts `device_templates` to JavaScript object
   - Adds flow context setter
4. Generates `functions/stations-configuration.js`:
   - Adds Node-RED function node header
   - Converts `stations` to JavaScript object
   - Resolves device template references
   - Adds flow context setter

## Notes

- All station IDs must be lowercase
- Template IDs should follow naming convention: `TYPE_v{VERSION}`
- Device IDs should be unique UUIDs
- Communication IDs should follow pattern: `NNN-DEVICETYPE`
- Time formats must be "HH:MM" in 24-hour format
- All number values should be numeric (not strings)
- Boolean values must be true/false (not 1/0 or "true"/"false")

## Validation Rules

The conversion script validates:
- Required fields are present
- Template references exist
- Time formats are valid
- Numeric values are within reasonable ranges
- No duplicate IDs (devices, stations, templates)

## Version History

- v1.0.0 (2025-10-11) - Initial schema definition
