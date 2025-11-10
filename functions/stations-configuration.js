/**
 * Function: Stations Configuration
 * Node ID: 44d26d0dbda7c4ab
 * Group: 69bce6bf58a8a979
 */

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

const stations = {
  "station888": {
    devices: [
      {
        template: "WATER_LEVEL_SENSOR_v1",
        id: "73dcdcc4-8eea-4993-b8c1-fc3380a247e2",
        commu_id: "001-WATERLEVEL",
        bias_factor: 0.15, // Default value is 0.1 if not specified
        override_sensors: {
          SENSOR_WATER_LEVEL: {
            initial_value: 1.19,
            rate_per_hour: 0.2,
            min: -2.0,
            max: 2.33,
            situation: [
              { from: "07:00", to: "11:00", case: "down" },     // First period: continuous decrease
              { from: "11:00", to: "13:00", case: "up" },       // Recovery upward
              { from: "13:00", to: "15:00", case: "down" },     // Wave drops back
              { from: "15:00", to: "18:00", case: "up" },       // Rise high again
              { from: "18:00", to: "21:00", case: "down" },     // Drop to lowest point
              { from: "21:00", to: "01:00", case: "up" },       // Night period: continuous increase
              { from: "01:00", to: "04:00", case: "stable" },   // Stable at high level
              { from: "04:00", to: "06:00", case: "up" }        // Slight increase
            ]
          }
        },
        offline: false,
        offline_sensors: [],
      },
      {
        template: "WATER_LEVEL_SENSOR_v1",
        id: "33b859af-97ca-4bf2-bda7-7ca60cc00cdc",
        commu_id: "002-WATERLEVEL",
        override_sensors: {
          SENSOR_WATER_LEVEL: {
            position: "outside",   // override device template
            initial_value: 0.49,
            rate_per_hour: 0.2,
            situation: [
              { from: "07:00", to: "11:00", case: "down" },     // First period: continuous decrease
              { from: "11:00", to: "13:00", case: "up" },       // Recovery upward
              { from: "13:00", to: "15:00", case: "down" },     // Wave drops back
              { from: "15:00", to: "18:00", case: "up" },       // Rise high again
              { from: "18:00", to: "21:00", case: "down" },     // Drop to lowest point
              { from: "21:00", to: "01:00", case: "up" },       // Night period: continuous increase
              { from: "01:00", to: "04:00", case: "stable" },   // Stable at high level
              { from: "04:00", to: "06:00", case: "up" }        // Slight increase
            ]
          }
        },
        offline: false,
        offline_sensors: [],
      },
      {
        template: "RAINFALL_SENSOR_v1",
        id: "08977bcf-ea69-49b2-86fd-4308d042c396",
        commu_id: "001-RAINFALL",
        override_sensors: {
          SENSOR_RAINFALL: {
            rate_per_hour: 9.9,
            situation: [
              { from: "00:00", to: "18:00", case: "medium", rate_per_hour: 100.0 },
              { from: "18:00", to: "18:30", case: "light", rate_per_hour: 5.0 },
              { from: "18:30", to: "19:00", case: "medium", rate_per_hour: 15.0 },
              { from: "19:00", to: "19:30", case: "heavy", rate_per_hour: 35.0 },
              { from: "19:30", to: "20:00", case: "extreme", rate_per_hour: 65.0 },
              { from: "22:00", to: "01:00", case: "extreme", rate_per_hour: 60.0 },
              { from: "01:00", to: "01:30", case: "heavy", rate_per_hour: 35.0 },
              { from: "01:30", to: "03:00", case: "medium", rate_per_hour: 10.0 },
              { from: "03:00", to: "05:30", case: "light", rate_per_hour: 5.0 },
              { from: "05:30", to: "23:59", case: "dry", rate_per_hour: 0.0 }
            ]
          }
        },
        offline: false,
        offline_sensors: []
      },
      {
        template: "WATER_QUALITY_SENSOR_v1",
        id: "0069b8cd-4d9c-4d88-8039-658b7a40858e",
        commu_id: "001-WATERQUALITY",
        override_sensors: {
          SENSOR_WATER_PH: { initial_value: 8 },
          SENSOR_WATER_O2: { initial_value: 3 },
          SENSOR_WATER_SALINITY: { initial_value: 10 },
          SENSOR_WATER_CONDUCTIVITY: { initial_value: 20 },
          SENSOR_WATER_TEMPERATURE: { initial_value: 31 },
        },
        offline: false,
        offline_sensors: [],
      },
      {
        template: "WATER_GATE_v1",
        id: "17b3c315-a7b7-47e0-8aa4-1ba87bafbf59",
        commu_id: "001-WATERGATE",
        override_sensors: {
          STATUS_FULLY_OPEN: { initial_value: 0, min: 0, max: 1 },
          STATUS_FULLY_CLOSE: { initial_value: 1, min: 0, max: 1 },
          STATUS_GATE_ON: { initial_value: 0, min: 0, max: 1 },
          SENSOR_DOOR_LEVEL: { initial_value: 0, min: 0, max: 500 }, // sensor door level (cm)
          TIME_GATE_OPEN: { initial_value: 0 },
          GATE_WIDTH: { initial_value: 200 },     // gate width (cm)
          GATE_HEIGHT: { initial_value: 500 },    // gate max height (cm)
          GATE_SILL_ELEVATION: { initial_value: 0.00 },
          SELECTOR: { initial_value: "ONLINE" },
          MODE: { initial_value: "NORMAL" },
          ERROR_OVERLOAD: { initial_value: 0 }
        },
        offline: false,
        offline_sensors: [],
      },
      {
        template: "WATER_GATE_v1",
        id: "17b3c315-a7b7-47e0-8aa4-1ba87bafbf59",
        commu_id: "002-WATERGATE",
        override_sensors: {
          STATUS_FULLY_OPEN: { initial_value: 0, min: 0, max: 1 },
          STATUS_FULLY_CLOSE: { initial_value: 0, min: 0, max: 1 },
          STATUS_GATE_ON: { initial_value: 0, min: 0, max: 1 },
          SENSOR_DOOR_LEVEL: { initial_value: 4, min: 0, max: 500 },   // cm
          TIME_GATE_OPEN: { initial_value: 0 },
          GATE_WIDTH: { initial_value: 2.00 },
          GATE_HEIGHT: { initial_value: 5.00 },
          GATE_SILL_ELEVATION: { initial_value: 0.00 },
          ERROR_OVERLOAD: { initial_value: 0 },
          SELECTOR: { initial_value: "ONLINE" },
          MODE: { initial_value: "NORMAL" },
        },
        offline: false,
        offline_sensors: []
      },
      {
        template: "WATER_PUMP_v1",
        id: "8765294b-0196-4da2-9b3e-74a0035df34d",
        commu_id: "001-WATERPUMP",
        override_sensors: {
          SENSOR_VIBRATION: { initial_value: 2.5 },
          SENSOR_CURRENT: { initial_value: 0 },
          SENSOR_TEMP_MAIN_BEARING: { initial_value: 50 },
          SENSOR_TEMP_SUPPORT_BEARING: { initial_value: 51 },
          SENSOR_TEMP_STATOR_WINDING_1: { initial_value: 52 },
          SENSOR_TEMP_STATOR_WINDING_2: { initial_value: 53 },
          SENSOR_TEMP_STATOR_WINDING_3: { initial_value: 54 },
          SENSOR_WATER_FLOW: { initial_value: 0 },
          SENSOR_VOLTAGE: { initial_value: 220 },
          SENSOR_POWER: { initial_value: 0 },
          ERROR_EARTH_LEAKAGE: { initial_value: 0 },
          STATUS_PUMP_ON: { initial_value: 0 },
          SELECTOR: { initial_value: "ONLINE" },
          MODE: { initial_value: "NORMAL" },           //NORMAL | TIMEOUT | DISCARDED | INTERRUPT
        },
        offline: false,
        offline_sensors: [],
      },
      {
        template: "TRASH_SCREEN_v1",
        id: "a1b2c3d4-5e6f-7a8b-9c0d-1e2f3a4b5c6d",
        commu_id: "001-TRASHSCREEN",
        override_sensors: {
          SENSOR_VOLTAGE: { initial_value: 0 },
          SENSOR_CURRENT: { initial_value: 0 },
          TIME_MIN: { initial_value: 0 },
          TIME_HOUR: { initial_value: 0 },
          STATUS_SCREEN_ON: { initial_value: 0 },
          SELECTOR: { initial_value: "ONLINE" },
          MODE: { initial_value: "NORMAL" },
          ERROR_EARTH_LEAKAGE: { initial_value: 0 },
          ERROR_OVERLOAD: { initial_value: 0 },
          ERROR_EMERGENCY: { initial_value: 0 },
          ERROR_TORQUE: { initial_value: 0 }
        },
        offline: false,
        offline_sensors: []
      },
      {
        template: "TRASH_CONVEYOR_v1",
        id: "b2c3d4e5-6f7a-8b9c-0d1e-2f3a4b5c6d7e",
        commu_id: "001-TRASHCONVEYOR",
        override_sensors: {
          SENSOR_VOLTAGE: { initial_value: 0 },
          SENSOR_CURRENT: { initial_value: 0 },
          TIME_MIN: { initial_value: 0 },
          TIME_HOUR: { initial_value: 0 },
          STATUS_CONVEYOR_ON: { initial_value: 0 },
          SELECTOR: { initial_value: "ONLINE" },
          MODE: { initial_value: "NORMAL" },
          ERROR_EARTH_LEAKAGE: { initial_value: 0 },
          ERROR_OVERLOAD: { initial_value: 0 },
          ERROR_EMERGENCY: { initial_value: 0 },
          ERROR_TORQUE: { initial_value: 0 }
        },
        offline: false,
        offline_sensors: []
      }
    ],
    runoff: 0.3,                          // impact rate (%)
    rain_to_rise_delay: 15,               // impacted delay time (minutes)
    passive_drainage_rate: 0.05,          // m³/s
    mqtt_targets: ["test-cluster"],       // MQTT Broker
    simulate_mode: true,
    updated_at: Date.now()
  }
};

// Delete old station configuration
flow.set("_stations", undefined);

// Update new station configuration w/ timestamp
// stations['updated_at'] = Date.now();
flow.set("_stations", stations);

return msg;