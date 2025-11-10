/**
 * Function: for "WATER_GATE"
 * Node ID: 415a7875f11dbc42
 * Group: 0d9b6b916e3f127c
 */

/**
 * Node-RED Function Node: Simulate_WATER_GATE
 * -----------------------------------------
 * This node simulates water gate behavior with:
 * - Door level control and movement
 * - Flow rate calculations based on water levels
 * - Error condition handling
 * - Sensor simulation (current, voltage, etc.)
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}  

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");
const calculateGateFlow = global.get("sim_calculateGateFlow");

const { station_id, devices, mqtt_targets } = msg.payload;
const timestamp = Date.now();
const stationPrefix = station_id.toUpperCase();

let messages = [];

for (const commuId in devices) {
    const device = devices[commuId];
    const template = flow.get("_device_templates")[device.template];
    const ctxPrefix = `prev_${stationPrefix}-${commuId}_`;
    const offlineSensors = device.offline_sensors;

    // Fetch gate parameters
    const gateWidth = getSensorValue(ctxPrefix, flow, device, template, "GATE_WIDTH");
    const gateHeight = getSensorValue(ctxPrefix, flow, device, template, "GATE_HEIGHT");
    const gateSillElevation = getSensorValue(ctxPrefix, flow, device, template, "GATE_SILL_ELEVATION");

    // Fetch sensor values
    let statusFullyOpen = getSensorValue(ctxPrefix, flow, device, template, "STATUS_FULLY_OPEN");
    let statusFullyClose = getSensorValue(ctxPrefix, flow, device, template, "STATUS_FULLY_CLOSE");
    let statusGateOn = getSensorValue(ctxPrefix, flow, device, template, "STATUS_GATE_ON");
    let sensorDoorLevel = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_DOOR_LEVEL");

    let selector = getSensorValue(ctxPrefix, flow, device, template, "SELECTOR");
    let mode = getSensorValue(ctxPrefix, flow, device, template, "MODE");
    
    // Fetch error states
    let errorEarthLeakage = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EARTH_LEAKAGE");
    let errorTorque = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TORQUE");
    let errorOverload = getSensorValue(ctxPrefix, flow, device, template, "ERROR_OVERLOAD");
    let errorEmergency = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EMERGENCY");

    // Get target door level and movement parameters
    // const targetDoorLevel = device.override_sensors?.SENSOR_DOOR_LEVEL?.initial_value ??
    //     template.sensors.SENSOR_DOOR_LEVEL.initial_value;
    const targetDoorLevel = flow.get(ctxPrefix + "SENSOR_TARGET_DOOR_LEVEL") ?? sensorDoorLevel;
    const lastDoorLevel = flow.get(ctxPrefix + "SENSOR_DOOR_LEVEL") ?? sensorDoorLevel;
    const step = clamp(randomValue(10, 20), 10, 20);
    const tolerance = 1;

    // Get electrical parameters
    const sensorCurrentMin = device.override_sensors?.SENSOR_CURRENT?.min ?? template.sensors.SENSOR_CURRENT.min;
    const sensorCurrentMax = device.override_sensors?.SENSOR_CURRENT?.max ?? template.sensors.SENSOR_CURRENT.max;
    const sensorVoltageMin = device.override_sensors?.SENSOR_VOLTAGE?.min ?? template.sensors.SENSOR_VOLTAGE.min;
    const sensorVoltageMax = device.override_sensors?.SENSOR_VOLTAGE?.max ?? template.sensors.SENSOR_VOLTAGE.max;

    let sensorCurrent = flow.get(ctxPrefix + "SENSOR_CURRENT") ?? sensorCurrentMin;
    let sensorVoltage = flow.get(ctxPrefix + "SENSOR_VOLTAGE") ?? sensorVoltageMin;

    // Check for any errors
    let hasError = false;

    for (const sensorKey in { ...device.override_sensors, ...template?.sensors }) {
        if (sensorKey.startsWith('ERROR_')) {
            const currentValue = getSensorValue(ctxPrefix, flow, device, template, sensorKey);
            if (currentValue == 1) {
                hasError = true;
                flow.set(ctxPrefix + "ERROR", 1);
                // node.warn(ctxPrefix + " Found ERROR_XXX");
                break;
            }
        }
    }

    // If all ERROR_XXX key is "0" then delete `ctxPrefix + "ERROR"` 
    if (!hasError) {
        // node.warn(ctxPrefix+" no more ERROR_XXX");
        flow.set(ctxPrefix + "ERROR", undefined);
    }

    // Get water levels for flow calculation
    const upstreamLevel = flow.get(`prev_${stationPrefix}-WATERLEVEL_UPSTREAM`);
    const downstreamLevel = flow.get(`prev_${stationPrefix}-WATERLEVEL_DOWNSTREAM`);

    // Calculate flow rate
    const flowRate = calculateGateFlow({
        width: gateWidth,
        height: gateHeight,
        doorLevel: sensorDoorLevel,
        upstreamLevel,
        downstreamLevel
    });

    // Simulate gate behavior
    if (hasError) {
        if (DEBUG) {
            node.warn("WATER_GATE hasError");
        }
        // Stop gate movement but maintain position
        statusGateOn = 0;
        sensorDoorLevel = lastDoorLevel;
        sensorCurrent = Math.max(sensorCurrentMin, sensorCurrent - 0.1);
        sensorVoltage = Math.max(sensorVoltageMin, sensorVoltage - 0.5);
    } else {
        // Normal operation
        if (DEBUG) {
            node.warn("WATER_GATE Normal")
            node.warn("door level" + JSON.stringify({
                doorLevel: sensorDoorLevel,
                targetDoorLevel: targetDoorLevel,
            }, null, 2));
        }
        if (Math.abs(targetDoorLevel - lastDoorLevel) > tolerance) {
            if (targetDoorLevel > lastDoorLevel) {
                sensorDoorLevel = Math.min(lastDoorLevel + step, targetDoorLevel);
                statusFullyClose = 0;
                statusFullyOpen = 0;
                statusGateOn = 1; // opening
                if (DEBUG) {
                    node.warn("Gate opening");
                    node.warn("door level" + JSON.stringify({
                        doorLevel: sensorDoorLevel,
                        targetDoorLevel: targetDoorLevel,
                    }, null, 2));
                }
            } else {
                sensorDoorLevel = Math.max(lastDoorLevel - step, targetDoorLevel);
                statusFullyClose = 0;
                statusFullyOpen = 0;
                statusGateOn = 2; // closing
                if (DEBUG) {
                    node.warn("Gate closing");
                    node.warn("door level" + JSON.stringify({
                        doorLevel: sensorDoorLevel,
                        targetDoorLevel: targetDoorLevel,
                    }, null, 2));
                }
            }

            // Simulate electrical parameters during movement
            sensorCurrent = clamp(sensorCurrent + randomValue(-0.2, 0.2), sensorCurrentMin, sensorCurrentMax);
            sensorVoltage = clamp(sensorVoltage + randomValue(-1.0, 1.0), sensorVoltageMin, sensorVoltageMax);

            if (Math.abs(sensorDoorLevel - targetDoorLevel) <= tolerance) {
                sensorDoorLevel = targetDoorLevel;
                statusGateOn = 0;
                sensorCurrent = Math.max(sensorCurrentMin, sensorCurrent - 10.1);
                sensorVoltage = Math.max(sensorVoltageMin, sensorVoltage - 0.5);
            }
        } else {
            statusGateOn = 0;
            sensorCurrent = Math.max(sensorCurrentMin, sensorCurrent - 10.1);
            sensorVoltage = Math.max(sensorVoltageMin, sensorVoltage - 0.5);
            if (DEBUG) {
                node.warn("Gate stop");
                node.warn("door level" + JSON.stringify({
                    doorLevel: sensorDoorLevel,
                    targetDoorLevel: targetDoorLevel,
                }, null, 2));
            }
            if (DEBUG) {
                if (statusGateOn == 0) {
                    if (sensorDoorLevel >= gateHeight) {
                        node.warn("FullyOpen");
                    } else if (sensorDoorLevel <= 2) {
                        node.warn("FullyClose");
                    } else {
                        node.warn("JustOpen");
                    }
                }
            }
        }
    }

    // Update status based on door position
    statusFullyOpen = sensorDoorLevel >= gateHeight ? 1 : 0;
    statusFullyClose = sensorDoorLevel <= tolerance ? 1 : 0;

    if (DEBUG) {
        node.warn("Update flow context" + JSON.stringify({
            SENSOR_CURRENT: sensorCurrent,
            SENSOR_VOLTAGE: sensorVoltage,
            STATUS_FULLY_OPEN: statusFullyOpen,
            STATUS_FULLY_CLOSE: statusFullyClose,
            STATUS_GATE_ON: statusGateOn,
            SENSOR_DOOR_LEVEL: sensorDoorLevel,
            SELECTOR: selector,
            MODE: mode,
        }, null, 2));
    }

    // Store gate parameters in flow context for command handler to use
    flow.set(ctxPrefix + "GATE_WIDTH", gateWidth);
    flow.set(ctxPrefix + "GATE_HEIGHT", gateHeight);
    flow.set(ctxPrefix + "GATE_SILL_ELEVATION", gateSillElevation);

    // Update flow context
    flow.set(ctxPrefix + "SENSOR_CURRENT", sensorCurrent);
    flow.set(ctxPrefix + "SENSOR_VOLTAGE", sensorVoltage);
    flow.set(ctxPrefix + "STATUS_FULLY_OPEN", statusFullyOpen);
    flow.set(ctxPrefix + "STATUS_FULLY_CLOSE", statusFullyClose);
    flow.set(ctxPrefix + "STATUS_GATE_ON", statusGateOn);
    flow.set(ctxPrefix + "SENSOR_DOOR_LEVEL", sensorDoorLevel);
    flow.set(ctxPrefix + "FLOW_RATE", flowRate);
    flow.set(ctxPrefix + "SELECTOR", selector);
    flow.set(ctxPrefix + "MODE", mode);
    flow.set(ctxPrefix + "ERROR_EARTH_LEAKAGE", errorEarthLeakage);
    flow.set(ctxPrefix + "ERROR_TORQUE", errorTorque);
    flow.set(ctxPrefix + "ERROR_OVERLOAD", errorOverload);
    flow.set(ctxPrefix + "ERROR_EMERGENCY", errorEmergency);

    // Prepare MQTT payload
    let data = {
        station: station_id,
        measurement: "WATER_GATE",
        type: null,
        timestamp
    };

    // Add sensor values to payload
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_CURRENT", parseFloat(sensorCurrent.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_VOLTAGE", parseFloat(sensorVoltage.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "STATUS_FULLY_OPEN", statusFullyOpen, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "STATUS_FULLY_CLOSE", statusFullyClose, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "STATUS_GATE_ON", statusGateOn, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_DOOR_LEVEL", parseFloat(sensorDoorLevel.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "FLOW_RATE", parseFloat(flowRate.toFixed(3)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "GATE_WIDTH", gateWidth, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "GATE_HEIGHT", gateHeight, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "GATE_SILL_ELEVATION", gateSillElevation, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SELECTOR", selector, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "MODE", mode, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EARTH_LEAKAGE", errorEarthLeakage, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TORQUE", errorTorque, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_OVERLOAD", errorOverload, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EMERGENCY", errorEmergency, offlineSensors);

    // Add messages for each MQTT target
    for (let target of mqtt_targets || []) {
        messages.push({
            topic: `data_stream/${station_id}/water_gate`,
            payload: data,
            mqtt_target: target
        });
    }
}

return [messages];
