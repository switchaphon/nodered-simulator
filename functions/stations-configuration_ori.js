/**
 * Node ID: 44d26d0dbda7c4ab
 * Node Name: Stations Configuration
 * Node Type: function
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
  teststation001: {
    station_id: "teststation001",
    station_name: "Test Station 001",
    devices: [
      {
        template: "WATER_LEVEL_SENSOR_v1",
        id: "2463b42a-525a-4a0e-b273-6ba2390dac73",
        commu_id: "001-WATERLEVEL",
        offline: false,
        override_sensors: {
          SENSOR_WATER_LEVEL: {
            initial_value: 1.19,
            rate_per_hour: 0.2,
            min: -2,
            max: 2.33,
            situation: [
              {
                from: "07:00",
                to: "11:00",
                case: "down"
              },
              {
                from: "11:00",
                to: "13:00",
                case: "up"
              },
              {
                from: "13:00",
                to: "15:00",
                case: "down"
              },
              {
                from: "15:00",
                to: "18:00",
                case: "up"
              },
              {
                from: "18:00",
                to: "21:00",
                case: "down"
              },
              {
                from: "21:00",
                to: "01:00",
                case: "up"
              },
              {
                from: "01:00",
                to: "04:00",
                case: "stable"
              },
              {
                from: "04:00",
                to: "06:00",
                case: "up"
              }
            ]
          }
        },
        offline_sensors: [],
        bias_factor: 0.15
      },
      {
        template: "WATER_LEVEL_SENSOR_v1",
        id: "0069b8cd-4d9c-4d88-8039-658b7a40858e",
        commu_id: "003-WATERLEVEL",
        offline: false,
        override_sensors: {
          SENSOR_WATER_LEVEL: {
            position: "outside",
            initial_value: 0.49,
            rate_per_hour: 0.2,
            situation: [
              {
                from: "07:00",
                to: "11:00",
                case: "down"
              },
              {
                from: "11:00",
                to: "13:00",
                case: "up"
              },
              {
                from: "13:00",
                to: "15:00",
                case: "down"
              },
              {
                from: "15:00",
                to: "18:00",
                case: "up"
              },
              {
                from: "18:00",
                to: "21:00",
                case: "down"
              },
              {
                from: "21:00",
                to: "01:00",
                case: "up"
              },
              {
                from: "01:00",
                to: "04:00",
                case: "stable"
              },
              {
                from: "04:00",
                to: "06:00",
                case: "up"
              }
            ]
          }
        },
        offline_sensors: []
      },
      {
        template: "RAINFALL_SENSOR_v1",
        id: "08977bcf-ea69-49b2-86fd-4308d042c396",
        commu_id: "001-RAINFALL",
        offline: false,
        override_sensors: {
          SENSOR_RAINFALL: {
            rate_per_hour: 0,
            situation: [
              {
                from: "00:00",
                to: "06:00",
                case: "dry",
                rate_per_hour: 0
              },
              {
                from: "06:00",
                to: "08:00",
                case: "light",
                rate_per_hour: 5
              },
              {
                from: "08:00",
                to: "10:00",
                case: "medium",
                rate_per_hour: 15
              },
              {
                from: "10:00",
                to: "12:00",
                case: "heavy",
                rate_per_hour: 35
              },
              {
                from: "12:00",
                to: "14:00",
                case: "medium",
                rate_per_hour: 15
              },
              {
                from: "14:00",
                to: "23:59",
                case: "dry",
                rate_per_hour: 0
              }
            ]
          }
        },
        offline_sensors: []
      },
      {
        template: "WATER_QUALITY_SENSOR_v1",
        id: "0069b8cd-4d9c-4d88-8039-658b7a40858f",
        commu_id: "001-WATERQUALITY",
        offline: false,
        override_sensors: {
          SENSOR_WATER_PH: {
            initial_value: 8
          },
          SENSOR_WATER_O2: {
            initial_value: 3
          },
          SENSOR_WATER_SALINITY: {
            initial_value: 10
          },
          SENSOR_WATER_CONDUCTIVITY: {
            initial_value: 20
          },
          SENSOR_WATER_TEMPERATURE: {
            initial_value: 31
          }
        },
        offline_sensors: []
      },
      {
        template: "WATER_GATE_v1",
        id: "f76e6c72-d1fd-4eb4-aca6-7ad606b655a1",
        commu_id: "001-WATERGATE",
        offline: false,
        disable_abort: 0,
        override_sensors: {
          STATUS_FULLY_OPEN: {
            initial_value: 0,
            min: 0,
            max: 1
          },
          STATUS_FULLY_CLOSE: {
            initial_value: 1,
            min: 0,
            max: 1
          },
          STATUS_GATE_ON: {
            initial_value: 0,
            min: 0,
            max: 1
          },
          SENSOR_DOOR_LEVEL: {
            initial_value: 0,
            min: 0,
            max: 500
          },
          TIME_GATE_OPEN: {
            initial_value: 0
          },
          GATE_WIDTH: {
            initial_value: 200
          },
          GATE_HEIGHT: {
            initial_value: 500
          },
          GATE_SILL_ELEVATION: {
            initial_value: 0
          },
          SELECTOR: {
            initial_value: "ONLINE"
          },
          MODE: {
            initial_value: "NORMAL"
          },
          ERROR_OVERLOAD: {
            initial_value: 0
          }
        },
        offline_sensors: []
      },
      {
        template: "WATER_PUMP_v1",
        id: "b46fd2b0-bed8-4308-80ca-78d57a8ee05f",
        commu_id: "001-WATERPUMP",
        offline: false,
        override_sensors: {
          SENSOR_VIBRATION: {
            initial_value: 2.5
          },
          SENSOR_CURRENT: {
            initial_value: 44
          },
          SENSOR_TEMP_MAIN_BEARING: {
            initial_value: 50
          },
          SENSOR_TEMP_SUPPORT_BEARING: {
            initial_value: 51
          },
          SENSOR_TEMP_STATOR_WINDING_1: {
            initial_value: 52
          },
          SENSOR_TEMP_STATOR_WINDING_2: {
            initial_value: 53
          },
          SENSOR_TEMP_STATOR_WINDING_3: {
            initial_value: 54
          },
          SENSOR_WATER_FLOW: {
            initial_value: 0
          },
          SENSOR_VOLTAGE: {
            initial_value: 220
          },
          SENSOR_POWER: {
            initial_value: 0
          },
          ERROR_EARTH_LEAKAGE: {
            initial_value: 0
          },
          STATUS_PUMP_ON: {
            initial_value: 1
          },
          SELECTOR: {
            initial_value: "ONLINE"
          },
          MODE: {
            initial_value: "NORMAL"
          }
        },
        offline_sensors: []
      },
      {
        template: "MOBILE_PUMP_v1",
        id: "0916e117-4322-4822-a31e-6b12c682cccd",
        commu_id: "001-MOBILEPUMP",
        offline: false,
        override_sensors: {
          STATUS_PUMP_ON: {
            initial_value: 1
          },
          GPS_LATITUDE: {
            initial_value: 15.222578
          },
          GPS_LONGITUDE: {
            initial_value: 104.8557971
          }
        },
        offline_sensors: []
      }
    ],
    area: 10000,
    runoff: 0.3,
    rain_to_rise_delay: 15,
    passive_drainage_rate: 0.05,
    simulate_mode: true,
    mqtt_targets: [
      "dev-cluster"
    ]
  }
};

//Delete old station configuration
flow.set("_stations", undefined);

//Update new station configuration w/ timestamp
// stations['updated_at'] = Date.now();
flow.set("_stations", stations);

return msg;
