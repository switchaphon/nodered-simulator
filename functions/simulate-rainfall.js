/**
 * Function: for "RAINFALL"
 * Node ID: 22a799da33c8b1dc
 * Group: 0d9b6b916e3f127c
 */

/**
 * Node-RED Function Node: Simulate_RAINFALL
 * ---------------------------------------
 * This node simulates rainfall sensor data with:
 * - Rainfall rate calculation based on situations
 * - Accumulation tracking
 * - Time-based reset cycles
 * - Historical data management for water level impact calculation
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming msg.payload: " + JSON.stringify(msg.payload, null, 2));
}

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");
const manageRainfallHistory = global.get("sim_manageRainfallHistory");

// Utility functions
function timeToMinutes(timeStr) {
    const [hours, minutes] = timeStr.split(':').map(Number);
    return hours * 60 + minutes;
}

function isTimeInRange(timeStr, from, to) {
    const time = timeToMinutes(timeStr);
    const fromTime = timeToMinutes(from);
    const toTime = timeToMinutes(to);

    if (fromTime <= toTime) {
        return time >= fromTime && time <= toTime;
    } else {
        return time >= fromTime || time <= toTime;
    }
}

function getCurrentTimeStr() {
    const now = new Date();
    return now.toTimeString().slice(0, 5);
}

function getCurrentSituationRatePerHour(situations, currentTime) {
    if (!situations || !Array.isArray(situations)) return null;
    const timeStr = currentTime || getCurrentTimeStr();
    const matchingSituation = situations.find(situation =>
        isTimeInRange(timeStr, situation.from, situation.to)
    );
    return matchingSituation ? matchingSituation.rate_per_hour : null;
}

// Retrieve configurations
const devices_templates = flow.get("_device_templates");
// const stations = flow.get("_stations");
const timestamp = Date.now();

// node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));

// รับข้อมูลจาก payload โดยตรง
const { station_id, devices: stationDevices, area, runoff, rain_to_rise_delay, passive_drainage_rate, mqtt_targets } = msg.payload;
const stationPrefix = station_id.toUpperCase();

// node.warn("Payload info:" + JSON.stringify({
//     station_id: station_id,
//     stationDevices: stationDevices
// }, null, 2));

// Array to collect rainfall data
let rainfallData = [];

// Get rainfall history from flow context
// const rainHistoryKey = "_rainfall_history";
let rainHistory = flow.get("_rainfall_history") || {};

// Process each station
// for (let stationId in stations) {
    // const station = stations[stationId];
    // const stationPrefix = stationId.toUpperCase();

    // Process each device in the station
for (let commuId in stationDevices) {
    const device = stationDevices[commuId];
    // station.devices.forEach(device => {
        if (device.offline) return;

        const template = devices_templates[device.template];
        // if (!template || template.measurement !== "MEASUREMENT_DEVICE" || template.type !== "RAINFALL") return;

        // const commuId = device.commu_id;

        // Process each sensor in the device
        for (let sensorKey in template.sensors) {
            if (device.offline_sensors?.includes(sensorKey)) continue;

            const tmplSensor = template.sensors[sensorKey];
            const overrideSensor = device.override_sensors?.[sensorKey] || {};

            // Get flow context keys
            const flowKey = `prev_${stationPrefix}-${commuId}_${sensorKey}`;
            const accKey = `accum_${stationPrefix}_${commuId}_${sensorKey}`;
            const lastResetKey = `last_reset_${stationPrefix}_${commuId}_${sensorKey}`;

            // Get or initialize previous value
            let prev = flow.get(flowKey);
            if (prev === undefined) {
                // Try to get rate from current situation
                const situationRate = getCurrentSituationRatePerHour(overrideSensor.situation);
                prev = situationRate !== null ? situationRate :
                    overrideSensor.rate_per_hour !== undefined ? overrideSensor.rate_per_hour :
                        tmplSensor.rate_per_hour !== undefined ? tmplSensor.rate_per_hour : 0;
            }

            // Handle rainfall simulation
            let selectedCase = null;
            let usedRate = prev;

            // Check for current situation override
            const currentSituationRate = getCurrentSituationRatePerHour(overrideSensor.situation);
            if (currentSituationRate !== null) {
                usedRate = currentSituationRate;
                selectedCase = "from_situation";
            }

            // Simulate rainfall accumulation
            let accumulated = flow.get(accKey) || 0;
            const increment = (usedRate / 3600) * 15; // 15 seconds interval
            accumulated += increment;

            let lastReset = flow.get(lastResetKey) || 0;
            let value;
            let isReset = false;

            // Reset accumulation every minute
            if (!lastReset || (timestamp - lastReset) >= 60000) {
                value = parseFloat(accumulated.toFixed(4));
                accumulated = 0;
                lastReset = timestamp;
                isReset = true;
            } else {
                value = parseFloat(accumulated.toFixed(4));
            }

            // Update flow context
            flow.set(accKey, accumulated);
            flow.set(lastResetKey, lastReset);
            flow.set(flowKey, value);

            // Update rainfall history
            rainHistory = manageRainfallHistory({
                history: rainHistory,
                station_id,
                currentRate: usedRate,
                timestamp
            });

            // Add to rainfall data array
            rainfallData.push({
                station_id: station_id,
                device_id: device.id,
                commu_id: commuId,
                sensor_key: sensorKey,
                rainfall_rate: usedRate,          // mm/hr
                accumulated: value,               // mm
                timestamp: timestamp,
                is_reset: isReset,
                situation: selectedCase,
                station_params: {
                    area: area || 10000, // m² (default 1 hectare),
                    bias_factor: device.bias_factor ?? 0.1,
                    runoff: runoff || 0.3,
                    rain_delay: rain_to_rise_delay || 0,
                    passive_drainage_rate: passive_drainage_rate || 0.05
                }
            });
        }
    // });
    }
// }

// Store rainfall data and history in flow context
flow.set("_rainfall_history", rainHistory);
flow.set("_rainfall_data", rainfallData);

// Prepare MQTT messages
let messages = [];

// Process each rainfall data entry for MQTT
rainfallData.forEach(data => {
    const sensorKey = `${data.station_id.toUpperCase()}-${data.commu_id}_SENSOR_RAINFALL`;

    // Prepare MQTT payload
    let mqttPayload = {
        station: data.station_id,
        measurement: "MEASUREMENT_DEVICE",
        type: "RAINFALL",
        timestamp: data.timestamp
    };

    // Add sensor value to payload
    mqttPayload[sensorKey] = data.accumulated;

    // Add messages for each MQTT target
    for (let target of mqtt_targets) {
        messages.push({
            topic: `data_stream/${data.station_id}/measurement_device/rainfall`,
            payload: mqttPayload,
            mqtt_target: target
        });
    }
});

return [messages, rainfallData];