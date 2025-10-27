/**
 * Function: for "WATER_QUALITY"
 * Node ID: b48329541887ca47
 * Group: 0d9b6b916e3f127c
 */

/**
 * Node-RED Function Node: Simulate_WATER_QUALITY
 * ---------------------------------------------
 * This node simulates realistic water quality sensor data with:
 * - pH levels (affected by temperature and time)
 * - Dissolved oxygen (O2) - affected by temperature and time of day
 * - Salinity - relatively stable with small variations
 * - Conductivity - correlated with salinity
 * - Temperature - time-based variations
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("=== Simulate_WATER_QUALITY Start ===");
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");

// Utility functions
function getHourStr() {
    return new Date().getHours().toString().padStart(2, "0") + ":00";
}

function getCurrentHour() {
    return new Date().getHours();
}

function isBetween(time, from, to) {
    const t = parseInt(time.split(":")[0], 10);
    const f = parseInt(from.split(":")[0], 10);
    const u = parseInt(to.split(":")[0], 10);
    return (f <= u) ? (t >= f && t < u) : (t >= f || t < u);
}

function getSituation(sensorCfg, hourStr) {
    const situations = sensorCfg.situation || [];
    for (let s of situations) {
        if (isBetween(hourStr, s.from, s.to)) return s;
    }
    return { case: "stable", rate_per_hour: 0 };
}

// Main simulation
const devices_templates = flow.get("_device_templates");
const { station_id, devices: stationDevices, mqtt_targets } = msg.payload;
const timestamp = Date.now();
const stationPrefix = station_id.toUpperCase();
const TIME_STEP = 15; // seconds
const currentHour = getCurrentHour();
const hourStr = getHourStr();

let messages = [];

// Process each device
for (let commuId in stationDevices) {
    const device = stationDevices[commuId];
    if (device.offline) continue;

    const template = devices_templates[device.template];
    const ctxPrefix = `prev_${stationPrefix}-${commuId}_`;
    const offlineSensors = device.offline_sensors || [];

    // === WATER TEMPERATURE SIMULATION ===
    // Temperature varies by time of day (cooler at night, warmer during day)
    let tempConfig = device.override_sensors?.SENSOR_WATER_TEMPERATURE || template.sensors?.SENSOR_WATER_TEMPERATURE || {};
    let prevTemp = flow.get(ctxPrefix + "SENSOR_WATER_TEMPERATURE");

    if (prevTemp === undefined) {
        prevTemp = tempConfig.initial_value ?? 25;
    }

    // Temperature pattern: cooler at night (3am-7am), warmer afternoon (12pm-4pm)
    let targetTemp = tempConfig.initial_value ?? 25;
    if (currentHour >= 3 && currentHour < 7) {
        targetTemp -= 3; // Cooler at dawn
    } else if (currentHour >= 12 && currentHour < 16) {
        targetTemp += 4; // Warmer in afternoon
    } else if (currentHour >= 18 && currentHour < 22) {
        targetTemp += 2; // Still warm early evening
    }

    // Gradual change towards target with noise
    const tempChange = (targetTemp - prevTemp) * 0.1 + (Math.random() - 0.5) * 0.3;
    let newTemp = clamp(
        prevTemp + tempChange,
        tempConfig.min ?? 15,
        tempConfig.max ?? 35
    );
    flow.set(ctxPrefix + "SENSOR_WATER_TEMPERATURE", newTemp);

    // === pH SIMULATION ===
    // pH affected by temperature and time (biological activity)
    let phConfig = device.override_sensors?.SENSOR_WATER_PH || template.sensors?.SENSOR_WATER_PH || {};
    let prevPH = flow.get(ctxPrefix + "SENSOR_WATER_PH");

    if (prevPH === undefined) {
        prevPH = phConfig.initial_value ?? 7.5;
    }

    // pH tends to drop slightly with higher temperatures (more CO2 solubility)
    // pH increases during day (photosynthesis), decreases at night (respiration)
    let phDrift = 0;
    if (currentHour >= 10 && currentHour < 16) {
        phDrift = 0.02; // Photosynthesis increases pH
    } else if (currentHour >= 22 || currentHour < 6) {
        phDrift = -0.015; // Respiration decreases pH
    }

    const situation_ph = getSituation(phConfig, hourStr);
    const situationEffect_ph = situation_ph.rate_per_hour ? (situation_ph.rate_per_hour * TIME_STEP / 3600) : 0;

    let newPH = prevPH + phDrift + situationEffect_ph + (Math.random() - 0.5) * 0.05;

    // Bias factor - tendency to return to initial value
    const bias_ph = ((phConfig.initial_value ?? 7.5) - newPH) * (device.bias_factor ?? 0.1);
    newPH = clamp(newPH + bias_ph, phConfig.min ?? 6.0, phConfig.max ?? 9.0);
    flow.set(ctxPrefix + "SENSOR_WATER_PH", newPH);

    // === DISSOLVED OXYGEN (O2) SIMULATION ===
    // O2 inversely related to temperature, increases during day (photosynthesis)
    let o2Config = device.override_sensors?.SENSOR_WATER_O2 || template.sensors?.SENSOR_WATER_O2 || {};
    let prevO2 = flow.get(ctxPrefix + "SENSOR_WATER_O2");

    if (prevO2 === undefined) {
        prevO2 = o2Config.initial_value ?? 7;
    }

    // Oxygen solubility decreases with temperature
    const tempEffect_o2 = (25 - newTemp) * 0.15; // More O2 at cooler temps

    // Photosynthesis during day increases O2
    let dayEffect_o2 = 0;
    if (currentHour >= 8 && currentHour < 18) {
        dayEffect_o2 = 0.5; // Daytime photosynthesis
    } else if (currentHour >= 22 || currentHour < 6) {
        dayEffect_o2 = -0.3; // Nighttime respiration
    }

    const situation_o2 = getSituation(o2Config, hourStr);
    const situationEffect_o2 = situation_o2.rate_per_hour ? (situation_o2.rate_per_hour * TIME_STEP / 3600) : 0;

    let newO2 = prevO2 + (tempEffect_o2 * 0.01) + (dayEffect_o2 * 0.05) + situationEffect_o2 + (Math.random() - 0.5) * 0.2;

    const bias_o2 = ((o2Config.initial_value ?? 7) - newO2) * (device.bias_factor ?? 0.1);
    newO2 = clamp(newO2 + bias_o2, o2Config.min ?? 3, o2Config.max ?? 12);
    flow.set(ctxPrefix + "SENSOR_WATER_O2", newO2);

    // === SALINITY SIMULATION ===
    // Relatively stable, small random variations
    let salinityConfig = device.override_sensors?.SENSOR_WATER_SALINITY || template.sensors?.SENSOR_WATER_SALINITY || {};
    let prevSalinity = flow.get(ctxPrefix + "SENSOR_WATER_SALINITY");

    if (prevSalinity === undefined) {
        prevSalinity = salinityConfig.initial_value ?? 10;
    }

    const situation_salinity = getSituation(salinityConfig, hourStr);
    const situationEffect_salinity = situation_salinity.rate_per_hour ? (situation_salinity.rate_per_hour * TIME_STEP / 3600) : 0;

    let newSalinity = prevSalinity + situationEffect_salinity + (Math.random() - 0.5) * 0.3;

    const bias_salinity = ((salinityConfig.initial_value ?? 10) - newSalinity) * (device.bias_factor ?? 0.15);
    newSalinity = clamp(newSalinity + bias_salinity, salinityConfig.min ?? 0, salinityConfig.max ?? 40);
    flow.set(ctxPrefix + "SENSOR_WATER_SALINITY", newSalinity);

    // === CONDUCTIVITY SIMULATION ===
    // Strongly correlated with salinity and temperature
    let conductivityConfig = device.override_sensors?.SENSOR_WATER_CONDUCTIVITY || template.sensors?.SENSOR_WATER_CONDUCTIVITY || {};
    let prevConductivity = flow.get(ctxPrefix + "SENSOR_WATER_CONDUCTIVITY");

    if (prevConductivity === undefined) {
        prevConductivity = conductivityConfig.initial_value ?? 20;
    }

    // Conductivity increases with salinity (approx 2:1 ratio) and temperature (2% per °C)
    const salinityEffect = (newSalinity - prevSalinity) * 1.8;
    const tempEffect_cond = (newTemp - prevTemp) * 0.4;

    const situation_cond = getSituation(conductivityConfig, hourStr);
    const situationEffect_cond = situation_cond.rate_per_hour ? (situation_cond.rate_per_hour * TIME_STEP / 3600) : 0;

    let newConductivity = prevConductivity + salinityEffect + tempEffect_cond + situationEffect_cond + (Math.random() - 0.5) * 0.5;

    const bias_cond = ((conductivityConfig.initial_value ?? 20) - newConductivity) * (device.bias_factor ?? 0.1);
    newConductivity = clamp(newConductivity + bias_cond, conductivityConfig.min ?? 5, conductivityConfig.max ?? 100);
    flow.set(ctxPrefix + "SENSOR_WATER_CONDUCTIVITY", newConductivity);

    // Prepare MQTT payload
    let mqttPayload = {
        station: station_id,
        measurement: "MEASUREMENT_DEVICE",
        type: "WATER_QUALITY",
        timestamp
    };

    // Add all sensor values to payload
    addSensorValueToPayload(mqttPayload, stationPrefix, commuId, "SENSOR_WATER_PH", parseFloat(newPH.toFixed(2)), offlineSensors);
    addSensorValueToPayload(mqttPayload, stationPrefix, commuId, "SENSOR_WATER_O2", parseFloat(newO2.toFixed(2)), offlineSensors);
    addSensorValueToPayload(mqttPayload, stationPrefix, commuId, "SENSOR_WATER_SALINITY", parseFloat(newSalinity.toFixed(2)), offlineSensors);
    addSensorValueToPayload(mqttPayload, stationPrefix, commuId, "SENSOR_WATER_CONDUCTIVITY", parseFloat(newConductivity.toFixed(2)), offlineSensors);
    addSensorValueToPayload(mqttPayload, stationPrefix, commuId, "SENSOR_WATER_TEMPERATURE", parseFloat(newTemp.toFixed(2)), offlineSensors);

    // Add messages for each MQTT target
    for (let target of mqtt_targets || []) {
        messages.push({
            topic: `data_stream/${station_id}/measurement_device/water_quality`,
            payload: mqttPayload,
            mqtt_target: target
        });
    }
}

if (DEBUG) {
    node.warn("=== Simulate_WATER_QUALITY Output ===");
    node.warn("Messages count: " + messages.length);
    node.warn("Messages: " + JSON.stringify(messages, null, 2));
}

return [messages];