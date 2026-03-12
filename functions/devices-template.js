/**
 * Node ID: 65f22e361dceef07
 * Node Name: Devices Template
 * Node Type: function
 * Group: 69bce6bf58a8a979
 */

/**
 * Node-RED Function Node: Initialize Device Templates (Runtime Config Loading)
 * -----------------------------------------------------------------------------
 * Purpose:
 *   Load device templates from the shared volume at runtime.
 *   Templates define the base structure for each device type including:
 *   - Measurement type (WATER_GATE, WATER_PUMP, etc.)
 *   - Sensor configurations with min/max/initial values
 *   - Default rate_per_hour values
 *
 * Configuration Source:
 *   1. Primary: /shared-data/managed_config.json (Docker volume)
 *   2. Fallback: /data/config/managed_config.json (local path)
 *   3. Default: Hardcoded templates if no config found
 *
 * Note: Device templates are considered "master data" - shipped as defaults
 *       with new deployments and can be customized by users via Web UI.
 */

// Configuration paths (in order of priority)
const CONFIG_PATHS = [
    '/shared-data/managed_config.json',      // Docker shared volume (K8s/Docker persistent)
    '/data/config/managed_config.json'       // Alternative mount path
];

// Default device templates (master data for fresh deployments)
const DEFAULT_TEMPLATES = {
  WATER_GATE_v1: {
    template_id: "WATER_GATE_v1",
    template_name: "Water Gate v1",
    device_type: null,
    measurement: "WATER_GATE",
    type: null,
    version: 1,
    sensors: {
      VELOCITY: { min: 0, max: 2.5 },
      FLOW_RATE_CALCULATION: { initial_value: 0, min: 0, max: 20 },
      FLOW_VOLUME_CALCULATION: { initial_value: 0, min: 0, max: 20 },
      FLOW_RATE_IN_CALCULATION: { initial_value: 0, min: 0, max: 20 },
      FLOW_VOLUME_IN_CALCULATION: { initial_value: 0, min: 0, max: 20 },
      POWER_UNIT: { initial_value: 0, min: 0, max: 20 },
      TIME_GATE_OPEN: { initial_value: 0, min: 0, max: 20 },
      TIME_GATE_MOTOR_ON: { initial_value: 0, min: 0, max: 20 },
      SENSOR_CURRENT: { initial_value: 0, min: 20, max: 190 },
      SENSOR_VOLTAGE: { initial_value: 0, min: 220, max: 380 },
      STATUS_FULLY_OPEN: { initial_value: 0, min: 0, max: 1 },
      STATUS_FULLY_CLOSE: { initial_value: 0, min: 0, max: 1 },
      STATUS_GATE_ON: { initial_value: 0, min: 0, max: 1 },
      TIME_MIN: { initial_value: 0, min: 0, max: 1 },
      TIME_HOUR: { initial_value: 0, min: 0, max: 1 },
      SENSOR_DOOR_LEVEL: { initial_value: 0, min: 0, max: 500 },
      SELECTOR: { initial_value: "ONLINE", min: 0, max: 5 },
      MODE: { initial_value: "NORMAL" },
      ERROR_OVER_FULLY_OPEN: { initial_value: 0, min: 0, max: 1 },
      ERROR_EARTH_LEAKAGE: { initial_value: 0, min: 0, max: 1 },
      ERROR_TORQUE: { initial_value: 0, min: 0, max: 1 },
      ERROR_OVERLOAD: { initial_value: 0, min: 0, max: 1 },
      ERROR_EMERGENCY: { initial_value: 0, min: 0, max: 1 },
      GATE_WIDTH: { initial_value: 2 },
      GATE_HEIGHT: { initial_value: 5 },
      GATE_SILL_ELEVATION: { initial_value: 0 }
    }
  },
  WATER_PUMP_v1: {
    template_id: "WATER_PUMP_v1",
    template_name: "Water Pump v1",
    device_type: null,
    measurement: "WATER_PUMP",
    type: null,
    version: 1,
    sensors: {
      TIME_PUMP_ON: { initial_value: 0, min: 0, max: 20 },
      POWER_UNIT: { initial_value: 0, min: 0, max: 20 },
      SENSOR_WATER_FLOW_VOLUME: { initial_value: 0, min: 0, max: 20 },
      CALC_SENSOR_POWER: { initial_value: 0, min: 0, max: 20 },
      SENSOR_VIBRATION: { initial_value: 0, min: 2, max: 12 },
      SENSOR_CURRENT: { initial_value: 0, min: 20, max: 180 },
      SENSOR_POWER: { initial_value: 0, min: 20, max: 85 },
      SENSOR_TEMP_MAIN_BEARING: { initial_value: 0, min: 0, max: 90 },
      SENSOR_TEMP_SUPPORT_BEARING: { initial_value: 0, min: 0, max: 90 },
      SENSOR_TEMP_STATOR_WINDING_1: { initial_value: 0, min: 0, max: 90 },
      SENSOR_TEMP_STATOR_WINDING_2: { initial_value: 0, min: 0, max: 90 },
      SENSOR_TEMP_STATOR_WINDING_3: { initial_value: 0, min: 0, max: 90 },
      SENSOR_WATER_FLOW: { initial_value: 0, min: 0, max: 10 },
      SENSOR_VOLTAGE: { initial_value: 0, min: 220, max: 380 },
      TIME_MIN: { initial_value: 0, min: 0, max: 1 },
      TIME_HOUR: { initial_value: 0, min: 0, max: 1 },
      STATUS_PUMP_ON: { initial_value: 0, min: 0, max: 1 },
      SELECTOR: { initial_value: "ONLINE" },
      MODE: { initial_value: "NORMAL" },
      ERROR_LEAKAGE_CONNECTION_HOUSING: { initial_value: 0, min: 0, max: 1 },
      ERROR_LEAKAGE_STATOR_HOUSING: { initial_value: 0, min: 0, max: 1 },
      ERROR_LEAKAGE_OIL_HOUSING: { initial_value: 0, min: 0, max: 1 },
      ERROR_TEMPERATURE: { initial_value: 0, min: 0, max: 1 },
      ERROR_TEMP_MAIN_BEARING: { initial_value: 0, min: 0, max: 1 },
      ERROR_TEMP_SUPPORT_BEARING: { initial_value: 0, min: 0, max: 1 },
      ERROR_TEMP_STATOR_WINDING_1: { initial_value: 0, min: 0, max: 1 },
      ERROR_TEMP_STATOR_WINDING_2: { initial_value: 0, min: 0, max: 1 },
      ERROR_TEMP_STATOR_WINDING_3: { initial_value: 0, min: 0, max: 1 },
      ERROR_LOW_LEVEL_WATER: { initial_value: 0, min: 0, max: 1 },
      ERROR_HIGH_LEVEL_WATER: { initial_value: 0, min: 0, max: 1 },
      ERROR_PHASE: { initial_value: 0, min: 0, max: 1 },
      ERROR_OVERLOAD: { initial_value: 0, min: 0, max: 1 },
      ERROR_EMERGENCY: { initial_value: 0, min: 0, max: 1 },
      ERROR_EARTH_LEAKAGE: { initial_value: 0, min: 0, max: 1 },
      ERROR_BUZZER: { initial_value: 0, min: 0, max: 1 },
      ERROR_VIBRATION: { initial_value: 0, min: 0, max: 1 }
    }
  },
  MOBILE_PUMP_v1: {
    template_id: "MOBILE_PUMP_v1",
    template_name: "Mobile Pump v1",
    device_type: null,
    measurement: "MOBILE_PUMP",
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
  WATER_LEVEL_SENSOR_v1: {
    template_id: "WATER_LEVEL_SENSOR_v1",
    template_name: "Water Level Sensor v1",
    device_type: null,
    measurement: "MEASUREMENT_DEVICE",
    type: "WATER_LEVEL",
    version: 1,
    sensors: {
      SENSOR_WATER_LEVEL: { position: "inside", min: -1, max: 1, rate_per_hour: 0.2 }
    }
  },
  RAINFALL_SENSOR_v1: {
    template_id: "RAINFALL_SENSOR_v1",
    template_name: "Rainfall Sensor v1",
    device_type: null,
    measurement: "MEASUREMENT_DEVICE",
    type: "RAINFALL",
    version: 1,
    sensors: {
      SENSOR_RAINFALL: { min: 0, max: 100, rate_per_hour: 0 }
    }
  },
  WATER_QUALITY_SENSOR_v1: {
    template_id: "WATER_QUALITY_SENSOR_v1",
    template_name: "Water Quality Sensor v1",
    device_type: null,
    measurement: "MEASUREMENT_DEVICE",
    type: "WATER_QUALITY",
    version: 1,
    sensors: {
      SENSOR_WATER_PH: { min: 0, max: 100, rate_per_hour: 0 },
      SENSOR_WATER_O2: { min: 0, max: 100, rate_per_hour: 0 },
      SENSOR_WATER_SALINITY: { min: 0, max: 100, rate_per_hour: 0 },
      SENSOR_WATER_CONDUCTIVITY: { min: 0, max: 100, rate_per_hour: 0 },
      SENSOR_WATER_TEMPERATURE: { min: 0, max: 100, rate_per_hour: 0 }
    }
  }
};

/**
 * Attempt to read and parse config file
 * @param {string} filePath - Path to config file
 * @returns {object|null} - Parsed config or null if failed
 */
function tryLoadConfig(filePath) {
    try {
        const fs = global.get('fs');
        if (!fs) {
            node.warn('[Device Templates] fs module not available - check settings.js functionGlobalContext');
            return null;
        }
        if (fs.existsSync(filePath)) {
            const content = fs.readFileSync(filePath, 'utf8');
            const config = JSON.parse(content);
            node.warn(`[Device Templates] Loaded from: ${filePath}`);
            return config;
        }
    } catch (err) {
        node.warn(`[Device Templates] Failed to load ${filePath}: ${err.message}`);
    }
    return null;
}

/**
 * Load device templates from managed_config.json
 * @returns {object} - Device templates
 */
function loadDeviceTemplates() {
    // Try each config path in order
    for (const configPath of CONFIG_PATHS) {
        const config = tryLoadConfig(configPath);
        if (config && config.device_templates) {
            return config.device_templates;
        }
    }
    
    // No config found, use default templates
    node.warn('[Device Templates] No config file found, using default templates');
    return DEFAULT_TEMPLATES;
}

// Load device templates from file
const device_templates = loadDeviceTemplates();

// Set templates in flow context
flow.set("_device_templates", device_templates);

// Log summary
const templateCount = Object.keys(device_templates).length;
node.warn(`[Device Templates] Loaded ${templateCount} template(s)`);

return msg;
