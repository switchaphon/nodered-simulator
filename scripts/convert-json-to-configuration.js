#!/usr/bin/env node

/**
 * Convert Managed Config JSON to Node-RED Configuration Files
 * ============================================================
 *
 * This script converts the master configuration JSON (exported from Laravel/SQLite)
 * into the Node-RED compatible JavaScript configuration files.
 *
 * Input:  config/managed_config.json
 * Output: functions/devices-template.js
 *         functions/stations-configuration.js
 *
 * Usage:
 *   node scripts/convert-json-to-configuration.js [input-file]
 *
 * If no input file is specified, defaults to 'config/managed_config.json'
 */

const fs = require('fs');
const path = require('path');

// Change to project root directory
process.chdir(path.dirname(__dirname));

// ============================================================
// Configuration
// ============================================================

const CONFIG = {
  // Default input file (can be overridden by command line argument)
  INPUT_FILE: 'config/managed_config.json',

  // Output files
  OUTPUT_DEVICES_TEMPLATE: 'functions/devices-template.js',
  OUTPUT_STATIONS_CONFIG: 'functions/stations-configuration.js',

  // Node-RED function node headers (must be preserved)
  DEVICES_TEMPLATE_HEADER: {
    nodeId: '47db918f1534ce44',
    nodeName: 'Devices Template',
    nodeType: 'function',
    group: '1d04f4be5e191f58'
  },

  STATIONS_CONFIG_HEADER: {
    nodeId: '342eaa418db1a479',
    nodeName: 'Stations Configuration',
    nodeType: 'function',
    group: '1d04f4be5e191f58'
  }
};

// ============================================================
// Utility Functions
// ============================================================

/**
 * Log messages with timestamp (GMT+7 Bangkok time)
 */
function log(message, level = 'INFO') {
  const now = new Date();
  const timestamp = now.toLocaleString('en-GB', {
    timeZone: 'Asia/Bangkok',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false
  }).replace(',', '');
  const prefix = {
    'INFO': '✓',
    'WARN': '⚠',
    'ERROR': '✗',
    'DEBUG': '→'
  }[level] || '•';

  console.log(`[${timestamp} GMT+7] ${prefix} ${message}`);
}

/**
 * Exit with error message
 */
function exitWithError(message, error = null) {
  log(message, 'ERROR');
  if (error) {
    console.error(error);
  }
  process.exit(1);
}

/**
 * Generate Node-RED function node header comment
 */
function generateHeader(config) {
  return `/**
 * Node ID: ${config.nodeId}
 * Node Name: ${config.nodeName}
 * Node Type: ${config.nodeType}
 * Group: ${config.group}
 */`;
}

/**
 * Validate time format (HH:MM)
 * Must be exactly HH:MM format with leading zeros (e.g., 07:00, not 7:00)
 */
function isValidTimeFormat(time) {
  if (!time || typeof time !== 'string') return false;
  const regex = /^([0-1][0-9]|2[0-3]):[0-5][0-9]$/;
  return regex.test(time);
}

/**
 * Validate sensor override object
 */
function validateSensorOverride(sensorKey, override) {
  const errors = [];

  if (override.situation && Array.isArray(override.situation)) {
    override.situation.forEach((sit, idx) => {
      if (!sit.from || !isValidTimeFormat(sit.from)) {
        errors.push(`Invalid 'from' time in situation[${idx}] for sensor ${sensorKey}`);
      }
      if (!sit.to || !isValidTimeFormat(sit.to)) {
        errors.push(`Invalid 'to' time in situation[${idx}] for sensor ${sensorKey}`);
      }
      if (!sit.case) {
        errors.push(`Missing 'case' in situation[${idx}] for sensor ${sensorKey}`);
      }
    });
  }

  return errors;
}

/**
 * Convert JavaScript object to formatted string with proper indentation
 */
function objectToJsString(obj, indent = 2) {
  return JSON.stringify(obj, null, indent)
    .replace(/"([^"]+)":/g, '$1:')  // Remove quotes from keys
    .replace(/: "Date\.now\(\)"/g, ': Date.now()')  // Handle Date.now() special case
    .replace(/: "([^"]*Date\.now\(\)[^"]*)"/g, ': $1');  // Handle expressions with Date.now()
}

// ============================================================
// Validation Functions
// ============================================================

/**
 * Validate the entire managed config structure
 */
function validateManagedConfig(config) {
  const errors = [];

  // Validate root structure
  if (!config.meta) {
    errors.push('Missing "meta" object');
  } else {
    if (!config.meta.version) errors.push('Missing meta.version');
    if (!config.meta.exported_at) errors.push('Missing meta.exported_at');
  }

  if (!config.device_templates || typeof config.device_templates !== 'object') {
    errors.push('Missing or invalid "device_templates" object');
  }

  if (!config.stations || typeof config.stations !== 'object') {
    errors.push('Missing or invalid "stations" object');
  }

  if (errors.length > 0) {
    return { valid: false, errors };
  }

  // Validate device templates
  const templateIds = Object.keys(config.device_templates);
  templateIds.forEach(templateId => {
    const template = config.device_templates[templateId];

    if (!template.measurement) {
      errors.push(`Template ${templateId}: Missing measurement field`);
    }

    if (template.type === undefined) {
      errors.push(`Template ${templateId}: Missing type field (use null if not applicable)`);
    }

    if (!template.version) {
      errors.push(`Template ${templateId}: Missing version field`);
    }

    if (!template.sensors || typeof template.sensors !== 'object') {
      errors.push(`Template ${templateId}: Missing or invalid sensors object`);
    }
  });

  // Validate stations
  const stationIds = Object.keys(config.stations);
  stationIds.forEach(stationId => {
    const station = config.stations[stationId];

    // Check lowercase station ID
    if (stationId !== stationId.toLowerCase()) {
      errors.push(`Station ${stationId}: Station ID must be lowercase`);
    }

    if (!Array.isArray(station.devices)) {
      errors.push(`Station ${stationId}: Missing or invalid devices array`);
    } else {
      station.devices.forEach((device, idx) => {
        // Validate template reference
        if (!device.template) {
          errors.push(`Station ${stationId}, Device[${idx}]: Missing template field`);
        } else if (!templateIds.includes(device.template)) {
          errors.push(`Station ${stationId}, Device[${idx}]: Template "${device.template}" not found in device_templates`);
        }

        if (!device.id) {
          errors.push(`Station ${stationId}, Device[${idx}]: Missing id field`);
        }

        if (!device.commu_id) {
          errors.push(`Station ${stationId}, Device[${idx}]: Missing commu_id field`);
        }

        if (typeof device.offline !== 'boolean') {
          errors.push(`Station ${stationId}, Device[${idx}]: offline must be a boolean`);
        }

        if (!Array.isArray(device.offline_sensors)) {
          errors.push(`Station ${stationId}, Device[${idx}]: offline_sensors must be an array`);
        }

        // Validate sensor overrides
        if (device.override_sensors) {
          Object.keys(device.override_sensors).forEach(sensorKey => {
            const override = device.override_sensors[sensorKey];
            const validationErrors = validateSensorOverride(sensorKey, override);
            errors.push(...validationErrors.map(err =>
              `Station ${stationId}, Device[${idx}]: ${err}`
            ));
          });
        }
      });
    }

    if (!Array.isArray(station.mqtt_targets)) {
      errors.push(`Station ${stationId}: mqtt_targets must be an array`);
    }

    if (typeof station.simulate_mode !== 'boolean') {
      errors.push(`Station ${stationId}: simulate_mode must be a boolean`);
    }
  });

  return {
    valid: errors.length === 0,
    errors
  };
}

// ============================================================
// Generation Functions
// ============================================================

/**
 * Generate devices-template.js content
 */
function generateDevicesTemplate(deviceTemplates) {
  const header = generateHeader(CONFIG.DEVICES_TEMPLATE_HEADER);

  const documentation = `
/**
 * Node-RED Function Node: Initialize Devices
 * ------------------------------------------
 * Purpose:
 *   Define generic device templates for the simulation.
 *   Each template describes the measurement, type, version, and sensor configuration.
 *   These templates are referenced by all stations/devices.
 *
 * Format:
 *   {
 *     "<TEMPLATE_NAME>": {
 *       measurement: "<MEASUREMENT_NAME>", // e.g. "WATER_GATE", "MEASUREMENT_DEVICE"
 *       type: "<TYPE_NAME>|null",         // e.g. "WATER_LEVEL", "RAINFALL", or null
 *       version: <number>,                // Template version
 *       sensors: {
 *         <SENSOR_KEY>: {
 *           min: <number>,                // Minimum sensor value
 *           max: <number>,                // Maximum sensor value
 *           rate_per_hour: <number>,      // (Optional) Default rate of change per hour
 *           situation: [                  // (Optional) Array of time-based situations
 *             { from: "HH:MM", to: "HH:MM", case: "<case>" }
 *           ]
 *         }
 *       }
 *     }
 *   }
 *
 * Critical: Template names and sensor keys are case-sensitive.
 */`;

  const jsObject = objectToJsString(deviceTemplates, 2);

  const footer = `
flow.set("_device_templates", device_templates);
return msg;`;

  return `${header}\n${documentation}\nconst device_templates = ${jsObject};\n${footer}\n`;
}

/**
 * Generate stations-configuration.js content
 */
function generateStationsConfig(stations) {
  const header = generateHeader(CONFIG.STATIONS_CONFIG_HEADER);

  const documentation = `
/**
 * Node-RED Function Node: Initialize Stations
 * -------------------------------------------
 * Purpose:
 *   Define all simulated stations and their device instances.
 *   Each station contains a list of devices, MQTT targets, and per-device overrides.
 *
 * Format:
 *   {
 *     "<STATION_ID>": {
 *       devices: [
 *         {
 *           template: "<TEMPLATE_NAME>",      // Must match a template in device_templates (case-sensitive)
 *           id: "<DEVICE_ID>",                // Unique device ID (e.g. UUID)
 *           commu_id: "<COMMU_ID>",           // Communication ID (for MQTT key)
 *           override_sensors: {               // (Optional) Per-sensor overrides
 *             <SENSOR_KEY>: {
 *               min: <number>,                // (Optional) Override min
 *               max: <number>,                // (Optional) Override max
 *               rate_per_hour: <number>,      // (Optional) Override rate
 *               initial_value: <number>,      // (Optional) Initial value for simulation continuity
 *               situation: [                  // (Optional) Array of time-based situations
 *                 { from: "HH:MM", to: "HH:MM", case: "<up|down|stable|alert|burst>", rate_per_hour: <number> }
 *               ]
 *             }
 *           },
 *           offline: <bool>,                  // If true, device is not simulated
 *           offline_sensors: [<SENSOR_KEY>]   // (Optional) Array of sensor keys to simulate as offline
 *         }
 *       ],
 *       mqtt_targets: [<BROKER_NAME>]         // Array of MQTT broker names (must match MQTT out nodes)
 *     }
 *   }
 *
 * Critical:
 *   - All keys are case-sensitive.
 *   - Use initial_value in override_sensors to ensure continuity after redeploy.
 *   - Use "situation" and "case" for all time-based sensor overrides.
 *   - Devices and sensors not listed as offline will be simulated.
 *
 * Example device entry:
 *   {
 *     template: "RAINFALL_SENSOR_v1",
 *     id: "RF00000004",
 *     commu_id: "804-RAINFALL",
 *     override_sensors: {
 *       SENSOR_RAINFALL: {
 *         rate_per_hour: 10.0,
 *         situation: [
 *           { from: "00:00", to: "06:00", case: "stable" },
 *           { from: "06:00", to: "08:00", case: "alert", rate_per_hour: 20.0 },
 *           { from: "08:00", to: "10:00", case: "down" },
 *           { from: "10:00", to: "24:00", case: "stable" }
 *         ]
 *       }
 *     },
 *     offline: false,
 *     offline_sensors: []
 *   }
 */
`;

  // Convert stations object and handle Date.now() properly
  const stationsWithDateNow = JSON.parse(JSON.stringify(stations));
  Object.keys(stationsWithDateNow).forEach(stationId => {
    if (stationsWithDateNow[stationId].updated_at) {
      stationsWithDateNow[stationId].updated_at = "Date.now()";
    }
  });

  const jsObject = objectToJsString(stationsWithDateNow, 2);

  const footer = `
//Delete old station configuration
flow.set("_stations", undefined);

//Update new station configuration w/ timestamp
// stations['updated_at'] = Date.now();
flow.set("_stations", stations);

return msg;`;

  return `${header}\n${documentation}\nconst stations = ${jsObject};\n${footer}\n`;
}

// ============================================================
// Main Conversion Function
// ============================================================

/**
 * Main conversion function
 */
function convertConfiguration(inputFile) {
  log(`Starting conversion from ${inputFile}`, 'INFO');

  // Step 1: Read input file
  log('Reading input file...', 'DEBUG');
  let rawData;
  try {
    rawData = fs.readFileSync(inputFile, 'utf8');
  } catch (error) {
    exitWithError(`Failed to read input file: ${inputFile}`, error);
  }

  // Step 2: Parse JSON
  log('Parsing JSON...', 'DEBUG');
  let managedConfig;
  try {
    managedConfig = JSON.parse(rawData);
  } catch (error) {
    exitWithError('Failed to parse JSON', error);
  }

  // Step 3: Validate configuration
  log('Validating configuration...', 'DEBUG');
  const validation = validateManagedConfig(managedConfig);
  if (!validation.valid) {
    log('Validation errors found:', 'ERROR');
    validation.errors.forEach(error => {
      log(`  - ${error}`, 'ERROR');
    });
    exitWithError('Configuration validation failed');
  }
  log(`Validation passed (${Object.keys(managedConfig.device_templates).length} templates, ${Object.keys(managedConfig.stations).length} stations)`, 'INFO');

  // Step 4: Generate devices-template.js
  log('Generating devices-template.js...', 'DEBUG');
  const devicesTemplateContent = generateDevicesTemplate(managedConfig.device_templates);
  try {
    fs.writeFileSync(CONFIG.OUTPUT_DEVICES_TEMPLATE, devicesTemplateContent, 'utf8');
    log(`Created ${CONFIG.OUTPUT_DEVICES_TEMPLATE}`, 'INFO');
  } catch (error) {
    exitWithError(`Failed to write ${CONFIG.OUTPUT_DEVICES_TEMPLATE}`, error);
  }

  // Step 5: Generate stations-configuration.js
  log('Generating stations-configuration.js...', 'DEBUG');
  const stationsConfigContent = generateStationsConfig(managedConfig.stations);
  try {
    fs.writeFileSync(CONFIG.OUTPUT_STATIONS_CONFIG, stationsConfigContent, 'utf8');
    log(`Created ${CONFIG.OUTPUT_STATIONS_CONFIG}`, 'INFO');
  } catch (error) {
    exitWithError(`Failed to write ${CONFIG.OUTPUT_STATIONS_CONFIG}`, error);
  }

  // Step 6: Summary
  log('Conversion completed successfully!', 'INFO');
  log(`Summary:`, 'INFO');
  log(`  - Device Templates: ${Object.keys(managedConfig.device_templates).length}`, 'INFO');
  log(`  - Stations: ${Object.keys(managedConfig.stations).length}`, 'INFO');
  log(`  - Total Devices: ${Object.values(managedConfig.stations).reduce((sum, s) => sum + s.devices.length, 0)}`, 'INFO');
}

// ============================================================
// Main Execution
// ============================================================

if (require.main === module) {
  // Get input file from command line or use default
  const inputFile = process.argv[2] || CONFIG.INPUT_FILE;

  // Check if input file exists
  if (!fs.existsSync(inputFile)) {
    exitWithError(`Input file not found: ${inputFile}`);
  }

  // Run conversion
  try {
    convertConfiguration(inputFile);
  } catch (error) {
    exitWithError('Unexpected error during conversion', error);
  }
}

// Export for testing
module.exports = {
  convertConfiguration,
  validateManagedConfig,
  generateDevicesTemplate,
  generateStationsConfig
};
