/**
 * Function: for "WATER_PROPULSION"
 * Node ID: f6daae75b5585d54
 * Group: a6d6bcba881f179b
 */

/**
 * Node-RED Function Node: Simulate_WATER_PROPULSION
 * -----------------------------------------
 * Simulates water propulsion behavior with:
 * - Portable pump characteristics
 * - Location-based operation
 * - Dynamic flow rate calculations
 * - Battery and fuel monitoring
 */

// node.warn("Incoming msg.paylaod: " + JSON.stringify(msg.payload, null, 2));

// Enable/disable debug messages
const DEBUG = false;

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");
const calculatePumpFlow = global.get("sim_calculatePumpFlow");

const { station_id, devices, mqtt_targets } = msg.payload;
const timestamp = Date.now();
const stationPrefix = station_id.toUpperCase();

if (DEBUG) {
    node.warn("Processing water propulsion for station: " + station_id);
    node.warn("Devices to process: " + JSON.stringify(Object.keys(devices)));
}

let messages = [];

for (const commuId in devices) {
    const device = devices[commuId];
    const template = flow.get("_device_templates")[device.template];
    const ctxPrefix = `prev_${stationPrefix}-${commuId}_`;
    const offlineSensors = device.offline_sensors;

    if (DEBUG) {
        node.warn(`Processing device ${commuId}:`);
        node.warn(`- Template: ${device.template}`);
        node.warn(`- Context prefix: ${ctxPrefix}`);
    }

    // Fetch basic sensor values
    let statusPump = getSensorValue(ctxPrefix, flow, device, template, "STATUS_PUMP_ON");
    let statusSelector = getSensorValue(ctxPrefix, flow, device, template, "SELECTOR");
    let statusTurnoff = getSensorValue(ctxPrefix, flow, device, template, "TURN_OFF");

    // Fetch engine-related sensors (from original file)
    let tempEngine = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_ENGINE");
    let tempCoolant = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_TEMP_WATER_COOLANT");
    let engineSpeed = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_ENGINE_SPEED");
    let oilPressure = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_OIL_PRESSURE");

    // Fetch battery and fuel sensors
    let batteryVoltage = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_BATTERY_VOLTAGE");
    let batteryLevel = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_BATTERY_LEVEL");
    let fuelLevel = getSensorValue(ctxPrefix, flow, device, template, "SENSOR_FUEL_LEVEL");

    // Get location data (using original GPS naming)
    let gpsLatitude = getSensorValue(ctxPrefix, flow, device, template, "GPS_LATITUDE");
    let gpsLongitude = getSensorValue(ctxPrefix, flow, device, template, "GPS_LONGITUDE");

    // Get error states
    let errorFuel = getSensorValue(ctxPrefix, flow, device, template, "ERROR_FUEL");
    let errorBattery = getSensorValue(ctxPrefix, flow, device, template, "ERROR_BATTERY");
    let errorTemperature = getSensorValue(ctxPrefix, flow, device, template, "ERROR_TEMPERATURE");
    let errorEngine = getSensorValue(ctxPrefix, flow, device, template, "ERROR_ENGINE");
    let errorEmergency = getSensorValue(ctxPrefix, flow, device, template, "ERROR_EMERGENCY");

    // Get min/max values with overrides
    const tempEngineMin = device.override_sensors?.SENSOR_TEMP_ENGINE?.min ?? template?.sensors?.SENSOR_TEMP_ENGINE?.min ?? 0;
    const tempEngineMax = device.override_sensors?.SENSOR_TEMP_ENGINE?.max ?? template?.sensors?.SENSOR_TEMP_ENGINE?.max ?? 90;

    const tempCoolantMin = device.override_sensors?.SENSOR_TEMP_WATER_COOLANT?.min ?? template?.sensors?.SENSOR_TEMP_WATER_COOLANT?.min ?? 0;
    const tempCoolantMax = device.override_sensors?.SENSOR_TEMP_WATER_COOLANT?.max ?? template?.sensors?.SENSOR_TEMP_WATER_COOLANT?.max ?? 85;

    const engineSpeedMin = device.override_sensors?.SENSOR_ENGINE_SPEED?.min ?? template?.sensors?.SENSOR_ENGINE_SPEED?.min ?? 0;
    const engineSpeedMax = device.override_sensors?.SENSOR_ENGINE_SPEED?.max ?? template?.sensors?.SENSOR_ENGINE_SPEED?.max ?? 1800;

    const oilPressureMin = device.override_sensors?.SENSOR_OIL_PRESSURE?.min ?? template?.sensors?.SENSOR_OIL_PRESSURE?.min ?? 100;
    const oilPressureMax = device.override_sensors?.SENSOR_OIL_PRESSURE?.max ?? template?.sensors?.SENSOR_OIL_PRESSURE?.max ?? 110;

    const batteryVoltageMin = device.override_sensors?.SENSOR_BATTERY_VOLTAGE?.min ?? template?.sensors?.SENSOR_BATTERY_VOLTAGE?.min ?? 24;
    const batteryVoltageMax = device.override_sensors?.SENSOR_BATTERY_VOLTAGE?.max ?? template?.sensors?.SENSOR_BATTERY_VOLTAGE?.max ?? 25.5;

    const batteryLevelMin = device.override_sensors?.SENSOR_BATTERY_LEVEL?.min ?? template?.sensors?.SENSOR_BATTERY_LEVEL?.min ?? 0;
    const batteryLevelMax = device.override_sensors?.SENSOR_BATTERY_LEVEL?.max ?? template?.sensors?.SENSOR_BATTERY_LEVEL?.max ?? 100;

    const fuelLevelMin = device.override_sensors?.SENSOR_FUEL_LEVEL?.min ?? template?.sensors?.SENSOR_FUEL_LEVEL?.min ?? 0;
    const fuelLevelMax = device.override_sensors?.SENSOR_FUEL_LEVEL?.max ?? template?.sensors?.SENSOR_FUEL_LEVEL?.max ?? 100;

    // // Check for any errors
    // let hasError = false;
    // for (const sensorKey in { ...device.override_sensors, ...template?.sensors }) {
    //     if (sensorKey.startsWith('ERROR_')) {
    //         const currentValue = getSensorValue(ctxPrefix, flow, device, template, sensorKey);
    //         if (currentValue == 1) {
    //             hasError = true;
    //             flow.set(ctxPrefix + "ERROR", 1);
    //             break;
    //         }
    //     }
    // }

    // // Get water levels for efficiency calculation
    // const upstreamLevel = flow.get(`prev_${stationPrefix}-WATERLEVEL_UPSTREAM`);
    // const downstreamLevel = flow.get(`prev_${stationPrefix}-WATERLEVEL_DOWNSTREAM`);
    // const headDiff = Math.max(0, upstreamLevel - downstreamLevel);

    // if (DEBUG) {
    //     node.warn(`Water level calculations:`);
    //     node.warn(`- Upstream level: ${upstreamLevel}`);
    //     node.warn(`- Downstream level: ${downstreamLevel}`);
    //     node.warn(`- Head difference: ${headDiff}`);
    // }

    // // Calculate pump efficiency based on operating conditions
    // const nominalFlow = device.nominal_flow_rate || 0.3; // m³/s (typically smaller than fixed pumps)
    // const nominalHead = device.nominal_head || 3; // meters
    // const efficiency = Math.min(1, (headDiff / nominalHead) * 0.85); // Mobile pumps slightly less efficient

    // if (DEBUG) {
    //     node.warn(`Pump efficiency calculations:`);
    //     node.warn(`- Nominal flow: ${nominalFlow} m³/s`);
    //     node.warn(`- Nominal head: ${nominalHead} m`);
    //     node.warn(`- Calculated efficiency: ${efficiency}`);
    // }

    // // Calculate actual flow rate
    // const flowRate = calculatePumpFlow({
    //     nominalFlow,
    //     pumpStatus: statusPump,
    //     efficiency
    // });

    // if (DEBUG) {
    //     node.warn(`Flow rate calculation:`);
    //     node.warn(`- Status pump: ${statusPump}`);
    //     node.warn(`- Calculated flow rate: ${flowRate} m³/s`);
    // }

    // // Get previous TURN_OFF state
    // const prevTurnoff = flow.get(ctxPrefix + "TURN_OFF") ?? 0;

    // // Handle TURN_OFF state change
    // if (statusTurnoff === 1 && prevTurnoff === 0) {
    //     if (DEBUG) {
    //         node.warn(`TURN_OFF state change detected:`);
    //         node.warn(`- Previous state: ${prevTurnoff}`);
    //         node.warn(`- Current state: ${statusTurnoff}`);
    //         node.warn(`- Resetting all operational values to zero`);
    //     }
    //     // TURN_OFF just changed to 1, set all values to required states
    //     tempCoolant = 0;
    //     tempEngine = 0;
    //     engineSpeed = 0;
    //     oilPressure = 0;
    //     statusPump = 0;
    //     batteryVoltage = 0;
    //     batteryLevel = 0;
    //     statusSelector = 'STOP';
    //     // fuel, gpsLatitude, and gpsLongitude keep their last values
    // }

    // // Store current TURN_OFF state
    // flow.set(ctxPrefix + "TURN_OFF", statusTurnoff);

    // // Skip MQTT publishing if TURN_OFF is 1 persist
    // if (statusTurnoff === 0 && prevTurnoff === 1) {
    //     if (DEBUG) {
    //         node.warn(`Pump just turned ON`);
    //         statusPump = 0;
    //         statusSelector = 'MANUAL';
    //         flow.set(ctxPrefix + `STATUS_PUMP_ON_lastInitialValue`, statusPump);
    //         flow.set(ctxPrefix + `SELECTOR_lastInitialValue`, statusSelector);
    //     }
    // }

    // // Skip MQTT publishing if TURN_OFF is 1 persist
    // if (statusTurnoff === 1 && prevTurnoff === 1) {
    //     if (DEBUG) {
    //         node.warn(`Skipping MQTT publishing - TURN_OFF state persists`);
    //         statusPump = 0;
    //         statusSelector = 'STOP';
    //         flow.set(ctxPrefix + `STATUS_PUMP_ON_lastInitialValue`, statusPump);
    //         flow.set(ctxPrefix + `SELECTOR_lastInitialValue`, statusSelector);
    //     }
    //     continue;
    // }

    // // Simulate pump operation
    // // if (hasError || statusSelector === 'STOP' || fuelLevel < 5 || batteryLevel < 10) {
    // if (hasError || statusSelector === 'STOP' || fuelLevel < 5) {

    //     if (DEBUG) {
    //         node.warn(`Pump forced to stop due to:`);
    //         if (hasError) node.warn(`- System error detected`);
    //         if (statusSelector === 'STOP') node.warn(`- Selector in STOP position`);
    //         if (fuelLevel < 5) node.warn(`- Low fuel level: ${fuelLevel}%`);
    //         if (batteryLevel < 10) node.warn(`- Low battery level: ${batteryLevel}%`);
    //     }
    //     statusPump = 0;
    // }

    // if (statusPump === 1) {
    //     if (DEBUG) {
    //         node.warn(`Simulating active pump operation:`);
    //         node.warn(`- Initial fuel level: ${fuelLevel}%`);
    //         node.warn(`- Initial battery level: ${batteryLevel}%`);
    //         node.warn(`- Initial engine temp: ${tempEngine}°C`);
    //     }

    //     // PUMP ON - Simulate resource consumption and sensor changes
    //     fuelLevel = Math.max(0, fuelLevel - randomValue(0.05, 0.1));
    //     batteryLevel = Math.max(0, batteryLevel - randomValue(0.02, 0.05));

    //     // Engine simulation
    //     tempEngine = clamp(tempEngine + randomValue(-2, 20), tempEngineMin, tempEngineMax);
    //     tempCoolant = clamp(tempCoolant + randomValue(-2, 20), tempCoolantMin, tempCoolantMax);
    //     engineSpeed = clamp(engineSpeed + randomValue(-10, 300), engineSpeedMin, engineSpeedMax);
    //     oilPressure = clamp(oilPressure + randomValue(-5, 30), oilPressureMin, oilPressureMax);
    //     batteryVoltage = clamp(batteryVoltage + randomValue(-2, 30), batteryVoltageMin, batteryVoltageMax);

    //     // Check for error conditions
    //     if (fuelLevel < 5) errorFuel = 1;
    //     if (batteryLevel < 10) errorBattery = 1;
    //     if (tempEngine > tempEngineMax * 0.9) errorTemperature = 1;
    //     if (engineSpeed > engineSpeedMax * 0.9) errorEngine = 1;

    //     if (DEBUG) {
    //         node.warn(`Updated operational values:`);
    //         node.warn(`- Final fuel level: ${fuelLevel}%`);
    //         node.warn(`- Final battery level: ${batteryLevel}%`);
    //         node.warn(`- Final engine temp: ${tempEngine}°C`);
    //         node.warn(`- Final coolant temp: ${tempCoolant}°C`);
    //         node.warn(`- Final engine speed: ${engineSpeed} RPM`);
    //     }

    // } else {
    //     if (DEBUG) {
    //         node.warn(`Simulating pump cooldown:`);
    //         node.warn(`- Initial engine temp: ${tempEngine}°C`);
    //         node.warn(`- Initial coolant temp: ${tempCoolant}°C`);
    //     }

    //     // PUMP OFF - Cool down and settle
    //     if (tempEngine > 0) tempEngine = Math.max(0, tempEngine - randomValue(3, 5));
    //     if (tempCoolant > 0) tempCoolant = Math.max(0, tempCoolant - randomValue(3, 5));
    //     if (engineSpeed > 0) engineSpeed = Math.max(0, engineSpeed - randomValue(200, 500));
    //     if (oilPressure > 0) oilPressure = Math.max(0, oilPressure - randomValue(10, 20));

    //     // Small battery drain when off
    //     batteryLevel = Math.max(0, batteryLevel - randomValue(0.001, 0.002));
    //     batteryVoltage = Math.max(0, batteryVoltage - randomValue(0.1, 0.2));

    //     // Reset error conditions
    //     errorTemperature = 0;
    //     errorEngine = 0;

    //     if (DEBUG) {
    //         node.warn(`Updated cooldown values:`);
    //         node.warn(`- Final engine temp: ${tempEngine}°C`);
    //         node.warn(`- Final coolant temp: ${tempCoolant}°C`);
    //         node.warn(`- Final engine speed: ${engineSpeed} RPM`);
    //     }
    // }

    // Update flow context
    flow.set(ctxPrefix + "STATUS_PUMP_ON", statusPump);
    flow.set(ctxPrefix + "SENSOR_TEMP_ENGINE", tempEngine);
    flow.set(ctxPrefix + "SENSOR_TEMP_WATER_COOLANT", tempCoolant);
    flow.set(ctxPrefix + "SENSOR_ENGINE_SPEED", engineSpeed);
    flow.set(ctxPrefix + "SENSOR_OIL_PRESSURE", oilPressure);
    flow.set(ctxPrefix + "SENSOR_BATTERY_VOLTAGE", batteryVoltage);
    flow.set(ctxPrefix + "SENSOR_BATTERY_LEVEL", batteryLevel);
    flow.set(ctxPrefix + "SENSOR_FUEL_LEVEL", fuelLevel);
    flow.set(ctxPrefix + "GPS_LATITUDE", gpsLatitude);
    flow.set(ctxPrefix + "GPS_LONGITUDE", gpsLongitude);
    flow.set(ctxPrefix + "SELECTOR", statusSelector);

    // flow.set(ctxPrefix + "FLOW_RATE", flowRate);

    // Prepare MQTT payload
    let data = {
        station: station_id,
        measurement: "PROPULSION",
        type: null,
        timestamp
    };

    // Add all sensor values to payload
    addSensorValueToPayload(data, stationPrefix, commuId, "STATUS_PUMP_ON", statusPump, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SELECTOR", statusSelector, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "TURN_OFF", statusTurnoff, offlineSensors);

    // Engine-related sensors
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_ENGINE", Math.round(tempEngine), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_TEMP_WATER_COOLANT", Math.round(tempCoolant), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_ENGINE_SPEED", Math.round(engineSpeed), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_OIL_PRESSURE", Math.round(oilPressure), offlineSensors);

    // Battery and fuel sensors
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_BATTERY_VOLTAGE", parseFloat(batteryVoltage.toFixed(2)), offlineSensors);
    // addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_BATTERY_LEVEL", Math.round(batteryLevel), offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "SENSOR_FUEL_LEVEL", parseFloat(fuelLevel.toFixed(1)), offlineSensors);

    // Flow rate and efficiency
    // addSensorValueToPayload(data, stationPrefix, commuId, "FLOW_RATE", parseFloat(flowRate.toFixed(3)), offlineSensors);
    // addSensorValueToPayload(data, stationPrefix, commuId, "EFFICIENCY", parseFloat(efficiency.toFixed(3)), offlineSensors);

    // Location data (using original GPS naming)
    addSensorValueToPayload(data, stationPrefix, commuId, "GPS_LATITUDE", gpsLatitude, offlineSensors);
    addSensorValueToPayload(data, stationPrefix, commuId, "GPS_LONGITUDE", gpsLongitude, offlineSensors);

    // Error states
    // addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_FUEL", errorFuel, offlineSensors);
    // addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_BATTERY", errorBattery, offlineSensors);
    // addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_TEMPERATURE", errorTemperature, offlineSensors);
    // addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_ENGINE", errorEngine, offlineSensors);
    // addSensorValueToPayload(data, stationPrefix, commuId, "ERROR_EMERGENCY", errorEmergency, offlineSensors);

    // Add messages for each MQTT target
    for (let target of mqtt_targets || []) {
        messages.push({
            topic: `data_stream/${station_id}/propulsion`,
            payload: data,
            mqtt_target: target
        });
    }
}

if (DEBUG) {
    node.warn(`Generated ${messages.length} MQTT messages for publishing`);
}

return [messages];
