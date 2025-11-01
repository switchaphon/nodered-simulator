/**
 * Function: for "TRASH_CONVEYOR"
 * Node ID: 48fba427eb195e75
 * Group: a6d6bcba881f179b
 */

/**
 * Node-RED Function Node: Testing_TRASH_CONVEYOR
 * -----------------------------------------
 * This node provides fixed/static values for trash conveyor testing:
 * - No dynamic simulation
 * - Returns sensor values as-is from device overrides
 * - Useful for predictable testing scenarios
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}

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

    // Fetch sensor values with overrides or defaults (no dynamic changes)
    let sensorCurrent = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_CURRENT");
    let sensorVoltage = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_VOLTAGE");
    let timeMin = getSensorValue(ctxPrefix, flow, device, template, "TIME_MIN");
    let timeHour = getSensorValue(ctxPrefix, flow, device, template, "TIME_HOUR");

    // Error sensors
    let errorEarthLeakage = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EARTH_LEAKAGE");
    let errorOverload = getSensorValue(ctxPrefix, flow, device, template, "ERROR_OVERLOAD");
    let errorEmergency = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EMERGENCY");
    let errorTorque = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TORQUE");

    // Fetch status values
    let statusConveyorOn = getSensorValue(ctxPrefix, flow, device, template, "STATUS_CONVEYOR_ON");
    let selector = getSensorValue(ctxPrefix, flow, device, template, "SELECTOR");
    let mode = getSensorValue(ctxPrefix, flow, device, template, "MODE");

    if (DEBUG) {
        node.warn("Testing mode - static values" + JSON.stringify({
            SENSOR_CURRENT: sensorCurrent,
            SENSOR_VOLTAGE: sensorVoltage,
            TIME_MIN: timeMin,
            TIME_HOUR: timeHour,
            STATUS_CONVEYOR_ON: statusConveyorOn,
            SELECTOR: selector,
            MODE: mode,
            ERROR_EARTH_LEAKAGE: errorEarthLeakage,
            ERROR_OVERLOAD: errorOverload,
            ERROR_EMERGENCY: errorEmergency,
            ERROR_TORQUE: errorTorque
        }, null, 2));
    }

    // Update flow context with static values
    flow.set(ctxPrefix + "SENSOR_CURRENT", sensorCurrent);
    flow.set(ctxPrefix + "SENSOR_VOLTAGE", sensorVoltage);
    flow.set(ctxPrefix + "TIME_MIN", timeMin);
    flow.set(ctxPrefix + "TIME_HOUR", timeHour);
    flow.set(ctxPrefix + "STATUS_CONVEYOR_ON", statusConveyorOn);
    flow.set(ctxPrefix + "SELECTOR", selector);
    flow.set(ctxPrefix + "MODE", mode);

    flow.set(ctxPrefix + "ERROR_EARTH_LEAKAGE", errorEarthLeakage);
    flow.set(ctxPrefix + "ERROR_OVERLOAD", errorOverload);
    flow.set(ctxPrefix + "ERROR_EMERGENCY", errorEmergency);
    flow.set(ctxPrefix + "ERROR_TORQUE", errorTorque);

    // Prepare MQTT payload
    let data = {
        station: station_id,
        measurement: "TRASH_CONVEYOR",
        type: null,
        timestamp
    };

    // Add all sensor values to payload
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_CURRENT", parseFloat(sensorCurrent.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_VOLTAGE", parseFloat(sensorVoltage.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "TIME_MIN", Math.floor(timeMin), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "TIME_HOUR", Math.floor(timeHour), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "STATUS_CONVEYOR_ON", statusConveyorOn, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SELECTOR", selector, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "MODE", mode, offlineSensors);

    // Add error states
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EARTH_LEAKAGE", errorEarthLeakage, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_OVERLOAD", errorOverload, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EMERGENCY", errorEmergency, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TORQUE", errorTorque, offlineSensors);

    // Add messages for each MQTT target
    for (let target of mqtt_targets || []) {
        messages.push({
            topic: `data_stream/${station_id}/trash_conveyor`,
            payload: data,
            mqtt_target: target
        });
    }
}

return [messages];
