/**
 * Function: Calculate "WATER_LEVEL"
 * Node ID: 904f7ff9be5785a7
 * Group: 0d9b6b916e3f127c
 */

/**
 * Node-RED Function Node: Calculate_WATER_LEVEL
 * --------------------------------------------
 * This node calculates final water levels by combining:
 * - Base water level readings
 * - Rainfall effects with delay
 * - Drainage effects from gates and pumps
 * - Position-based natural drainage
 */

// Enable/disable debug messages
const DEBUG = false;

if (DEBUG) {
    node.warn("=== Calculate_WATER_LEVEL Start ===");
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
}

const calculateRainfallEffect = global.get("sim_calculateRainfallEffect");
const calculateWaterLevelChange = global.get("sim_calculateWaterLevelChange");
const calculateGateFlow = global.get("sim_calculateGateFlow");
const calculatePumpFlow = global.get("sim_calculatePumpFlow");
const addSensorValueToPayload = global.get("sim_addSensorValueToPayload");

const { station_id, commu_id, device_id } = msg.payload[0];
// node.warn("station_id " + station_id);
// node.warn("commu_id " + commu_id);
// node.warn("device_id " + device_id);
const stationPrefix = station_id.toUpperCase();


const TIME_STEP = 15; // seconds

// Get required data from flow context
// const allWaterLevelData = Object.values(flow.get("_water_level_data")).flat();
const waterLevelDataAll = flow.get("_water_level_data") || {};
const waterLevelData = waterLevelDataAll[station_id];
// const waterLevelData_old = flow.get("_water_level_data");
const rainfallData = flow.get("_rainfall_data");
const rainHistory = flow.get("_rainfall_history") || {};
const deviceStates = flow.get("_device_states") || {};
const timestamp = Date.now();

// waterLevelData
// node.warn("waterLevelData (OLD) payload: " + JSON.stringify(waterLevelData_old, null, 2));
// node.warn("waterLevelData payload: " + JSON.stringify(waterLevelData, null, 2));



// Get or initialize execution counter
let execCounter = flow.get("_water_level_exec_counter") || 0;
execCounter++;

// Store execution flag in flow context to prevent double execution
const executionId = `calc_water_level_${timestamp}_${execCounter}`;
const lastExecution = flow.get("_last_water_level_calc");
if (lastExecution === executionId) {
    return null; // Skip if already executed
}
flow.set("_last_water_level_calc", executionId);
flow.set("_water_level_exec_counter", execCounter);

if (DEBUG) {
    node.warn("Flow context data retrieved:");
    node.warn("- waterLevelDataAll keys: " + JSON.stringify(Object.keys(waterLevelDataAll)));
    node.warn("- waterLevelData: " + JSON.stringify(waterLevelData));
    node.warn("- rainfallData: " + JSON.stringify(rainfallData));
    node.warn("- rainHistory: " + JSON.stringify(rainHistory));
    node.warn("- deviceStates: " + JSON.stringify(deviceStates));
}

// Validate required data
if (!waterLevelData) {
    node.warn("WARNING: Missing required data: water_level_data for station: " + station_id);
    node.warn("Available stations in flow context: " + JSON.stringify(Object.keys(waterLevelDataAll)));
    return null;
}

// Initialize rainfallData as empty array if undefined
const validRainfallData = rainfallData || [];

// Process each water level reading
let calculatedLevels = [];


// Loop through each station
// node.warn(stationPrefix);
for (const stationData of waterLevelData) {
// for (const [station_id, stationData] of Object.entries(waterLevelData)) {
    
    // node.warn("stationData: " + JSON.stringify(stationData, null, 2));

    const device = stationData;
    // node.warn("Device ID: " + JSON.stringify(device, null, 2));

    // for (const device of stationData) {
    // // stationData.forEach(device => {
        const {
            device_id,
            commu_id,
            sensor_key,
            water_level,
            position,
            station_params  // Read station_params from the same level as water_level
        } = device;

        // node.warn("Payload info:" + JSON.stringify({
        //     station_id: station_id,
        //     device_id: device_id,
        //     commu_id: commu_id,
        //     water_level: water_level,
        //     position: position,
        //     station_params: station_params
        // }, null, 2));     
          
        if (DEBUG) {
            node.warn(`Processing water level for station ${station_id}, device ${device_id}:`);
            node.warn(`- Initial water level: ${water_level}`);
            node.warn(`- Position: ${position}`);
            node.warn(`- Station params: ${JSON.stringify(station_params)}`);
        }

        // Initialize volumes and effects with default values
        let incomingVolume = 0;
        let outgoingVolume = 0;
        let effects = {
            rainfall: 0,
            gates: 0,
            pumps: 0,
            passive: 0
        };

        // Only calculate effects if position is inside and we have valid station parameters
        if (position === "inside" && station_params) {
            // Calculate rainfall effect only if we have valid rainfall data
            const stationRainfall = validRainfallData.find(rain => rain.station_id === station_id);
            if (stationRainfall) {
                const stationRainHistory = rainHistory[station_id] || [];
                const delayedRain = stationRainHistory.find(record =>
                    timestamp - record.timestamp >= station_params.rain_delay * 60 * 1000
                );

                if (DEBUG) {
                    node.warn(`Rainfall calculation for station ${station_id}:`);
                    node.warn(`- Current rainfall rate: ${stationRainfall.rainfall_rate}`);
                    node.warn(`- Rain delay: ${station_params.rain_delay} minutes`);
                    node.warn(`- Found delayed rain: ${delayedRain ? 'yes' : 'no'}`);
                    if (delayedRain) {
                        node.warn(`- Delayed rain rate: ${delayedRain.rate}`);
                    }
                }

                if (station_params.rain_delay === 0 || delayedRain) {
                    const effectiveRate = delayedRain ? delayedRain.rate : stationRainfall.rainfall_rate;
                    const rainfallVolume = calculateRainfallEffect({
                        rainfallRate: effectiveRate,
                        runoff: station_params.runoff,
                        timeStep: TIME_STEP,
                        area: station_params.area
                    });
                    incomingVolume += rainfallVolume;
                    effects.rainfall = rainfallVolume;

                    if (DEBUG) {
                        node.warn(`- Effective rain rate: ${effectiveRate}`);
                        node.warn(`- Calculated rainfall volume: ${rainfallVolume.toFixed(4)} m³`);
                    }
                }
            }

            // Calculate drainage from devices only if we have device states
            const stationDevices = deviceStates[station_id] || {};

            if (DEBUG) {
                node.warn(`Drainage calculations for station ${station_id}:`);
                node.warn(`- Available devices: ${JSON.stringify(Object.keys(stationDevices))}`);
            }

            // Gate drainage - only calculate if gates exist
            if (stationDevices.gates && Object.keys(stationDevices.gates).length > 0) {
                Object.values(stationDevices.gates).forEach((gate, index) => {
                    const gateFlow = calculateGateFlow({
                        width: gate.width,
                        height: gate.height,
                        doorLevel: gate.doorLevel,
                        upstreamLevel: water_level,
                        downstreamLevel: gate.downstream_level || 0
                    });
                    const gateVolume = gateFlow * TIME_STEP;
                    outgoingVolume += gateVolume;
                    effects.gates += gateVolume;

                    if (DEBUG) {
                        node.warn(`Gate ${index + 1} drainage:`);
                        node.warn(`- Width: ${gate.width}m, Height: ${gate.height}m`);
                        node.warn(`- Door level: ${gate.doorLevel}`);
                        node.warn(`- Flow rate: ${gateFlow.toFixed(4)} m³/s`);
                        node.warn(`- Volume in timestep: ${gateVolume.toFixed(4)} m³`);
                    }
                });
            }

            // Pump drainage (fixed and mobile)
            ['pumps', 'mobilePumps'].forEach(pumpType => {
                if (stationDevices[pumpType] && Object.keys(stationDevices[pumpType]).length > 0) {
                    Object.values(stationDevices[pumpType]).forEach((pump, index) => {
                        if (!pump || !pump.nominal_flow_rate) return; // Skip invalid pump data

                        const pumpFlow = calculatePumpFlow({
                            nominalFlow: pump.nominal_flow_rate,
                            pumpStatus: pump.status,
                            efficiency: pump.efficiency || 1
                        });
                        const pumpVolume = pumpFlow * TIME_STEP;
                        outgoingVolume += pumpVolume;
                        effects.pumps += pumpVolume;

                        if (DEBUG) {
                            node.warn(`${pumpType} ${index + 1} drainage:`);
                            node.warn(`- Nominal flow: ${pump.nominal_flow_rate} m³/s`);
                            node.warn(`- Status: ${pump.status}`);
                            node.warn(`- Efficiency: ${pump.efficiency || 1}`);
                            node.warn(`- Flow rate: ${pumpFlow.toFixed(4)} m³/s`);
                            node.warn(`- Volume in timestep: ${pumpVolume.toFixed(4)} m³`);
                        }
                    });
                }
            });
        }

        // Calculate final water level
        const { newLevel, details } = calculateWaterLevelChange({
            currentLevel: water_level,
            incomingVolume,
            outgoingVolume,
            position,
            passiveDrainageRate: station_params.passive_drainage_rate,
            timeStep: TIME_STEP,
            area: station_params.area
        });

        if (DEBUG) {
            node.warn(`Final calculations for station ${station_id}, device ${device_id}:`);
            node.warn(`- Total incoming volume: ${incomingVolume.toFixed(4)} m³`);
            node.warn(`- Total outgoing volume: ${outgoingVolume.toFixed(4)} m³`);
            node.warn(`- Initial level: ${water_level}m`);
            node.warn(`- Final level: ${newLevel.toFixed(4)}m`);
            node.warn(`- Level change: ${(newLevel - water_level).toFixed(4)}m`);
        }

        // Return calculated data
        calculatedLevels.push({
            station_id,
            device_id,
            commu_id,
            sensor_key,
            final_level: parseFloat(newLevel.toFixed(3)),
            base_level: water_level,
            position,
            contributing_factors: {
                rainfall_effect: parseFloat((effects.rainfall / station_params.area).toFixed(4)),
                gate_drainage: parseFloat((effects.gates / station_params.area).toFixed(4)),
                pump_drainage: parseFloat((effects.pumps / station_params.area).toFixed(4)),
                passive_drainage: parseFloat(details.outgoingChange.toFixed(4)),
                natural_drainage: parseFloat(details.naturalDrainage.toFixed(4))
            },
            volumes: {
                incoming: parseFloat(incomingVolume.toFixed(2)),
                outgoing: parseFloat(outgoingVolume.toFixed(2))
            },
            timestamp
        });
    //});
}

// Store calculated levels for data aggregator
flow.set("_calculated_water_levels", calculatedLevels);

if (DEBUG) {
    node.warn("calculatedLevels : " + JSON.stringify(calculatedLevels));
}

// Group water levels by station for MQTT messages
const stationGroups = {};
calculatedLevels.forEach(level => {
    if (!stationGroups[level.station_id]) {
        stationGroups[level.station_id] = {
            station: level.station_id,
            measurement: "MEASUREMENT_DEVICE",
            type: "WATER_LEVEL",
            timestamp: level.timestamp
        };
    }

    // Add sensor value using global utility function
    addSensorValueToPayload(
        stationGroups[level.station_id],
        level.station_id.toUpperCase(),
        level.commu_id,
        "SENSOR_WATER_LEVEL",
        level.final_level,
        []  // No offline sensors in this context
    );
});


// Get station configurations for MQTT targets
const stations = flow.get("_stations");

// Create MQTT messages for each station and target
const messages = [];
Object.entries(stationGroups).forEach(([stationId, payload]) => {
    const station = stations[stationId];
    if (station && station.mqtt_targets) {
        station.mqtt_targets.forEach(target => {
            messages.push({
                topic: `data_stream/${stationId}/measurement_device/water_level`,
                payload: payload,
                mqtt_target: target
            });
        });
    }
});

if (DEBUG) {
    node.warn("Sending messages: " + JSON.stringify(messages));
}

// Return messages array for MQTT publishing
return [messages];