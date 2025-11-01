/**
 * Function: for "TRASH_CONVEYOR"
 * Node ID: a8ec771abb4b7c71
 * Group: 0d9b6b916e3f127c
 */

/**
 * Node-RED Function Node: Simulate_TRASH_CONVEYOR
 * -----------------------------------------
 * This node simulates trash conveyor behavior with:
 * - Conveyor motor operation based on ON/OFF status
 * - Electrical parameter simulation (voltage, current)
 * - Operating time tracking
 * - Error condition handling
 */

const DEBUG = false;

if (DEBUG) {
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

    // Get min/max values with overrides
    const sensorCurrentMin = device.override_sensors?.SENSOR_CURRENT?.min ?? template.sensors.SENSOR_CURRENT.min;
    const sensorCurrentMax = device.override_sensors?.SENSOR_CURRENT?.max ?? template.sensors.SENSOR_CURRENT.max;
    const sensorVoltageMin = device.override_sensors?.SENSOR_VOLTAGE?.min ?? template.sensors.SENSOR_VOLTAGE.min;
    const sensorVoltageMax = device.override_sensors?.SENSOR_VOLTAGE?.max ?? template.sensors.SENSOR_VOLTAGE.max;

    // Check for any errors
    let hasError = false;

    for (const sensorKey in { ...device.override_sensors, ...template?.sensors }) {
        if (sensorKey.startsWith('ERROR_')) {
            const currentValue = getSensorValue(ctxPrefix, flow, device, template, sensorKey);
            if (currentValue == 1) {
                hasError = true;
                flow.set(ctxPrefix + "ERROR", 1);
                break;
            }
        }
    }

    // If all ERROR_XXX key is "0" then delete `ctxPrefix + "ERROR"`
    if (!hasError) {
        flow.set(ctxPrefix + "ERROR", undefined);
    }

    if (hasError || selector === 'STOP') {
        // Force stop conveyor
        statusConveyorOn = 0;
    }

    if (statusConveyorOn === 1) {
        // CONVEYOR ON - Simulate increasing current/voltage and time tracking
        sensorCurrent = clamp(sensorCurrent + randomValue(-1, 15), sensorCurrentMin, sensorCurrentMax);
        sensorVoltage = clamp(sensorVoltage + randomValue(-1, 15), sensorVoltageMin, sensorVoltageMax);

        // Time tracking - increment based on operating duration
        const lastTimestamp = flow.get(ctxPrefix + "last_time_update") || timestamp;
        const elapsedSeconds = (timestamp - lastTimestamp) / 1000;

        timeMin += elapsedSeconds / 60; // Convert to minutes

        if (timeMin >= 60) {
            timeHour += Math.floor(timeMin / 60);
            timeMin = timeMin % 60;
        }

        flow.set(ctxPrefix + "last_time_update", timestamp);

        // Check for error conditions
        if (sensorCurrent > sensorCurrentMax * 0.95) errorOverload = 1;
        if (sensorVoltage < sensorVoltageMin * 0.9 || sensorVoltage > sensorVoltageMax * 1.1) {
            // Voltage out of range
        }

    } else {
        // CONVEYOR OFF - Simulate cooling and settling
        if (sensorCurrent > sensorCurrentMin) {
            sensorCurrent = Math.max(sensorCurrentMin, sensorCurrent - randomValue(1, 5));
        }
        if (sensorVoltage > sensorVoltageMin) {
            sensorVoltage = Math.max(sensorVoltageMin, sensorVoltage - randomValue(1, 5));
        }

        // Reset error conditions when off
        errorOverload = 0;

        // Don't increment time when off
        flow.set(ctxPrefix + "last_time_update", null);
    }

    if (DEBUG) {
        node.warn("Update flow context" + JSON.stringify({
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

    // Update flow context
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

    if (statusConveyorOn === 1) {
        flow.set(ctxPrefix + "start_time", flow.get(ctxPrefix + "start_time") || timestamp);
    } else {
        flow.set(ctxPrefix + "start_time", null);
    }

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
