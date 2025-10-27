/**
 * Function: for "WATER_PUMP"
 * Node ID: 19ec8b71e444efa9
 * Group: 0d9b6b916e3f127c
 */

/**
 * Node-RED Function Node: Simulate_WATER_PUMP
 * -----------------------------------------
 * This node simulates water pump behavior with:
 * - Pump performance based on operating conditions
 * - Temperature and vibration simulation
 * - Error condition handling
 * - Flow rate calculations
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}  

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");
const calculatePumpFlow = global.get("sim_calculatePumpFlow");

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
    let sensorVibration = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_VIBRATION");
    let sensorCurrent = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_CURRENT");
    let sensorVoltage = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_VOLTAGE");
    let sensorPower = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_POWER");

    // Temperature sensors
    let tempMainBearing = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_MAIN_BEARING");
    let tempSupportBearing = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_SUPPORT_BEARING");
    let tempStatorWinding1 = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_STATOR_WINDING_1");
    let tempStatorWinding2 = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_STATOR_WINDING_2");
    let tempStatorWinding3 = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_STATOR_WINDING_3");

    // Error sensors
    let errorLeakageConnectionHousing = getSensorValue(ctxPrefix, flow, device, template, "ERROR_LEAKAGE_CONNECTION_HOUSING");
    let errorLeakageStatorHousing = getSensorValue(ctxPrefix, flow, device, template, "ERROR_LEAKAGE_STATOR_HOUSING");
    let errorLeakageOilHousing = getSensorValue(ctxPrefix, flow, device, template, "ERROR_LEAKAGE_OIL_HOUSING");
    let errorTempMainBearing = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TEMP_MAIN_BEARING");
    let errorTempSupportBearing = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TEMP_SUPPORT_BEARING");
    let errorTempStatorWinding1 = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TEMP_STATOR_WINDING_1");
    let errorTempStatorWinding2 = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TEMP_STATOR_WINDING_2");
    let errorTempStatorWinding3 = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TEMP_STATOR_WINDING_3");
    let errorLowLevelWater = getSensorValue(ctxPrefix, flow, device, template, "ERROR_LOW_LEVEL_WATER");
    let errorHighLevelWater = getSensorValue(ctxPrefix, flow, device, template, "ERROR_HIGH_LEVEL_WATER");
    let errorPhase = getSensorValue(ctxPrefix, flow, device, template, "ERROR_PHASE");
    let errorOverload = getSensorValue(ctxPrefix, flow, device, template, "ERROR_OVERLOAD");
    let errorEmergency = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EMERGENCY");
    let errorVibration = getSensorValue(ctxPrefix, flow, device, template, "ERROR_VIBRATION");
    let errorEarthLeakage = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EARTH_LEAKAGE");
    let errorBuzzer = getSensorValue(ctxPrefix, flow, device, template, "ERROR_BUZZER");

    // Fetch status values
    let statusPump = getSensorValue(ctxPrefix, flow, device, template, "STATUS_PUMP_ON");
    let statusSelector = getSensorValue(ctxPrefix, flow, device, template, "SELECTOR");
    let mode = getSensorValue(ctxPrefix, flow, device, template, "MODE");

    // Get min/max values with overrides
    const sensorCurrentMin = device.override_sensors?.SENSOR_CURRENT?.min ?? template.sensors.SENSOR_CURRENT.min;
    const sensorCurrentMax = device.override_sensors?.SENSOR_CURRENT?.max ?? template.sensors.SENSOR_CURRENT.max;
    const sensorVoltageMin = device.override_sensors?.SENSOR_VOLTAGE?.min ?? template.sensors.SENSOR_VOLTAGE.min;
    const sensorVoltageMax = device.override_sensors?.SENSOR_VOLTAGE?.max ?? template.sensors.SENSOR_VOLTAGE.max;
    const sensorPowerMin = device.override_sensors?.SENSOR_POWER?.min ?? template.sensors.SENSOR_POWER.min;
    const sensorPowerMax = device.override_sensors?.SENSOR_POWER?.max ?? template.sensors.SENSOR_POWER.max;

    // Temperature min/max values
    const tempMainBearingMin = device.override_sensors?.SENSOR_TEMP_MAIN_BEARING?.min ?? template.sensors.SENSOR_TEMP_MAIN_BEARING.min;
    const tempMainBearingMax = device.override_sensors?.SENSOR_TEMP_MAIN_BEARING?.max ?? template.sensors.SENSOR_TEMP_MAIN_BEARING.max;
    const tempSupportBearingMin = device.override_sensors?.SENSOR_TEMP_SUPPORT_BEARING?.min ?? template.sensors.SENSOR_TEMP_SUPPORT_BEARING.min;
    const tempSupportBearingMax = device.override_sensors?.SENSOR_TEMP_SUPPORT_BEARING?.max ?? template.sensors.SENSOR_TEMP_SUPPORT_BEARING.max;
    const tempStatorWindingMin = device.override_sensors?.SENSOR_TEMP_STATOR_WINDING_1?.min ?? template.sensors.SENSOR_TEMP_STATOR_WINDING_1.min;
    const tempStatorWindingMax = device.override_sensors?.SENSOR_TEMP_STATOR_WINDING_1?.max ?? template.sensors.SENSOR_TEMP_STATOR_WINDING_1.max;

    // Vibration min/max values
    const sensorVibrationMin = device.override_sensors?.SENSOR_VIBRATION?.min ?? template.sensors.SENSOR_VIBRATION.min;
    const sensorVibrationMax = device.override_sensors?.SENSOR_VIBRATION?.max ?? template.sensors.SENSOR_VIBRATION.max;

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

    // Get water levels for efficiency calculation
    const upstreamLevel = flow.get(`prev_${stationPrefix}-WATERLEVEL_UPSTREAM`);
    const downstreamLevel = flow.get(`prev_${stationPrefix}-WATERLEVEL_DOWNSTREAM`);
    const headDiff = Math.max(0, upstreamLevel - downstreamLevel);

    // node.warn("calculatePumpFlow" + JSON.stringify({
    //     upstreamLevel: upstreamLevel,
    //     downstreamLevel: downstreamLevel
    // }, null, 2));

    // Calculate pump efficiency based on operating conditions
    const nominalFlow = device.nominal_flow_rate || 0.5; // m³/s
    const nominalHead = device.nominal_head || 5; // meters
    const efficiency = Math.min(1, (headDiff / nominalHead) * 0.9); // Simple efficiency curve

    // Calculate actual flow rate
    const flowRate = calculatePumpFlow({
        nominalFlow,
        pumpStatus: statusPump,
        efficiency
    });

    if (hasError || statusSelector === 'STOP') {
        // Force stop pump
        statusPump = 0;
    }

    if (statusPump === 1) {
        // PUMP ON - Simulate increasing temperatures and vibration
        sensorCurrent = clamp(sensorCurrent + randomValue(-1, 15), sensorCurrentMin, sensorCurrentMax);
        sensorVoltage = clamp(sensorVoltage + randomValue(-1, 15), sensorVoltageMin, sensorVoltageMax);
        //sensorPower = clamp(sensorPower + randomValue(-10, 20), sensorPowerMin, sensorPowerMax);
        sensorPower = (sensorCurrent * sensorVoltage) / 1000 + randomValue(-0.5, 0.5)
        // Temperature simulation with operating time factor
        const operatingTime = (timestamp - (flow.get(ctxPrefix + "start_time") || timestamp)) / 1000;
        const tempIncreaseFactor = Math.min(1, operatingTime / 3600); // Max effect after 1 hour

        tempMainBearing = clamp(tempMainBearing + randomValue(-0.5,0.5) * tempIncreaseFactor, tempMainBearingMin, tempMainBearingMax);
        tempSupportBearing = clamp(tempSupportBearing + randomValue(-0.5, 0.5) * tempIncreaseFactor, tempSupportBearingMin, tempSupportBearingMax);
        tempStatorWinding1 = clamp(tempStatorWinding1 + randomValue(-0.5, 0.5) * tempIncreaseFactor, tempStatorWindingMin, tempStatorWindingMax);
        tempStatorWinding2 = clamp(tempStatorWinding2 + randomValue(-0.5, 0.5) * tempIncreaseFactor, tempStatorWindingMin, tempStatorWindingMax);
        tempStatorWinding3 = clamp(tempStatorWinding3 + randomValue(-0.5, 0.5) * tempIncreaseFactor, tempStatorWindingMin, tempStatorWindingMax);

        // Vibration simulation based on flow rate
        //const vibrationFactor = flowRate / nominalFlow;
        const vibrationFactor = 1.0;
        sensorVibration = clamp(sensorVibration + randomValue(-0.1, 0.1) * vibrationFactor, sensorVibrationMin, sensorVibrationMax);

        // Check for error conditions
        if (sensorCurrent > sensorCurrentMax * 1.1) errorOverload = 1;
        if (sensorVoltage < sensorVoltageMin * 0.9 || sensorVoltage > sensorVoltageMax * 1.1) errorPhase = 1;
        if (tempMainBearing > tempMainBearingMax * 1.1) errorTempMainBearing = 1;
        if (tempSupportBearing > tempSupportBearingMax * 1.1) errorTempSupportBearing = 1;
        // if (Math.max(tempStatorWinding1, tempStatorWinding2, tempStatorWinding3) > tempStatorWindingMax * 1.1) errorTemperature = 1;
        if (sensorVibration > sensorVibrationMax * 1.1) errorVibration = 1;

    } else {
        // PUMP OFF - Simulate cooling and settling
        if (sensorCurrent > sensorCurrentMin) sensorCurrent = Math.max(sensorCurrentMin, sensorCurrent - randomValue(1, 5));
        if (sensorVoltage > sensorVoltageMin) sensorVoltage = Math.max(sensorVoltageMin, sensorVoltage - randomValue(1, 5));
        if (sensorPower > sensorPowerMin) sensorPower = Math.max(sensorPowerMin, sensorPower - randomValue(1, 5));

        // Temperature cooling
        if (tempMainBearing > tempMainBearingMin) tempMainBearing = Math.max(tempMainBearingMin, tempMainBearing - randomValue(1, 5));
        if (tempSupportBearing > tempSupportBearingMin) tempSupportBearing = Math.max(tempSupportBearingMin, tempSupportBearing - randomValue(1, 5));
        if (tempStatorWinding1 > tempStatorWindingMin) tempStatorWinding1 = Math.max(tempStatorWindingMin, tempStatorWinding1 - randomValue(1, 5));
        if (tempStatorWinding2 > tempStatorWindingMin) tempStatorWinding2 = Math.max(tempStatorWindingMin, tempStatorWinding2 - randomValue(1, 5));
        if (tempStatorWinding3 > tempStatorWindingMin) tempStatorWinding3 = Math.max(tempStatorWindingMin, tempStatorWinding3 - randomValue(1, 5));

        // Vibration settling
        if (sensorVibration > sensorVibrationMin) sensorVibration = Math.max(sensorVibrationMin, sensorVibration - randomValue(0.05, 0.1));

        // Reset error conditions
        errorOverload = 0;
        errorPhase = 0;
        errorTempMainBearing = 0;
        errorTempSupportBearing = 0;
        errorVibration = 0;
    }
    if (DEBUG) {
        node.warn("Update flow context" + JSON.stringify({
            SENSOR_VIBRATION: sensorVibration,
            SENSOR_CURRENT: sensorCurrent,
            SENSOR_VOLTAGE: sensorVoltage,
            SENSOR_POWER: sensorPower,
            SENSOR_TEMP_MAIN_BEARING: tempMainBearing,
            SENSOR_TEMP_SUPPORT_BEARING: tempSupportBearing,
            SENSOR_TEMP_STATOR_WINDING_1: tempStatorWinding1,
            SENSOR_TEMP_STATOR_WINDING_2: tempStatorWinding2,
            SENSOR_TEMP_STATOR_WINDING_3: tempStatorWinding3,
            STATUS_PUMP_ON: statusPump,
            SELECTOR: statusSelector,
            MODE: mode,
            FLOW_RATE: flowRate,
            ERROR_LEAKAGE_CONNECTION_HOUSING: errorLeakageConnectionHousing,
            ERROR_LEAKAGE_STATOR_HOUSING: errorLeakageStatorHousing,
            ERROR_LEAKAGE_OIL_HOUSING: errorLeakageOilHousing,
            ERROR_TEMP_MAIN_BEARING: errorTempMainBearing,
            ERROR_TEMP_STATOR_WINDING_1: errorTempStatorWinding1,
            ERROR_TEMP_STATOR_WINDING_2: errorTempStatorWinding2,
            ERROR_TEMP_STATOR_WINDING_3: errorTempStatorWinding3,
            ERROR_LOW_LEVEL_WATER: errorLowLevelWater,
            ERROR_HIGH_LEVEL_WATER: errorHighLevelWater,
            ERROR_PHASE: errorPhase,
            ERROR_OVERLOAD: errorOverload,
            ERROR_EMERGENCY: errorEmergency,
            ERROR_VIBRATION: errorVibration,
            ERROR_EARTH_LEAKAGE: errorEarthLeakage,
            ERROR_BUZZER: errorBuzzer
        }, null, 2));
    }
    // Update flow context
    flow.set(ctxPrefix + "SENSOR_VIBRATION", sensorVibration);
    flow.set(ctxPrefix + "SENSOR_CURRENT", sensorCurrent);
    flow.set(ctxPrefix + "SENSOR_POWER", sensorPower);
    flow.set(ctxPrefix + "SENSOR_VOLTAGE", sensorVoltage);
    flow.set(ctxPrefix + "SENSOR_TEMP_MAIN_BEARING", tempMainBearing);
    flow.set(ctxPrefix + "SENSOR_TEMP_SUPPORT_BEARING", tempSupportBearing);
    flow.set(ctxPrefix + "SENSOR_TEMP_STATOR_WINDING_1", tempStatorWinding1);
    flow.set(ctxPrefix + "SENSOR_TEMP_STATOR_WINDING_2", tempStatorWinding2);
    flow.set(ctxPrefix + "SENSOR_TEMP_STATOR_WINDING_3", tempStatorWinding3);
    flow.set(ctxPrefix + "STATUS_PUMP_ON", statusPump);
    
    flow.set(ctxPrefix + "SELECTOR", statusSelector);
    flow.set(ctxPrefix + "MODE", mode);

    flow.set(ctxPrefix + "FLOW_RATE", flowRate);

    flow.set(ctxPrefix + "ERROR_LEAKAGE_CONNECTION_HOUSING", errorLeakageConnectionHousing);
    flow.set(ctxPrefix + "ERROR_LEAKAGE_STATOR_HOUSING", errorLeakageStatorHousing);
    flow.set(ctxPrefix + "ERROR_LEAKAGE_OIL_HOUSING", errorLeakageOilHousing);
    flow.set(ctxPrefix + "ERROR_TEMP_MAIN_BEARING", errorTempMainBearing);
    flow.set(ctxPrefix + "ERROR_TEMP_SUPPORT_BEARING", errorTempSupportBearing);
    flow.set(ctxPrefix + "ERROR_TEMP_STATOR_WINDING_1", errorTempStatorWinding1);
    flow.set(ctxPrefix + "ERROR_TEMP_STATOR_WINDING_2", errorTempStatorWinding2);
    flow.set(ctxPrefix + "ERROR_TEMP_STATOR_WINDING_3", errorTempStatorWinding3);
    flow.set(ctxPrefix + "ERROR_LOW_LEVEL_WATER", errorLowLevelWater);
    flow.set(ctxPrefix + "ERROR_HIGH_LEVEL_WATER", errorHighLevelWater);
    flow.set(ctxPrefix + "ERROR_PHASE", errorPhase);
    flow.set(ctxPrefix + "ERROR_OVERLOAD", errorOverload);
    flow.set(ctxPrefix + "ERROR_EMERGENCY", errorEmergency);
    flow.set(ctxPrefix + "ERROR_VIBRATION", errorVibration);
    flow.set(ctxPrefix + "ERROR_EARTH_LEAKAGE", errorEarthLeakage);
    flow.set(ctxPrefix + "ERROR_BUZZER", errorBuzzer);

    if (statusPump === 1) {
        flow.set(ctxPrefix + "start_time", flow.get(ctxPrefix + "start_time") || timestamp);
    } else {
        flow.set(ctxPrefix + "start_time", null);
    }

    // Prepare MQTT payload
    let data = {
        station: station_id,
        measurement: "WATER_PUMP",
        type: null,
        timestamp
    };

    // Add all sensor values to payload
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_VIBRATION", parseFloat(sensorVibration.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_CURRENT", parseFloat(sensorCurrent.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_VOLTAGE", parseFloat(sensorVoltage.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_POWER", parseFloat(sensorPower.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_MAIN_BEARING", parseFloat(tempMainBearing.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_SUPPORT_BEARING", parseFloat(tempSupportBearing.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_STATOR_WINDING_1", parseFloat(tempStatorWinding1.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_STATOR_WINDING_2", parseFloat(tempStatorWinding2.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_STATOR_WINDING_3", parseFloat(tempStatorWinding3.toFixed(2)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "STATUS_PUMP_ON", statusPump, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SELECTOR", statusSelector, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "MODE", mode, offlineSensors);

    addSensorValueToPayload(data, stationPrefix, commuId, "FLOW_RATE", parseFloat(flowRate.toFixed(3)), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "EFFICIENCY", parseFloat(efficiency.toFixed(3)), offlineSensors);

    // Add error states
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_LEAKAGE_CONNECTION_HOUSING", errorLeakageConnectionHousing, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_LEAKAGE_STATOR_HOUSING", errorLeakageStatorHousing, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_LEAKAGE_OIL_HOUSING", errorLeakageOilHousing, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TEMP_MAIN_BEARING", errorTempMainBearing, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TEMP_SUPPORT_BEARING", errorTempSupportBearing, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TEMP_STATOR_WINDING_1", errorTempStatorWinding1, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TEMP_STATOR_WINDING_2", errorTempStatorWinding2, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TEMP_STATOR_WINDING_3", errorTempStatorWinding3, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_LOW_LEVEL_WATER", errorLowLevelWater, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_HIGH_LEVEL_WATER", errorHighLevelWater, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_PHASE", errorPhase, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_OVERLOAD", errorOverload, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EMERGENCY", errorEmergency, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_VIBRATION", errorVibration, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EARTH_LEAKAGE", errorEarthLeakage, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_BUZZER", errorBuzzer, offlineSensors);


    // Add messages for each MQTT target
    for (let target of mqtt_targets || []) {
        messages.push({
            topic: `data_stream/${station_id}/water_pump`,
            payload: data,
            mqtt_target: target
        });
    }
}

return [messages];