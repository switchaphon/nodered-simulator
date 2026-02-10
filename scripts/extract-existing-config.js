#!/usr/bin/env node

/**
 * extract-existing-config.js
 * --------------------------
 * Converts docs/examples/STATION_LISTS.js → managed_config.json (stdout)
 *
 * This script:
 *  1. Reads the STATION_LISTS.js file
 *  2. Evaluates only the uncommented (active) stations
 *  3. Detects & replaces duplicate device_id values with fresh UUIDs
 *  4. Collects all referenced device templates
 *  5. Outputs managed_config.json to stdout
 *
 * Usage:
 *   node scripts/extract-existing-config.js > managed_config.json
 *
 * Called automatically by:
 *   php artisan seed:from-files
 */

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const vm = require('vm');

// ── Paths ───────────────────────────────────────────────────────────────
const projectRoot = path.resolve(__dirname, '..');
const stationListPath = path.join(projectRoot, 'docs', 'examples', 'STATION_LISTS.js');

// ── Template catalog (mirrors DeviceTemplateSeeder.php) ─────────────────
const DEVICE_TEMPLATES = {
  WATER_PUMP_v1: {
    template_id: 'WATER_PUMP_v1',
    template_name: 'Water Pump v1',
    device_type: null,
    measurement: 'WATER_PUMP',
    type: null,
    version: '1.0',
    sensors: {
      STATUS_PUMP_ON: { initial_value: 0, min: 0, max: 1 },
    },
  },
  WATER_GATE_v1: {
    template_id: 'WATER_GATE_v1',
    template_name: 'Water Gate v1',
    device_type: null,
    measurement: 'WATER_GATE',
    type: null,
    version: '1.0',
    sensors: {
      SENSOR_DOOR_LEVEL: { initial_value: 0, min: 0, max: 500 },
    },
  },
  MOBILE_PUMP_v1: {
    template_id: 'MOBILE_PUMP_v1',
    template_name: 'Mobile Pump v1',
    device_type: null,
    measurement: 'MOBILE_PUMP',
    type: null,
    version: '1.0',
    sensors: {
      STATUS_PUMP_ON: { initial_value: 0, min: 0, max: 1 },
    },
  },
  WATER_LEVEL_SENSOR_v1: {
    template_id: 'WATER_LEVEL_SENSOR_v1',
    template_name: 'Water Level Sensor v1',
    device_type: null,
    measurement: 'MEASUREMENT_DEVICE',
    type: 'WATER_LEVEL',
    version: '1.0',
    sensors: {
      SENSOR_WATER_LEVEL: { initial_value: 0, min: 0, max: 500 },
    },
  },
  RAINFALL_SENSOR_v1: {
    template_id: 'RAINFALL_SENSOR_v1',
    template_name: 'Rainfall Sensor v1',
    device_type: null,
    measurement: 'MEASUREMENT_DEVICE',
    type: 'RAINFALL',
    version: '1.0',
    sensors: {
      SENSOR_RAINFALL: { initial_value: 0, min: 0, max: 100 },
    },
  },
  WATER_QUALITY_SENSOR_v1: {
    template_id: 'WATER_QUALITY_SENSOR_v1',
    template_name: 'Water Quality Sensor v1',
    device_type: null,
    measurement: 'MEASUREMENT_DEVICE',
    type: 'WATER_QUALITY',
    version: '1.0',
    sensors: {
      SENSOR_PH: { initial_value: 7, min: 0, max: 14 },
      SENSOR_DO: { initial_value: 6, min: 0, max: 20 },
    },
  },
};

// ── Helpers ──────────────────────────────────────────────────────────────
function generateUUID() {
  return crypto.randomUUID();
}

function log(msg) {
  // stderr so it doesn't pollute JSON stdout
  process.stderr.write(`[extract] ${msg}\n`);
}

// ── Main ────────────────────────────────────────────────────────────────
function main() {
  // 1. Read the source file
  if (!fs.existsSync(stationListPath)) {
    log(`ERROR: File not found: ${stationListPath}`);
    process.exit(1);
  }

  const rawSource = fs.readFileSync(stationListPath, 'utf-8');
  log(`Read ${rawSource.length} bytes from STATION_LISTS.js`);

  // 2. Evaluate the JS to extract the stations object
  //    The file assigns `const stations = { ... }` then calls flow.set().
  //    We wrap it in a sandbox that provides mock Node-RED APIs.
  let stations;
  try {
    const sandbox = {
      Date,
      flow: { set: () => {} },
      msg: {},
      stations: undefined,
    };

    // Replace `const stations =` with `stations =` so it goes into sandbox
    const modifiedSource = rawSource.replace(/\bconst\s+stations\s*=/, 'stations =');

    // Remove the `return msg;` at the end which is Node-RED specific
    const cleanedSource = modifiedSource.replace(/return\s+msg\s*;?\s*$/, '');

    vm.createContext(sandbox);
    vm.runInContext(cleanedSource, sandbox, { timeout: 5000 });

    stations = sandbox.stations;

    if (!stations || typeof stations !== 'object') {
      log('ERROR: Failed to extract stations object');
      process.exit(1);
    }
  } catch (err) {
    log(`ERROR: Failed to evaluate STATION_LISTS.js: ${err.message}`);
    process.exit(1);
  }

  const stationKeys = Object.keys(stations);
  log(`Found ${stationKeys.length} active stations: ${stationKeys.join(', ')}`);

  // 3. Detect and fix duplicate device_id values
  //    Build a global set of seen device_ids. If a duplicate is found,
  //    generate a new UUID and log the replacement.
  const seenDeviceIds = new Set();
  let duplicatesFixed = 0;

  for (const stationId of stationKeys) {
    const station = stations[stationId];
    if (!station.devices) continue;

    for (const device of station.devices) {
      const originalId = device.id;

      if (seenDeviceIds.has(originalId)) {
        const newId = generateUUID();
        log(`DUPLICATE FIX: ${stationId}/${device.commu_id}: ${originalId} → ${newId}`);
        device.id = newId;
        duplicatesFixed++;
      }

      seenDeviceIds.add(device.id);
    }
  }

  log(`Fixed ${duplicatesFixed} duplicate device_id values`);

  // 4. Collect referenced templates
  const usedTemplates = {};
  for (const stationId of stationKeys) {
    const station = stations[stationId];
    if (!station.devices) continue;

    for (const device of station.devices) {
      const templateName = device.template;
      if (DEVICE_TEMPLATES[templateName]) {
        usedTemplates[templateName] = DEVICE_TEMPLATES[templateName];
      } else {
        log(`WARNING: Unknown template "${templateName}" in station "${stationId}"`);
      }
    }
  }

  log(`Referenced ${Object.keys(usedTemplates).length} device templates`);

  // 5. Build managed_config.json structure
  const managedConfig = {
    meta: {
      version: '1.0',
      exported_at: new Date().toISOString(),
      exported_by: 'extract-existing-config.js',
      source_file: 'docs/examples/STATION_LISTS.js',
      station_count: stationKeys.length,
      duplicate_ids_fixed: duplicatesFixed,
    },
    device_templates: usedTemplates,
    stations: {},
  };

  // 6. Convert each station
  let totalDevices = 0;

  for (const stationId of stationKeys) {
    const station = stations[stationId];
    const devices = (station.devices || []).map((d) => {
      const device = {
        template: d.template,
        id: d.id,
        commu_id: d.commu_id,
        offline: d.offline || false,
      };

      // Include optional fields
      if (d.override_sensors && Object.keys(d.override_sensors).length > 0) {
        device.override_sensors = d.override_sensors;
      }

      if (d.offline_sensors && d.offline_sensors.length > 0) {
        device.offline_sensors = d.offline_sensors;
      }

      if (d.bias_factor !== undefined) {
        device.bias_factor = d.bias_factor;
      }

      if (d.disable_abort !== undefined) {
        device.disable_abort = d.disable_abort;
      }

      return device;
    });

    totalDevices += devices.length;

    managedConfig.stations[stationId] = {
      station_id: stationId,
      station_name: stationId,
      devices,
      // Station-level config
      ...(station.runoff !== undefined && { runoff: station.runoff }),
      ...(station.rain_to_rise_delay !== undefined && { rain_to_rise_delay: station.rain_to_rise_delay }),
      ...(station.passive_drainage_rate !== undefined && { passive_drainage_rate: station.passive_drainage_rate }),
      ...(station.simulate_mode !== undefined && { simulate_mode: station.simulate_mode }),
      ...(station.mqtt_targets && { mqtt_targets: station.mqtt_targets }),
      ...(station.area !== undefined && { area: station.area }),
    };
  }

  log(`Total devices: ${totalDevices}`);

  // 7. Output to stdout
  const output = JSON.stringify(managedConfig, null, 2);
  process.stdout.write(output);

  log('Done. Output written to stdout.');
  log(`Summary: ${stationKeys.length} stations, ${totalDevices} devices, ${duplicatesFixed} duplicate IDs fixed`);
}

main();
