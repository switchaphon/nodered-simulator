/**
 * Function: Global utilities function
 * Node ID: b831f5905291766d
 * Group: 286ccbc7b3e57d5b
 * Version: 1.0-SIMULATION-HELPERS-2025-11-18
 */

const GLOBAL_UTILITIES_VERSION = "v1.0-SIMULATION-HELPERS-2025-11-18";

// Register version to global context for observability
global.set("_global_utilities_version", GLOBAL_UTILITIES_VERSION);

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

// Add new function for water calculation
global.set("sim_calculateRainfallEffect", ({
    rainfallRate,    // mm/hr
    runoff,          // coefficient (0-1)
    timeStep,        // seconds
    area             // square meters
}) => {
    // Convert mm/hr to m³/s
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

    // Calculate water level difference
    const headDiff = Math.max(0, upstreamLevel - downstreamLevel);

    // Calculate gate opening area
    const openArea = width * height * (doorLevel / 100);

    // Calculate flow rate (m³/s)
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
        // Calculate water level change from incoming-outgoing volume
        const volumeChange = incomingVolume - outgoingVolume;
        const levelChange = volumeChange / area;

        // Calculate natural drainage (only when no device drainage)
        const naturalDrainage = outgoingVolume === 0 ?
            currentLevel * NATURAL_DRAINAGE_FACTOR : 0;

        newLevel += levelChange - naturalDrainage;

        details = {
            incomingChange: incomingVolume / area,
            outgoingChange: -outgoingVolume / area,
            naturalDrainage: -naturalDrainage
        };
    } else {
        // Downstream side decreases according to passive drainage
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

// Function for managing rainfall history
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

    // Add new data
    history[stationId].push({
        timestamp,
        rate: currentRate
    });

    // Delete old data
    history[stationId] = history[stationId].filter(record =>
        timestamp - record.timestamp <= maxHistoryAge
    );

    return history;
});