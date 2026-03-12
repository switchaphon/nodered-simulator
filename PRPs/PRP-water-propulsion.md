# PRP: Add Water Propulsion Device Type

**Created:** 2026-03-12
**Status:** Planned
**Author:** Nex (Claude)

---

## Context

Adding a new `WATER_PROPULSION` device type to the simulator. Functionally identical to `MOBILE_PUMP` (same sensors, same `switch_on` command pattern as `WATER_PUMP`) but with its own measurement name and MQTT topic. Three new JS files + template entries + flow routing.

**Specs:**
- Measurement: `PROPULSION`
- MQTT topic: `data_stream/{station_id}/propulsion`
- Command field: `switch_on` (same as WATER_PUMP)
- Template: `water_propulsion_v1`
- Sensors: same as MOBILE_PUMP (engine, coolant, RPM, oil pressure, battery, fuel, GPS)

**Naming rule:** Use `WATER_PROPULSION` / `water_propulsion` everywhere **except** the MQTT measurement field (stays `"PROPULSION"`) and MQTT topic path (stays `propulsion`).

---

## Files to Create

| File | Duplicate From |
|------|---------------|
| `functions/simulate-water-propulsion.js` | `functions/simulate-mobile-pump.js` |
| `functions/testing-water-propulsion.js` | `functions/testing-mobile-pump.js` |
| `functions/command-water-propulsion.js` | `functions/command-water-pump.js` |

## Files to Modify

| File | Change |
|------|--------|
| `functions/devices-template.js` | Add `WATER_PROPULSION_v1` template (after `MOBILE_PUMP_v1`, ~line 137) |
| `web-ui/database/seeders/DeviceTemplateSeeder.php` | Add `WATER_PROPULSION_v1` entry (after `MOBILE_PUMP_v1`, ~line 116) |
| `functions/function-mapping.json` | Add 3 entries with generated Node IDs |
| `flows/flows.json` | Add `PROPULSION` route to 3 switch nodes + 3 new function nodes |

---

## Step-by-Step

### Step 1: TDD — PHPUnit test for template seeder

**File:** `web-ui/tests/Feature/DeviceTemplateSeederTest.php` (or existing test)

Assert `WATER_PROPULSION_v1` exists after seeding with correct measurement `PROPULSION` and all 11 sensors.

### Step 2: Add `WATER_PROPULSION_v1` to DeviceTemplateSeeder

**File:** `web-ui/database/seeders/DeviceTemplateSeeder.php` (after line 116)

```php
[
    'template_id' => 'WATER_PROPULSION_v1',
    'template_name' => 'Water Propulsion v1',
    'config_json' => [
        'measurement' => 'PROPULSION',
        'version' => '1.0',
        'sensors' => [
            // Same 11 sensors as MOBILE_PUMP_v1 (lines 103-113)
            'SENSOR_TEMP_WATER_COOLANT' => ['initial_value' => 55, 'min' => 0, 'max' => 85],
            'SENSOR_TEMP_ENGINE' => ['initial_value' => 55, 'min' => 0, 'max' => 90],
            'SENSOR_ENGINE_SPEED' => ['initial_value' => 1200, 'min' => 0, 'max' => 1800],
            'SENSOR_BATTERY_VOLTAGE' => ['initial_value' => 24.5, 'min' => 0, 'max' => 25.5],
            'SENSOR_FUEL_LEVEL' => ['initial_value' => 85, 'min' => 0, 'max' => 100],
            'SENSOR_OIL_PRESSURE' => ['initial_value' => 108, 'min' => 0, 'max' => 110],
            'STATUS_PUMP_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
            'SELECTOR' => ['initial_value' => 'ONLINE', 'min' => 0, 'max' => 1],
            'TURN_OFF' => ['initial_value' => 0, 'min' => 0, 'max' => 1],
            'GPS_LATITUDE' => ['initial_value' => 15.222578, 'min' => 15.222, 'max' => 15.223],
            'GPS_LONGITUDE' => ['initial_value' => 104.8557971, 'min' => 104.855, 'max' => 104.856],
        ],
    ],
],
```

### Step 3: Add `WATER_PROPULSION_v1` to devices-template.js

**File:** `functions/devices-template.js` (after line 137)

```javascript
WATER_PROPULSION_v1: {
    template_id: "WATER_PROPULSION_v1",
    template_name: "Water Propulsion v1",
    device_type: null,
    measurement: "PROPULSION",
    type: null,
    version: 1,
    sensors: {
        SENSOR_TEMP_WATER_COOLANT: { min: 0, max: 85, initial_value: 55 },
        SENSOR_TEMP_ENGINE: { min: 0, max: 90, initial_value: 55 },
        SENSOR_ENGINE_SPEED: { min: 0, max: 1800, initial_value: 1200 },
        SENSOR_BATTERY_VOLTAGE: { min: 0, max: 25.5, initial_value: 24.5 },
        SENSOR_FUEL_LEVEL: { min: 0, max: 100, initial_value: 85 },
        SENSOR_OIL_PRESSURE: { min: 0, max: 110, initial_value: 108 },
        STATUS_PUMP_ON: { min: 0, max: 1, initial_value: 0 },
        SELECTOR: { min: 0, max: 1, initial_value: "ONLINE" },
        TURN_OFF: { min: 0, max: 1, initial_value: 0 },
        GPS_LATITUDE: { min: 15.222, max: 15.223, initial_value: 15.222578 },
        GPS_LONGITUDE: { min: 104.855, max: 104.856, initial_value: 104.8557971 }
    }
},
```

### Step 4: Create `simulate-water-propulsion.js`

**Duplicate from:** `functions/simulate-mobile-pump.js` (344 lines)

**Search & replace:**

| What | From | To |
|------|------|-----|
| Header line 2 | `for "MOBILE_PUMP"` | `for "WATER_PROPULSION"` |
| Header line 3 | `4f7ec96ed7cade80` | Generated Node ID |
| Line 8 function name | `Simulate_MOBILE_PUMP` | `Simulate_WATER_PROPULSION` |
| Debug strings | `mobile pump` | `water propulsion` |
| ~Line 294 measurement | `"MOBILE_PUMP"` | `"PROPULSION"` *(MQTT field — stays short)* |
| ~Line 333 topic | `mobile_pump` | `propulsion` *(MQTT topic — stays short)* |

### Step 5: Create `testing-water-propulsion.js`

**Duplicate from:** `functions/testing-mobile-pump.js` (344 lines)

Same replacements as Step 4 (different source Node ID).

### Step 6: Create `command-water-propulsion.js`

**Duplicate from:** `functions/command-water-pump.js`

**Search & replace:**

| What | From | To |
|------|------|-----|
| Header | `Command WATER_PUMP` / Node ID | `Command WATER_PROPULSION` / Generated Node ID |
| CODE_VERSION | `"v4.8-TIMESTAMP-FIX-2025-11-28"` | `"v1.0-WATER-PROPULSION-2026-03-12"` |
| measurement in ACKs | `"WATER_PUMP"` | `"PROPULSION"` *(MQTT field — stays short)* |
| Debug strings | `WATER_PUMP` | `WATER_PROPULSION` |

**Keep unchanged:** `switch_on` command field, `switch_on` ACK field, `STATUS_PUMP_ON` flow context.

### Step 7: Update function-mapping.json

Add 3 entries with generated Node IDs:

```json
"simulate-water-propulsion.js": {
    "nodeId": "<generated>",
    "nodeName": "for \"WATER_PROPULSION\"",
    "group": "0d9b6b916e3f127c"
},
"testing-water-propulsion.js": {
    "nodeId": "<generated>",
    "nodeName": "for \"WATER_PROPULSION\"",
    "group": "a6d6bcba881f179b"
},
"command-water-propulsion.js": {
    "nodeId": "<generated>",
    "nodeName": "Command WATER_PROPULSION",
    "group": "8a87f018aeb67d26"
}
```

### Step 8: Add nodes to flows.json

**8a. Create function node entries in flows.json**

| Node | Group | x | y | Name |
|------|-------|---|---|------|
| simulate-water-propulsion | `0d9b6b916e3f127c` | 2030 | 1450 | `for "WATER_PROPULSION"` |
| testing-water-propulsion | `a6d6bcba881f179b` | 2060 | 2020 | `for "WATER_PROPULSION"` |
| command-water-propulsion | `8a87f018aeb67d26` | 940 | 1260 | `Command WATER_PROPULSION` |

**Positioning:** Vertical stacks, placed below the last node in each group:
- Simulate: below TRASH_CONVEYOR (y=1410) → y=1450 (+40px)
- Testing: below TRASH_CONVEYOR (y=1980) → y=2020 (+40px)
- Command: below TRASH_CONVEYOR (y=1210) → y=1260 (+50px)

**Group height:** Expand group `h` if the new node falls outside current boundary.

**8b. Wire switch nodes to new function nodes**

Three switch nodes need a new `PROPULSION` route appended:

1. **Simulate switch** (`38f79f1332b421b7`): Add rule `msg.payload.measurement == "PROPULSION"`, increment `outputs` from 12→13, append new node ID to `wires` array
2. **Testing switch** (`e395888102d3f452`): Same — increment `outputs` from 11→12, append wire
3. **Command switch** (`67041285b5593841`): Add rule `msg.payload.measurement == "PROPULSION"`, increment `outputs` from 4→5, append wire

**8c. Generate Node IDs**

Use `node -e "console.log(require('crypto').randomBytes(8).toString('hex'))"` to generate 3 unique 16-char hex IDs.

---

## Field Naming Convention (New Row)

| Device | Command Field | ACK Field | Flow Context | data_stream |
|--------|--------------|-----------|--------------|-------------|
| WATER_PROPULSION | `switch_on` | `switch_on` | `STATUS_PUMP_ON` | `STATUS_PUMP_ON` |

---

## Verification

1. **PHPUnit:** `cd web-ui && php artisan test` — new template seeder test passes
2. **Sync:** `npm run sync` — no errors
3. **MQTT test:**
   ```bash
   # Send command
   mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
     -t "data_command/station888/propulsion" \
     -m '{"id":"test-prop-001","status":"CREATED","serial":"STATION888-001-PROPULSION","stationCode":"station888","measurement":"PROPULSION","switch_on":1,"timestamp":1234567890}'

   # Monitor ACK
   mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_ack/#" -v

   # Monitor data_stream
   mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_stream/#" -v
   ```

---

## Execution Order

```
0. Create PRPs/ directory + PRP-water-propulsion.md
1. Write PHPUnit test for WATER_PROPULSION_v1 template (TDD)
2. Add template to DeviceTemplateSeeder.php → run test → GREEN
3. Add template to devices-template.js
4. Generate 3 Node IDs (crypto.randomBytes)
5. Create simulate-water-propulsion.js (from mobile pump)
6. Create testing-water-propulsion.js (from mobile pump)
7. Create command-water-propulsion.js (from water pump)
8. Update function-mapping.json (real Node IDs)
9. Add 3 function nodes to flows.json (with positioning)
10. Wire switch nodes to new function nodes
11. npm run sync
12. Run PHPUnit tests to verify
```

> Steps 3-7 can be parallelized (independent files).
