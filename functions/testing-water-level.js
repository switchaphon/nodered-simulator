/**
 * Function: for "WATER_LEVEL"
 * Node ID: abc11bd9f75d3da4
 * Group: a6d6bcba881f179b
 */

/**
 * Node-RED Function Node: Simulate_WATER_LEVEL
 * ------------------------------------------
 * This node simulates water level sensor data with:
 * - Base water level simulation
 * - Position-based behavior (inside/outside)
 * - Natural water movement patterns
 * - Station-specific parameters
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("=== Testing_WATER_LEVEL Start ===");
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}

const clamp = global.get("sim_clamp");
const randomValue = global.get("sim_randomValue");
const getSensorValue = global.get("sim_getSensorValue");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");
const calculateWaterLevelChange = global.get("sim_calculateWaterLevelChange");

// Utility functions
function getHourStr() {
    return new Date().getHours().toString().padStart(2, "0") + ":00";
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
    return { case: "stable" };
}

// Main simulation
const devices_templates = flow.get("_device_templates");
const timestamp = Date.now();
const TIME_STEP = 15; // seconds

// อ่านข้อมูลเดิมจาก flow context (ถ้ามี)
let existingWaterLevelData = flow.get("_water_level_data") || {};

// node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));

// รับข้อมูลจาก payload โดยตรง
const { station_id, devices: stationDevices, area, runoff, rain_to_rise_delay, passive_drainage_rate, mqtt_targets } = msg.payload;
const stationPrefix = station_id.toUpperCase();

// node.warn("Payload info:" + JSON.stringify({
//     station_id: station_id,
//     stationDevices: stationDevices
// }, null, 2));


// Array สำหรับเก็บข้อมูลของ station นี้
let waterLevelData = [];

// Process each device
for (let commuId in stationDevices) {
    const device = stationDevices[commuId];
    if (device.offline) continue;

    // ดึง template จาก _device_templates สำหรับค่า default
    const template = devices_templates[device.template];

    // Process each sensor (merge overrides with template defaults)
    for (let sensorKey in { ...device.override_sensors, ...template?.sensors }) {
        if (device.offline_sensors?.includes(sensorKey)) continue;

        const tmplSensor = template.sensors?.[sensorKey] || {};
        const overrideSensor = device.override_sensors?.[sensorKey] || {};

        // Get sensor configuration
        const min = overrideSensor.min ?? tmplSensor.min ?? 0;
        const max = overrideSensor.max ?? tmplSensor.max ?? 10;
        const position = overrideSensor.position ?? tmplSensor.position ?? "inside";
        const situation = overrideSensor.situation ?? tmplSensor.situation ?? [];
        const hourStr = getHourStr();

        // Get flow context key
        const flowKey = `prev_${stationPrefix}-${commuId}_${sensorKey}`;
        const upstreamKey = `prev_${stationPrefix}-WATERLEVEL_UPSTREAM`;
        const downstreamKey = `prev_${stationPrefix}-WATERLEVEL_DOWNSTREAM`;

        // ส่วนที่เหลือคงเดิมทั้งหมด...
        let currentLevel = flow.get(flowKey);
        if (currentLevel === undefined) {
            const initialValue = overrideSensor.initial_value ?? tmplSensor.initial_value;
            currentLevel = initialValue !== undefined ? initialValue : randomValue(min, max);
        }

        // Get behavior based on time and situation
        const behavior = getSituation({ situation }, hourStr);

        // Calculate water level changes
        const stationArea = area || 10000; // m² (default 1 hectare)
        const { newLevel, details } = calculateWaterLevelChange({
            currentLevel,
            incomingVolume: 0, // Will be calculated in Calculate_WATER_LEVEL.js
            outgoingVolume: 0, // Will be calculated in Calculate_WATER_LEVEL.js
            position,
            passiveDrainageRate: passive_drainage_rate || 0.05,
            timeStep: TIME_STEP,
            area: stationArea
        });

        // Add natural variation
        const noise = (Math.random() - 0.5) * 0.005;
        let finalLevel = newLevel + noise;

        // Apply station bias
        const stationBias = device.bias_factor ?? 0.1;
        const stationInitial = overrideSensor.initial_value ?? tmplSensor.initial_value ?? currentLevel;
        const bias = (stationInitial - currentLevel) * stationBias;
        finalLevel += bias;

        // Ensure levels stay within bounds
        finalLevel = clamp(finalLevel, min, max);

        // Store upstream/downstream levels for gate flow calculations
        if (position === "inside") {
            flow.set(upstreamKey, finalLevel);
        } else {
            flow.set(downstreamKey, finalLevel);
        }

        // Update flow context
        flow.set(flowKey, finalLevel);

        // Add to water level data array
        waterLevelData.push({
            station_id,
            measurement: msg.payload.measurement,
            type: msg.payload.type,
            device_id: device.id,
            commu_id: commuId,
            sensor_key: sensorKey,
            water_level: parseFloat(finalLevel.toFixed(4)),
            position,
            behavior: behavior.case,
            timestamp,
            station_params: {
                area: stationArea,
                bias_factor: stationBias,
                runoff: runoff || 0.3,
                rain_delay: rain_to_rise_delay || 0,
                passive_drainage_rate: passive_drainage_rate || 0.05
            },
            level_changes: {
                natural_variation: noise,
                bias_effect: bias,
                ...details
            }
        });
    }
}

// Update flow context โดยเก็บแยกตาม station_id
existingWaterLevelData[station_id] = waterLevelData;
flow.set("_water_level_data", existingWaterLevelData);

// Prepare MQTT messages - ONE payload with ALL sensors
let messages = [];

// Create single MQTT payload with all water level sensors
let mqttPayload = {
    station: station_id,
    measurement: "MEASUREMENT_DEVICE",
    type: "WATER_LEVEL",
    timestamp
};

// Add ALL sensor values to the SAME payload
for (const levelData of waterLevelData) {
    const { commu_id, sensor_key, water_level } = levelData;
    addSensorValueToPayload(mqttPayload, stationPrefix, commu_id, sensor_key, water_level, []);
}

// Create messages for each MQTT target (one message per target with all sensors)
for (let target of mqtt_targets || []) {
    messages.push({
        topic: `data_stream/${station_id}/measurement_device/water_level`,
        payload: mqttPayload,
        mqtt_target: target
    });
}

if (DEBUG) {
    node.warn("=== Testing_WATER_LEVEL Output ===");
    node.warn("Messages count: " + messages.length);
    node.warn("Messages: " + JSON.stringify(messages, null, 2));
}

return [messages];