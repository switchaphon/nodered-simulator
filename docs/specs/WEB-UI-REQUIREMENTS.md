# Web UI Requirements Specification

**Project:** Node-RED Simulator - Web Configuration Manager
**Version:** 1.0
**Date:** February 5, 2026
**Purpose:** TDD-ready requirement specification for the Laravel Web UI

---

## Table of Contents

1. [Station Management](#1-station-management)
2. [Device Management](#2-device-management)
3. [Communication ID Auto-Generation](#3-communication-id-auto-generation)
4. [Sensor Management](#4-sensor-management)
5. [Deploy & Export](#5-deploy--export)
6. [UI Design & Styling](#6-ui-design--styling)
7. [Appendix: Lookup Tables](#appendix-lookup-tables)

---

## 1. Station Management

### 1.1 Create Station

**Route:** `POST /stations`
**View:** `stations/create.blade.php`

#### REQ-STA-001: Station Creation Form Fields

The create station form MUST include the following fields:

| Field                   | Type     | Required | Validation                                   | Default        |
| ----------------------- | -------- | -------- | -------------------------------------------- | -------------- |
| `station_id`            | text     | yes      | unique, lowercase, alphanumeric + underscore | —              |
| `station_name`          | text     | yes      | max 255 chars                                | —              |
| `area`                  | number   | yes      | positive integer, min 1                      | 10000          |
| `runoff`                | number   | yes      | decimal 0.0–1.0                              | 0.3            |
| `rain_to_rise_delay`    | number   | yes      | positive integer, min 0                      | 15             |
| `passive_drainage_rate` | number   | yes      | positive decimal, min 0                      | 0.05           |
| `mqtt_targets`          | text     | yes      | comma-separated list                         | `dev-cluster`  |
| `simulate_mode`         | checkbox | no       | boolean                                      | true (checked) |

#### REQ-STA-002: Redirect After Station Creation

- **Given** a user submits a valid station creation form
- **When** the station is successfully saved
- **Then** the user MUST be redirected to the newly created station's detail page (`GET /stations/{id}`)
- **And** a success flash message MUST be displayed

#### REQ-STA-003: Station ID Auto-Lowercase

- **Given** a user enters a `station_id` value
- **When** the value contains uppercase characters
- **Then** the system MUST convert the `station_id` to lowercase before saving

### 1.2 Station Detail Page

**Route:** `GET /stations/{id}`
**View:** `stations/show.blade.php`

#### REQ-STA-010: Station Detail Display

The station detail page MUST display:

- Station ID
- Station Name
- Configuration parameters (area, runoff, rain_to_rise_delay, passive_drainage_rate, simulate_mode, mqtt_targets)
- List of devices belonging to this station (as device cards)
- "Add Device" button
- "Edit Station" button
- "Delete Station" button

#### REQ-STA-011: Add Device Button Context

- **Given** a user is on a station detail page for station `S`
- **When** the user clicks "Add Device"
- **Then** the user MUST be navigated to the device creation form with station `S` pre-selected
- **And** the station selection field MUST NOT be editable (station is locked to `S`)

### 1.3 Edit Station

#### REQ-STA-020: Edit Station Redirect

- **Given** a user submits a valid station edit form
- **When** the station is successfully updated
- **Then** the user MUST be redirected to the station detail page (`GET /stations/{id}`)

### 1.4 Delete Station

#### REQ-STA-030: Cascade Delete

- **Given** a user deletes a station
- **When** the station has associated devices
- **Then** all associated devices MUST be deleted (cascade)
- **And** the user MUST be redirected to the station list page

---

## 2. Device Management

### 2.1 Create Device

**Route:** `POST /devices`
**View:** `devices/create.blade.php`

#### REQ-DEV-001: Device Creation Form Fields

The create device form MUST include the following fields:

| Field                | Type           | Required | Editable | Notes                                                                          |
| -------------------- | -------------- | -------- | -------- | ------------------------------------------------------------------------------ |
| `station_id`         | hidden/display | yes      | **no**   | Pre-filled from parent station, displayed as read-only text                    |
| `device_template_id` | dropdown       | yes      | yes      | List of all available device templates                                         |
| `device_name`        | text           | yes      | yes      | Free-text device name                                                          |
| `commu_id`           | text (display) | yes      | **no**   | Auto-generated (see [REQ-CID-001](#req-cid-001-auto-generation-formula))       |
| `is_offline`         | checkbox       | no       | yes      | Default: unchecked (online)                                                    |
| `disable_abort`      | checkbox       | no       | yes      | Only visible when selected template is `WATER_GATE_v1`. Default: unchecked (0) |

#### REQ-DEV-002: Station Pre-Selection (No Re-Selection)

- **Given** the user navigates to the device creation form from a station detail page
- **When** the form loads
- **Then** the `station_id` MUST be pre-filled with the parent station
- **And** the station field MUST be read-only (not a selectable dropdown)
- **And** the station name MUST be displayed as label text for context

#### REQ-DEV-003: Redirect After Device Creation

- **Given** a user submits a valid device creation form for station `S`
- **When** the device is successfully saved
- **Then** the user MUST be redirected to station `S`'s detail page (`GET /stations/{S.id}`)
- **And** a success flash message MUST be displayed
- **And** the newly created device MUST appear in the station's device list

#### REQ-DEV-004: Auto-Populate Sensors From Template

- **Given** a user selects a `device_template_id`
- **When** the device is created
- **Then** the device MUST inherit all sensor definitions from the selected template
- **And** the inherited sensor values (initial_value, min, max) MUST be stored as the device's default sensor configuration
- **And** these values MUST be visible on the device detail page

#### REQ-DEV-005: disable_abort Field Visibility

- **Given** a user is on the device creation form
- **When** the selected template measurement is `WATER_GATE`
- **Then** the `disable_abort` checkbox MUST be visible
- **When** the selected template measurement is NOT `WATER_GATE`
- **Then** the `disable_abort` checkbox MUST be hidden

### 2.2 Device Detail Page

**Route:** `GET /devices/{id}`
**View:** `devices/show.blade.php`

#### REQ-DEV-010: Device Detail Display

The device detail page MUST display:

- Device Name
- Device ID (UUID)
- Communication ID
- Template name and measurement type
- Parent station (link)
- Online/Offline status
- disable_abort value (for WATER_GATE devices)
- Sensor table (see [Section 4](#4-sensor-management))

### 2.3 Edit Device

#### REQ-DEV-020: Edit Device Redirect

- **Given** a user submits a valid device edit form
- **When** the device is successfully updated
- **Then** the user MUST be redirected to the device detail page

#### REQ-DEV-021: Position Field for WATERLEVEL Devices

**Added 2026-02-06**

- **Given** a user is editing a device with template type `WATER_LEVEL`
- **When** the edit form is displayed
- **Then** a "position" field MUST be visible as a checkbox
- **And** the checkbox label MUST display "position: outside // default: inside"
- **And** when unchecked (default), the position is "inside"
- **And** when checked, the position is "outside"
- **And** the position value MUST be stored in `overrides_json['position']`
- **And** the position field MUST NOT be displayed for non-WATERLEVEL devices

### 2.4 Delete Device

#### REQ-DEV-030: Delete Device Redirect

- **Given** a user deletes a device from station `S`
- **When** the device is successfully deleted
- **Then** the user MUST be redirected to station `S`'s detail page

---

## 3. Communication ID Auto-Generation

### REQ-CID-001: Auto-Generation Formula

The Communication ID (`commu_id`) MUST be auto-generated using the formula:

```
{STATION-ID}-{NNN}-{MEASUREMENT_KEY}
```

Where:

- `{STATION-ID}` = uppercase station_id (e.g., `STATION999`)
- `{NNN}` = 3-digit zero-padded running number (001, 002, 003, ...)
- `{MEASUREMENT_KEY}` = uppercase measurement suffix derived from the device template (see [REQ-CID-003](#req-cid-003-measurement-key-lookup))

**Examples:**

| Template                | Measurement        | Type          | commu_id (Updated 2026-02-06) |
| ----------------------- | ------------------ | ------------- | ----------------------------- |
| WATER_GATE_v1           | WATER_GATE         | —             | `STATION001-001-WATERGATE`    |
| WATER_PUMP_v1           | WATER_PUMP         | —             | `STATION001-001-WATERPUMP`    |
| MOBILE_PUMP_v1          | MOBILE_PUMP        | —             | `STATION001-001-MOBILEPUMP`   |
| WATER_LEVEL_SENSOR_v1   | MEASUREMENT_DEVICE | WATER_LEVEL   | `STATION001-001-WATERLEVEL`   |
| RAINFALL_SENSOR_v1      | MEASUREMENT_DEVICE | RAINFALL      | `STATION001-001-RAINFALL`     |
| WATER_QUALITY_SENSOR_v1 | MEASUREMENT_DEVICE | WATER_QUALITY | `STATION001-001-WATERQUALITY` |

### REQ-CID-002: Running Number Scope and Calculation

- The running number MUST be scoped **per station, per measurement key**
- The running number MUST be calculated based on the highest existing number for that measurement key within the station

**Calculation logic:**

```
1. Query all devices in the target station with the same measurement key
2. Extract the numeric prefix from each commu_id (e.g., "003" from "003-WATERPUMP")
3. Find the maximum number
4. New running number = max + 1
5. If no existing devices, start at 001
```

**Example:**

| Existing devices in station001                                       | Next commu_id for new WATER_PUMP (Updated 2026-02-06) |
| -------------------------------------------------------------------- | ----------------------------------------------------- |
| (none)                                                               | `STATION001-001-WATERPUMP`                            |
| `STATION001-001-WATERPUMP`                                           | `STATION001-002-WATERPUMP`                            |
| `STATION001-001-WATERPUMP`, `STATION001-002-WATERPUMP`               | `STATION001-003-WATERPUMP`                            |
| `STATION001-001-WATERPUMP`, `STATION001-003-WATERPUMP` (002 deleted) | `STATION001-004-WATERPUMP`                            |

### REQ-CID-003: Measurement Key Lookup

The measurement key MUST be derived from the device template as follows:

1. Read the `measurement` field from the template's `config_json`
2. **If** `measurement` = `MEASUREMENT_DEVICE`, use the `type` field instead
3. Remove all underscores from the resolved key
4. Convert to UPPERCASE

**Lookup logic (pseudocode):**

```
function getMeasurementKey(template):
    measurement = template.config_json.measurement
    if measurement == "MEASUREMENT_DEVICE":
        key = template.config_json.type
    else:
        key = measurement
    return key.replace("_", "").toUpperCase()
```

### REQ-CID-004: Uppercase Enforcement

- The entire `commu_id` MUST always be stored in UPPERCASE
- If any part of the generated ID contains lowercase characters, it MUST be converted to uppercase before saving

### REQ-CID-005: commu_id Field is Read-Only

- **Given** a user is on the device creation form
- **When** the user selects a device template
- **Then** the `commu_id` field MUST be auto-populated with the generated value
- **And** the `commu_id` field MUST NOT be editable by the user

### REQ-CID-006: commu_id Recalculation on Template Change

- **Given** a user is on the device creation form and has selected a template
- **When** the user changes the selected device template
- **Then** the `commu_id` MUST be recalculated using the new template's measurement key
- **And** the running number MUST be recalculated based on the new measurement key's count within the station

### REQ-CID-007: Serial Number = Communication ID

**Updated 2026-02-06**: Serial number IS the communication ID (they are the same).

The full device serial number used in MQTT is the `commu_id`:

```
{STATION_ID}-{NNN}-{MEASUREMENT_KEY}
```

- `STATION_ID` = uppercase station_id (e.g., `TESTSTATION001`)
- `NNN` = 3-digit zero-padded running number (001, 002, 003, ...)
- `MEASUREMENT_KEY` = uppercase measurement suffix (e.g., `WATERLEVEL`)
- Full serial/commu_id: `TESTSTATION001-001-WATERLEVEL`

**Legacy Migration**: For old devices with short-format commu_id (`001-WATERLEVEL`), the Device model's `serial` accessor automatically prepends the station prefix for backward compatibility.

---

## 4. Sensor Management

### 4.1 Sensor Display on Device Detail

#### REQ-SEN-001: Sensor Table

The device detail page MUST display a sensor table with the following columns:

| Column        | Description                                  |
| ------------- | -------------------------------------------- |
| Sensor Key    | The sensor name (e.g., `SENSOR_WATER_LEVEL`) |
| Initial Value | Template default or overridden value         |
| Min           | Template default or overridden min           |
| Max           | Template default or overridden max           |
| Rate/Hour     | Override rate_per_hour (if set)              |
| Status        | "Default", "Overridden", or "Offline"        |
| Actions       | Edit (inline) / Toggle Offline               |

#### REQ-SEN-002: Sensor Source Indication

- **Given** a sensor has no override
- **Then** the Status column MUST display "Default"
- **And** the values shown MUST be from the device template

- **Given** a sensor has an override in `overrides_json.override_sensors`
- **Then** the Status column MUST display "Overridden"
- **And** the values shown MUST be from the override (merged with template defaults for any missing fields)

- **Given** a sensor key is listed in `overrides_json.offline_sensors`
- **Then** the Status column MUST display "Offline"
- **And** the row MUST be visually distinguished (e.g., muted/grayed out)

### 4.2 Sensor Override Editing (Inline)

#### REQ-SEN-010: Inline Edit Trigger

- **Given** a user is on a device detail page
- **When** the user clicks the edit action on a sensor row
- **Then** the row MUST transform into an inline edit form
- **And** the following fields MUST be editable:

| Field           | Type   | Validation                  |
| --------------- | ------ | --------------------------- |
| `initial_value` | number | any numeric value           |
| `min`           | number | must be ≤ initial_value     |
| `max`           | number | must be ≥ initial_value     |
| `rate_per_hour` | number | any numeric value, optional |

#### REQ-SEN-011: Save Sensor Override

- **Given** a user edits sensor values inline and clicks Save
- **When** the values differ from the template defaults
- **Then** the values MUST be stored in the device's `overrides_json.override_sensors.{SENSOR_KEY}`
- **And** the Status column MUST update to "Overridden"

#### REQ-SEN-012: Reset Sensor to Default

- **Given** a sensor has an override
- **When** the user clicks a "Reset to Default" action
- **Then** the override entry MUST be removed from `overrides_json.override_sensors`
- **And** the sensor MUST revert to template default values
- **And** the Status column MUST update to "Default"

#### REQ-SEN-013: Allow Custom Values Different From Template

- **Given** a device template defines sensor `SENSOR_X` with `initial_value: 0, min: 0, max: 100`
- **When** a user overrides it to `initial_value: 50, min: -10, max: 200`
- **Then** the system MUST accept and store these custom values
- **And** the device MUST use the overridden values instead of template defaults

### 4.3 Offline Sensor Toggle

#### REQ-SEN-020: Toggle Individual Sensor Offline

- **Given** a user is on the device detail page
- **When** the user clicks the "Toggle Offline" action on a specific sensor
- **Then** the sensor key MUST be added to `overrides_json.offline_sensors` array
- **And** the Status column MUST update to "Offline"
- **And** the row MUST be visually distinguished

#### REQ-SEN-021: Toggle Individual Sensor Back Online

- **Given** a sensor is currently in the `offline_sensors` array
- **When** the user clicks the "Toggle Online" action
- **Then** the sensor key MUST be removed from `overrides_json.offline_sensors` array
- **And** the Status column MUST update to "Default" or "Overridden" (based on whether an override exists)

#### REQ-SEN-022: Offline Does Not Remove Overrides

- **Given** a sensor has both an override AND is marked offline
- **When** the sensor is toggled back online
- **Then** the override values MUST still be preserved
- **And** the Status column MUST display "Overridden"

### 4.4 Situation (Time-Based Scenario) Editor

#### REQ-SEN-030: Situation Table Display

- **Given** a sensor has situation entries in `overrides_json.override_sensors.{KEY}.situation`
- **Then** a situation sub-table MUST be displayed below the sensor row with columns:

| Column    | Description                         |
| --------- | ----------------------------------- |
| From      | Start time (HH:MM format, 24h)      |
| To        | End time (HH:MM format, 24h)        |
| Case      | Scenario type (dropdown)            |
| Rate/Hour | Rate per hour value (if applicable) |
| Actions   | Edit / Delete row                   |

#### REQ-SEN-031: Situation Case Options by Device Type

The available case options in the dropdown MUST vary based on the device template type:

**WATER_LEVEL (measurement = MEASUREMENT_DEVICE, type = WATER_LEVEL):**

| Case     | Description          | Has rate_per_hour |
| -------- | -------------------- | ----------------- |
| `up`     | Water level rising   | yes               |
| `down`   | Water level dropping | yes               |
| `stable` | Water level constant | no                |

**RAINFALL (measurement = MEASUREMENT_DEVICE, type = RAINFALL):**

| Case      | Description      | Has rate_per_hour |
| --------- | ---------------- | ----------------- |
| `dry`     | No rainfall      | no                |
| `light`   | Light rainfall   | yes               |
| `medium`  | Medium rainfall  | yes               |
| `heavy`   | Heavy rainfall   | yes               |
| `extreme` | Extreme rainfall | yes               |

**WATER_QUALITY (measurement = MEASUREMENT_DEVICE, type = WATER_QUALITY):**

| Case       | Description             | Has rate_per_hour |
| ---------- | ----------------------- | ----------------- |
| `normal`   | Normal quality readings | no                |
| `warning`  | Warning-level readings  | yes               |
| `critical` | Critical-level readings | yes               |

**Other device types (WATER_GATE, WATER_PUMP, MOBILE_PUMP):**
Situation editor is NOT available for these device types.

#### REQ-SEN-032: Add Situation Row

- **Given** a user is viewing a sensor that supports situations
- **When** the user clicks "Add Situation"
- **Then** a new row MUST appear with empty/default values
- **And** the From/To fields MUST accept time in HH:MM format
- **And** the Case field MUST be a dropdown with options from [REQ-SEN-031](#req-sen-031-situation-case-options-by-device-type)

#### REQ-SEN-033: rate_per_hour Conditional Display

- **Given** a situation row is being edited
- **When** the selected case does NOT have `rate_per_hour` (e.g., `stable`, `dry`, `normal`)
- **Then** the rate_per_hour field MUST be hidden or disabled
- **When** the selected case HAS `rate_per_hour`
- **Then** the rate_per_hour field MUST be visible and required

#### REQ-SEN-034: Delete Situation Row

- **Given** a situation row exists
- **When** the user clicks the delete action on that row
- **Then** the row MUST be removed from the `situation` array in `overrides_json`

#### REQ-SEN-035: Situation Validation

- The `from` time MUST be before the `to` time
- Time ranges within the same sensor SHOULD NOT overlap (warn the user if they do)
- At least one situation row SHOULD exist if the situation feature is enabled for a sensor

---

## 5. Deploy & Export

### REQ-DEP-001: Export to managed_config.json

- **Given** a user clicks "Deploy to Node-RED"
- **When** the export process runs
- **Then** the system MUST serialize all stations, devices, templates, and overrides into `managed_config.json`
- **And** the exported format MUST match the structure defined in `config/managed_config.json`

### REQ-DEP-002: Override Sensors in Export

- **Given** a device has sensor overrides
- **When** the device is exported
- **Then** the `override_sensors` field MUST contain only sensors that differ from template defaults
- **And** the `offline_sensors` array MUST contain only the sensor keys marked offline

### REQ-DEP-003: disable_abort in Export

- **Given** a WATER_GATE device has `disable_abort` set to 1
- **When** the device is exported
- **Then** the `disable_abort` field MUST be included in the device's export data

---

## 6. UI Design & Styling

**Added:** February 9, 2026 (v4.16)

The Web UI follows a **terminal/tech aesthetic** inspired by developer-focused tools, providing a professional, technical appearance.

### 6.1 Design System

#### REQ-UI-001: Color Scheme

| Token           | Light Mode             | Dark Mode            | Usage                 |
| --------------- | ---------------------- | -------------------- | --------------------- |
| Background      | `#EDF2F7` (gray-100)   | `#1A202C` (gray-900) | Page background       |
| Card Background | `#FFFFFF`              | `#2D3748` (gray-800) | Terminal cards        |
| Primary Accent  | `#ED8936` (orange-500) | `#ED8936`            | Buttons, hover states |
| Text Primary    | `#2D3748` (gray-800)   | `#E2E8F0` (gray-200) | Body text             |
| Text Muted      | `#718096` (gray-500)   | `#A0AEC0` (gray-400) | Secondary text        |

#### REQ-UI-002: Typography

- **Font Family:** `ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Monaco, Consolas, monospace`
- All text MUST use monospace fonts to maintain terminal aesthetic
- Font sizes follow standard scale (text-xs through text-xl)

### 6.2 Component Patterns

#### REQ-UI-010: Terminal Card Component

All content sections MUST be wrapped in terminal-style cards with:

- **Traffic light dots** (red, yellow, green) in top-left corner
- **Title bar** with optional filename/label
- **Badge** in top-right (e.g., "executable", "data", "config")
- **Border radius:** `0.5rem` (rounded-lg)
- **Hover effect:** Orange border glow on interactive cards

#### REQ-UI-011: Table Styling

Data tables MUST follow terminal styling:

- No visible borders between cells
- Subtle row hover effect (background color change)
- Column headers in lowercase with underscores (e.g., `station_id`, `mqtt_targets`)
- Monospace font throughout

#### REQ-UI-012: Button Patterns

| Type             | Style                             | Example         |
| ---------------- | --------------------------------- | --------------- |
| Primary Action   | Orange background, white text     | `+ new station` |
| Secondary Action | Ghost/outline with hover fill     | `$ search`      |
| Text Button      | Underline on hover, no background | `edit`, `reset` |
| Danger           | Red text, confirm before action   | `delete`        |

#### REQ-UI-013: Chip/Tag Component

Status indicators and labels use chips:

- **Neutral:** Gray background (MQTT targets)
- **Success:** Green background (online status)
- **Warning:** Yellow background (degraded)
- **Error:** Red background (offline)
- **Source chips:** "default" (gray) / "override" (orange)

### 6.3 Layout Patterns

#### REQ-UI-020: Page Structure

```
┌─────────────────────────────────────────────────────┐
│ Header: Logo | Navigation Tabs | Search | Deploy    │
├─────────────────────────────────────────────────────┤
│ Page Title: $ command-style                         │
│ Subtitle: Description text                          │
├─────────────────────────────────────────────────────┤
│ Filter Card (if applicable)                         │
├─────────────────────────────────────────────────────┤
│ Content Area (cards, tables, grids)                 │
├─────────────────────────────────────────────────────┤
│ Footer: Version | Status                            │
└─────────────────────────────────────────────────────┘
```

#### REQ-UI-021: Station Index Layout

- Filter card with search, mode dropdown, target-cluster dropdown
- Data table with columns: station_id, station_name, mqtt_targets (chips), devices, mode, updated_at
- Row click navigates to station detail

#### REQ-UI-022: Device Index Layout

- Grid of device cards (responsive: 1-4 columns based on viewport)
- Each card shows: device_name, commu_id, station link, status chip
- Card hover shows orange accent border

#### REQ-UI-023: Device Detail Layout

Two-column layout:

- **Left column:** Device configuration (JSON-style display)
- **Right column:** Station information card
- **Below:** Full-width sensors table

#### REQ-UI-024: Template Index Layout

- Filter bar with measurement and type dropdowns
- Search field for template name/ID
- Grid of template cards with hover effects

### 6.4 Interactive Elements

#### REQ-UI-030: Navigation

- Top navigation bar with terminal-style tab buttons
- Active tab highlighted with orange accent
- Global search modal (`⌘K` / `Ctrl+K` shortcut)

#### REQ-UI-031: Theme Toggle

- Moon icon for dark mode
- Sun icon for light mode
- Toggle button in header (right side)
- Theme preference persisted to localStorage

#### REQ-UI-032: Deploy Button

- Located in global header
- Shows confirmation dialog before executing
- Displays loading state during deployment

### 6.5 Responsive Behavior

#### REQ-UI-040: Breakpoints

| Breakpoint | Width          | Layout Changes               |
| ---------- | -------------- | ---------------------------- |
| Mobile     | < 640px        | Single column, stacked cards |
| Tablet     | 640px - 1024px | 2-column grids               |
| Desktop    | > 1024px       | Full multi-column layouts    |

---

## Appendix: Lookup Tables

### A.1 Measurement Key Mapping

| Template ID             | measurement        | type          | Resolved Key  | commu_id Suffix |
| ----------------------- | ------------------ | ------------- | ------------- | --------------- |
| WATER_GATE_v1           | WATER_GATE         | —             | WATER_GATE    | WATERGATE       |
| WATER_PUMP_v1           | WATER_PUMP         | —             | WATER_PUMP    | WATERPUMP       |
| MOBILE_PUMP_v1          | MOBILE_PUMP        | —             | MOBILE_PUMP   | MOBILEPUMP      |
| WATER_LEVEL_SENSOR_v1   | MEASUREMENT_DEVICE | WATER_LEVEL   | WATER_LEVEL   | WATERLEVEL      |
| RAINFALL_SENSOR_v1      | MEASUREMENT_DEVICE | RAINFALL      | RAINFALL      | RAINFALL        |
| WATER_QUALITY_SENSOR_v1 | MEASUREMENT_DEVICE | WATER_QUALITY | WATER_QUALITY | WATERQUALITY    |

### A.2 Situation Applicability

| Template                | Situation Support | Case Options                       |
| ----------------------- | ----------------- | ---------------------------------- |
| WATER_GATE_v1           | No                | —                                  |
| WATER_PUMP_v1           | No                | —                                  |
| MOBILE_PUMP_v1          | No                | —                                  |
| WATER_LEVEL_SENSOR_v1   | Yes               | up, down, stable                   |
| RAINFALL_SENSOR_v1      | Yes               | dry, light, medium, heavy, extreme |
| WATER_QUALITY_SENSOR_v1 | Yes               | normal, warning, critical          |

### A.3 Device Template Sensor Counts (Current)

| Template                | Sensor Count |
| ----------------------- | ------------ |
| WATER_GATE_v1           | ~65          |
| WATER_PUMP_v1           | ~48          |
| MOBILE_PUMP_v1          | ~11          |
| WATER_LEVEL_SENSOR_v1   | 1            |
| RAINFALL_SENSOR_v1      | 1            |
| WATER_QUALITY_SENSOR_v1 | 5            |

---

## Document History

| Version | Date       | Author           | Changes                              |
| ------- | ---------- | ---------------- | ------------------------------------ |
| 1.0     | 2026-02-05 | Development Team | Initial specification                |
| 1.1     | 2026-02-09 | Development Team | Added Section 6: UI Design & Styling |

---

**End of Web UI Requirements Specification**
