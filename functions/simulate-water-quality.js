/**
 * Function: for "WATER_QUALITY"
 * Node ID: 2f4260c9134b19f9
 * Group: a6d6bcba881f179b
 */

/**
 * Node-RED Function Node: Testing_WATER_QUALITY
 * ------------------------------------------
 * This node simulates water quality sensor data with:
 * - pH levels
 * - Dissolved oxygen (O2)
 * - Salinity
 * - Conductivity
 * - Temperature
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("=== Testing_WATER_QUALITY Start ===");
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");

const { station_id, devices, mqtt_targets } = msg.payload;
const timestamp = Date.now();
const stationPrefix = station_id.toUpperCase();

let messages = [];

for (const commuId in devices) {
    const device = devices[commuId];
    const template = flow.get("_device_templates")[device.template];
    const ctxPrefix = `prev_${stationPrefix}-${commuId}_`;
    const offlineSensors = device.offline_sensors;

    // Fetch sensor values with overrides or defaults
    let sensorWaterPH = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_WATER_PH");
    let sensorWaterO2 = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_WATER_O2");
    let sensorWaterSalinity = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_WATER_SALINITY");
    let sensorWaterConductivity = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_WATER_CONDUCTIVITY");
    let sensorWaterTemperature = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_WATER_TEMPERATURE");

    if (DEBUG) {
        node.warn("Update flow context" + JSON.stringify({
            SENSOR_WATER_PH: sensorWaterPH,
            SENSOR_WATER_O2: sensorWaterO2,
            SENSOR_WATER_SALINITY: sensorWaterSalinity,
            SENSOR_WATER_CONDUCTIVITY: sensorWaterConductivity,
            SENSOR_WATER_TEMPERATURE: sensorWaterTemperature
        }, null, 2));
    }

    // Update flow context
    flow.set(ctxPrefix + "SENSOR_WATER_PH", sensorWaterPH);
    flow.set(ctxPrefix + "SENSOR_WATER_O2", sensorWaterO2);
    flow.set(ctxPrefix + "SENSOR_WATER_SALINITY", sensorWaterSalinity);
    flow.set(ctxPrefix + "SENSOR_WATER_CONDUCTIVITY", sensorWaterConductivity);
    flow.set(ctxPrefix + "SENSOR_WATER_TEMPERATURE", sensorWaterTemperature);

    // Prepare MQTT payload
    let data = {
        station: station_id,
        measurement: "MEASUREMENT_DEVICE",
        type: "WATER_QUALITY",
        timestamp
    };

    // Add all sensor values to payload
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_WATER_PH", parseFloat(sensorWaterPH.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_WATER_O2", parseFloat(sensorWaterO2.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_WATER_SALINITY", parseFloat(sensorWaterSalinity.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_WATER_CONDUCTIVITY", parseFloat(sensorWaterConductivity.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_WATER_TEMPERATURE", parseFloat(sensorWaterTemperature.toFixed(2)), offlineSensors);

    // Add messages for each MQTT target
    for (let target of mqtt_targets || []) {
        messages.push({
            topic: `data_stream/${station_id}/measurement_device/water_quality`,
            payload: data,
            mqtt_target: target
        });
    }
}

return [messages];