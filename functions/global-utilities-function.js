/**
 * Function: Global utilities function
 * Node ID: b831f5905291766d
 * Group: 286ccbc7b3e57d5b
 */

// Function: Clamp value between min and max
global.set("sim_clamp", (v, min, max) => Math.min(Math.max(v, min), max));

// Function: Generate a random value in range
global.set("sim_randomValue", (min, max) => Math.random() * (max - min) + min);

// Function: Add sensor to payload if not in offline_sensors
global.set("sim_addSensorValueToPayload", function (data, stationPrefix, commuId, sensorKey, value, offlineSensors = []) {
    if (!Array.isArray(offlineSensors) || !offlineSensors.includes(sensorKey)) {
        data[`${stationPrefix}-${commuId}_${sensorKey}`] = value;
    }
});

// Function: Get sensor value with override and flow context fallback
global.set("sim_getSensorValue", function (ctxPrefix, flow, device, template, sensorKey) {

    // Enable/disable debug messages
    const DEBUG = false;

    const override = device.override_sensors?.[sensorKey];
    const tmplSensor = template.sensors?.[sensorKey];

    const currentInitialValue = override?.initial_value ?? tmplSensor?.initial_value;
    const lastInitialValue = flow.get(ctxPrefix + `${sensorKey}_lastInitialValue`);
    const previousValue = flow.get(ctxPrefix + sensorKey);

    if(DEBUG){
        if (sensorKey === "MODE"){
            node.warn("getSensorValue - "+ sensorKey + ":" + JSON.stringify({
                currentInitialValue: currentInitialValue,
                lastInitialValue: lastInitialValue,
                previousValue: previousValue
            }, null, 2));
        }
    }

    if (currentInitialValue !== lastInitialValue) {
        flow.set(ctxPrefix + `${sensorKey}_lastInitialValue`, currentInitialValue);
        return currentInitialValue;
    }

    return previousValue ?? currentInitialValue;

});

// เพิ่มฟังก์ชันใหม่สำหรับการคำนวณน้ำ
global.set("sim_calculateRainfallEffect", ({
    rainfallRate,    // mm/hr
    runoff,          // coefficient (0-1)
    timeStep,        // seconds
    area             // square meters
}) => {
    // แปลง mm/hr เป็น m³/s
    const volumePerHour = (rainfallRate * runoff * area) / 1000; // m³/hr
    const volumePerTimeStep = (volumePerHour / 3600) * timeStep; // m³
    return volumePerTimeStep;
});

global.set("sim_calculateGateFlow", ({
    width,          // meters
    height,         // meters
    doorLevel,      // percentage (0-100)
    upstreamLevel,  // meters
    downstreamLevel // meters
}) => {
    const DISCHARGE_COEFFICIENT = 0.6;
    const GRAVITY = 9.81;

    // คำนวณความต่างของระดับน้ำ
    const headDiff = Math.max(0, upstreamLevel - downstreamLevel);

    // คำนวณพื้นที่เปิดของประตู
    const openArea = width * height * (doorLevel / 100);

    // คำนวณอัตราการไหล (m³/s)
    const flowRate = DISCHARGE_COEFFICIENT * openArea * Math.sqrt(2 * GRAVITY * headDiff);

    return Math.max(0, flowRate);
});

global.set("sim_calculatePumpFlow", ({
    nominalFlow,    // m³/s
    pumpStatus,     // 0 or 1
    efficiency = 1  // 0-1
}) => {
    if (pumpStatus !== 1) return 0;
    return nominalFlow * efficiency;
});

global.set("sim_calculateWaterLevelChange", ({
    currentLevel,         // meters
    incomingVolume,      // m³
    outgoingVolume,      // m³
    position,            // "inside" or "outside"
    passiveDrainageRate, // m³/s
    timeStep,            // seconds
    area                 // m²
}) => {
    const NATURAL_DRAINAGE_FACTOR = 0.0001; // 0.01% loss per time step
    let newLevel = currentLevel;
    let details = {
        incomingChange: 0,
        outgoingChange: 0,
        naturalDrainage: 0
    };

    if (position === "inside") {
        // คำนวณการเปลี่ยนแปลงระดับน้ำจากปริมาตรที่เข้า-ออก
        const volumeChange = incomingVolume - outgoingVolume;
        const levelChange = volumeChange / area;

        // คำนวณการระบายตามธรรมชาติ (เฉพาะเมื่อไม่มีการระบายด้วยอุปกรณ์)
        const naturalDrainage = outgoingVolume === 0 ?
            currentLevel * NATURAL_DRAINAGE_FACTOR : 0;

        newLevel += levelChange - naturalDrainage;

        details = {
            incomingChange: incomingVolume / area,
            outgoingChange: -outgoingVolume / area,
            naturalDrainage: -naturalDrainage
        };
    } else {
        // ด้านท้ายน้ำ ลดลงตาม passive drainage
        const passiveDrainageVolume = (passiveDrainageRate * timeStep);
        const passiveDrainageChange = passiveDrainageVolume / area;
        newLevel -= passiveDrainageChange;

        details.outgoingChange = -passiveDrainageChange;
    }

    return {
        newLevel: Math.max(0, newLevel),
        details
    };
});

// ฟังก์ชันสำหรับการจัดการประวัติน้ำฝน
global.set("sim_manageRainfallHistory", ({
    history,
    stationId,
    currentRate,
    timestamp,
    maxHistoryAge = 3600000 // 1 hour in milliseconds
}) => {
    if (!history[stationId]) {
        history[stationId] = [];
    }

    // เพิ่มข้อมูลใหม่
    history[stationId].push({
        timestamp,
        rate: currentRate
    });

    // ลบข้อมูลเก่า
    history[stationId] = history[stationId].filter(record =>
        timestamp - record.timestamp <= maxHistoryAge
    );

    return history;
});