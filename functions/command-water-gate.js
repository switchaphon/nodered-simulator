/**
 * Function: Command WATER_GATE
 * Node ID: f46b1a783d51f253
 * Group: 8a87f018aeb67d26
 */

const DEBUG = true;
const CODE_VERSION = "v4.11-ABORT-TARGET-FIX-2025-11-28";

/**
 * Trigger data_stream publish by sending message to simulation nodes
 */
function triggerDataStreamPublish(stationId, serial, measurement, delayMs, execId) {
    const stations = flow.get("_stations");
    const stationConfig = stations[stationId.toLowerCase()];

    if (!stationConfig) {
        if (DEBUG) node.warn(`[${execId}] Station ${stationId} not found in configuration`);
        return;
    }

    const simulateMode = stationConfig.simulate_mode ?? true;
    const serialParts = serial.split('-');
    // commuId is the combination of parts [1] and [2]: "001-WATERGATE"
    const commuId = serialParts.slice(1).join('-');

    if (DEBUG) node.warn(`[${execId}] Looking for device with commu_id: ${commuId} in station ${stationId}`);

    let deviceConfig = null;
    for (const device of stationConfig.devices) {
        if (device.commu_id === commuId) {
            deviceConfig = device;
            break;
        }
    }

    if (!deviceConfig) {
        node.warn(`[${execId}] Device ${commuId} not found in station ${stationId}`);
        return;
    }

    const deviceTemplates = flow.get("_device_templates");
    const template = deviceTemplates[deviceConfig.template];

    if (!template) {
        if (DEBUG) node.warn(`[${execId}] Template ${deviceConfig.template} not found`);
        return;
    }

    const overridedSensors = {};
    const tmplSensors = template.sensors || {};
    const override = deviceConfig.override_sensors || {};

    for (let sensorKey in tmplSensors) {
        if (Array.isArray(deviceConfig.offline_sensors) && deviceConfig.offline_sensors.includes(sensorKey)) {
            continue;
        }
        const templateSensor = tmplSensors[sensorKey] || {};
        const overrideSensor = override[sensorKey] || {};
        overridedSensors[sensorKey] = { ...templateSensor, ...overrideSensor };
    }

    const triggerMsg = {
        payload: {
            station_id: stationId.toLowerCase(),
            measurement: measurement,
            type: template.type || null,
            devices: {
                [commuId]: {
                    id: deviceConfig.id,
                    template: deviceConfig.template,
                    override_sensors: overridedSensors,
                    offline: false,
                    offline_sensors: deviceConfig.offline_sensors || []
                }
            },
            area: stationConfig.area ?? null,
            runoff: stationConfig.runoff ?? null,
            rain_to_rise_delay: stationConfig.rain_to_rise_delay ?? null,
            passive_drainage_rate: stationConfig.passive_drainage_rate ?? null,
            mqtt_targets: stationConfig.mqtt_targets ?? [],
            simulate_mode: simulateMode
        }
    };

    if (DEBUG) node.warn(`[${execId}] Successfully prepared data_stream trigger for device ${commuId}`);

    setTimeout(() => {
        node.send([null, triggerMsg]);
        if (DEBUG) node.warn(`[${execId}] [t+${delayMs}ms] Triggered data_stream (simulate_mode: ${simulateMode})`);
    }, delayMs);
}

function sendAck(status, delayMs, execId) {
    // Factory function to create ACK object with current timestamp and flow context values
    const createAck = () => {
        // Read dynamic values from flow context at send time (reflects current gate state)
        const ctxPrefix = `prev_${msg.payload.serial}`;
        const currentDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL");
        const statusFullyOpen = flow.get(ctxPrefix + "_STATUS_FULLY_OPEN");
        const statusFullyClose = flow.get(ctxPrefix + "_STATUS_FULLY_CLOSE");

        // Check if this is an abort command
        const isAbortCommand = msg.payload.is_abort === 1;

        const ack = {
            id: msg.payload.id,
            status_command: status,
            serial: msg.payload.serial,
            stationCode: msg.payload.stationCode,
            measurement: "WATER_GATE",
            timestamp: Date.now(),  // ✓ Captured at send time
            sensor_door_level: currentDoorLevel,
            status_fully_open: statusFullyOpen,
            status_fully_close: statusFullyClose,
            _debug_execution_id: execId  // Debug tracking field
        };

        // Conditionally add fields based on command type
        if (isAbortCommand) {
            // For abort commands: add is_abort flag and get target_door_level from flow context
            // (set by the original command being aborted)
            ack.is_abort = 1;
            ack.target_door_level = flow.get(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL") || null;
        } else {
            // For normal commands: add target_door_level from command payload
            ack.target_door_level = msg.payload.target_door_level;
        }

        // Add error_message if provided (for ERROR status)
        if (msg.payload._abort_error_message && status === 'ERROR') {
            ack.error_message = msg.payload._abort_error_message;
        }

        return ack;
    };

    // ===== CHECK IF FINAL STATUS =====
    const finalStatuses = [
        'SUCCESS', 'ERROR', 'ERROR1', 'ERROR2', 'ERROR3',
        'TIMEOUT', 'TIMEOUT1', 'TIMEOUT2', 'TIMEOUT3',
        'INTERRUPT', 'INTERRUPT1', 'INTERRUPT2', 'INTERRUPT3',
        'DISCARDED', 'STATION_NOT_FOUND', 'MACHINE_NOT_FOUND',
        'ABORT'
    ];

    const isFinal = finalStatuses.includes(status);

    // ===== MARK AS COMPLETE IMMEDIATELY (before sending ACK) =====
    // This ensures FIFO check can detect completion status right away
    if (isFinal) {
        const completeCommandRegistry = global.get("cmd_completeCommandRegistry");
        if (completeCommandRegistry) {
            completeCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, status);
            if (DEBUG) node.warn(`[${execId}] Marked command as complete with status: ${status}`);
        }
    }

    // ===== SEND ACK MESSAGE WITH DELAY =====
    if (delayMs) {
        setTimeout(() => {
            const ack = createAck();  // ✓ Create at send time
            const ackMsg = {
                topic: `data_ack/${msg.payload.stationCode.toLowerCase()}/${msg.payload.measurement.toLowerCase()}`,
                payload: ack
            };
            node.send([ackMsg, null]);
            // Always log ACK sending for visibility (not DEBUG-dependent)
            node.warn(`[${execId}] ✓ [t+${delayMs}ms] Sent ACK: ${status} → ${ackMsg.topic}`);
            if (DEBUG) node.warn(`[${execId}] [ACK Details] payload: ${JSON.stringify(ack.status_command)}`);
        }, delayMs);
    } else {
        const ack = createAck();  // ✓ Create at send time
        const ackMsg = {
            topic: `data_ack/${msg.payload.stationCode.toLowerCase()}/${msg.payload.measurement.toLowerCase()}`,
            payload: ack
        };
        node.send([ackMsg, null]);
        // Always log ACK sending for visibility (not DEBUG-dependent)
        node.warn(`[${execId}] ✓ [t+0ms] Sent ACK: ${status} → ${ackMsg.topic}`);
        if (DEBUG) node.warn(`[${execId}] [ACK Details] payload: ${JSON.stringify(ack.status_command)}`);
    }
}

// Generate unique execution ID for tracking
const executionId = `${msg.payload.id}_${Date.now()}`;

if (DEBUG) {
    node.warn(`\n========================================`);
    node.warn(`=== Command WATER_GATE Received ===`);
    node.warn(`CODE VERSION: ${CODE_VERSION}`);
    node.warn(`Execution ID: ${executionId}`);
    node.warn("Payload: " + JSON.stringify(msg.payload, null, 2));
}

// ===== DUPLICATE DETECTION =====
// Prevents re-processing of:
// 1. Concurrent duplicates (same command sent twice while first is processing)
// 2. MQTT retained messages (old commands re-delivered after NodeRED restart)
const isCommandProcessed = global.get("cmd_isCommandProcessed");
if (isCommandProcessed && isCommandProcessed(flow, node, msg.payload.id, msg.payload.serial)) {
    return null; // Silent ignore - no ack sent
}

// ===== DEVICE BUSY CHECK - FIFO (FIRST COME, FIRST SERVE) =====
// Prevent concurrent commands for same device serial (only ONE in-progress at a time)
// Exception: Abort commands are allowed even when device is busy
if (msg.payload.is_abort !== 1) {
    const registry = flow.get('_command_registry') || {};
    const serialCommands = registry[msg.payload.serial] || {};

    // Check if any OTHER command is currently in-progress for this serial
    for (const cmdId in serialCommands) {
        const entry = serialCommands[cmdId];

        // in-progress = no completedTime
        if (!entry.completedTime) {
            // Found an in-progress command → Reject this one (FIFO: first arrival wins)
            node.warn(`[${executionId}] [REJECTED] Device ${msg.payload.serial} is busy with command ${cmdId}`);

            const errorAck = {
                id: msg.payload.id,
                status_command: 'ERROR',
                serial: msg.payload.serial,
                stationCode: msg.payload.stationCode,
                measurement: "WATER_GATE",
                timestamp: Date.now(),  // ✓ Set at send time (immediate)
                error_message: `Device is busy with command ${cmdId}`,
                _debug_execution_id: executionId
            };

            const ackMsg = {
                topic: `data_ack/${msg.payload.stationCode.toLowerCase()}/${msg.payload.measurement.toLowerCase()}`,
                payload: errorAck
            };

            node.send([ackMsg, null]);
            return null;
        }
    }
}

// Register this command as in-progress
const addCommandRegistry = global.get("cmd_addCommandRegistry");
if (addCommandRegistry) {
    addCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, executionId);
}

// ===== READ DISABLE_ABORT CONFIGURATION =====
// Check if abort is disabled for this device (template default + device override)
let isAbortDisabled = false;

if (msg.payload.is_abort === 1) {
    const stations = flow.get("_stations");
    const stationConfig = stations?.[msg.payload.stationCode.toLowerCase()];

    if (stationConfig) {
        const serialParts = msg.payload.serial.split('-');
        const commuId = serialParts.slice(1).join('-');

        // Find device configuration
        let deviceConfig = null;
        for (const device of stationConfig.devices) {
            if (device.commu_id === commuId) {
                deviceConfig = device;
                break;
            }
        }

        if (deviceConfig) {
            const deviceTemplates = flow.get("_device_templates");
            const template = deviceTemplates?.[deviceConfig.template];

            // Priority: Device override > Template default > 0 (allow)
            const templateDisable = template?.disable_abort ?? 0;
            const deviceDisable = deviceConfig.disable_abort ?? templateDisable;

            isAbortDisabled = (deviceDisable === 1);

            if (DEBUG && isAbortDisabled) {
                node.warn(`[${executionId}] Abort disabled for device ${commuId}`);
            }
        }
    }
}

// ===== ABORT COMMAND HANDLER =====
if (msg.payload.is_abort === 1) {
    // Send INITIATED immediately
    sendAck('INITIATED', 0, executionId);

    // CHECK 1: Is abort disabled for this device?
    if (isAbortDisabled) {
        node.warn(`[ABORT COMMAND] [${executionId}] Abort disabled for this device`);
        msg.payload._abort_error_message = "Abort is disabled for this device";
        sendAck('ERROR', 3000, executionId);
        return null;
    }

    // CHECK 2: Is there an in-progress command to abort?
    const registry = flow.get('_command_registry') || {};
    const serialCommands = registry[msg.payload.serial] || {};
    let inProgressCommandId = null;

    for (const cmdId in serialCommands) {
        const entry = serialCommands[cmdId];
        if (cmdId !== msg.payload.id && !entry.completedTime) {
            inProgressCommandId = cmdId;
            break;
        }
    }

    if (!inProgressCommandId) {
        node.warn(`[ABORT COMMAND] [${executionId}] No in-progress command to abort`);
        msg.payload._abort_error_message = "No active command to abort";
        sendAck('ERROR', 3000, executionId);
        return null;
    }

    // CHECK 3: Is in-progress command in DISCARDED mode?
    const ctxPrefix = `prev_${msg.payload.serial}`;
    const inProgressMode = flow.get(ctxPrefix + "_MODE") || 'NORMAL';

    if (inProgressMode === 'DISCARDED') {
        node.warn(`[ABORT COMMAND] [${executionId}] Command ${inProgressCommandId} is DISCARDED`);
        sendAck('DISCARDED', 3000, executionId);
        return null;
    }

    // SUCCESS: Found valid in-progress command to abort
    node.warn(`[ABORT COMMAND] [${executionId}] Aborting command ${inProgressCommandId}`);
    flow.set(ctxPrefix + "_MODE", 'ABORTED');
    sendAck('SUCCESS', 3000, executionId);
    return null;
}

// // ===== STATUS VALIDATION =====
// if (!msg.payload.status || msg.payload.status !== 'CREATED') {
//     if (DEBUG) node.warn(`[${executionId}] Invalid status: ${msg.payload.status} (expected: CREATED)`);
//     sendAck('WRONG_COMMAND', 0, executionId);
//     return null;
// }

// ===== STATION VALIDATION =====
const stations = flow.get("_stations");
const stationConfig = stations?.[msg.payload.stationCode.toLowerCase()];

if (!stationConfig) {
    if (DEBUG) node.warn(`[${executionId}] Station ${msg.payload.stationCode} not found in configuration`);
    sendAck('STATION_NOT_FOUND', 0, executionId);
    return null;
}

if (stationConfig.enabled === false) {
    if (DEBUG) node.warn(`[${executionId}] Station ${msg.payload.stationCode} is disabled`);
    sendAck('STATION_NOT_FOUND', 0, executionId);
    return null;
}

// ===== DEVICE/MACHINE VALIDATION =====
const serialParts = msg.payload.serial.split('-');
const deviceCommuId = serialParts.slice(1).join('-');

let deviceExists = false;
if (stationConfig.devices && Array.isArray(stationConfig.devices)) {
    for (const device of stationConfig.devices) {
        if (device.commu_id === deviceCommuId) {
            deviceExists = true;
            break;
        }
    }
}

if (!deviceExists) {
    node.warn(`[${executionId}] Device/Machine ${deviceCommuId} not found in station ${msg.payload.stationCode}`);
    sendAck('MACHINE_NOT_FOUND', 0, executionId);
    return null;
}

if (DEBUG) node.warn(`[${executionId}] Device ${deviceCommuId} found in station ${msg.payload.stationCode}`);

// Get current flow context key
const stationPrefix = msg.payload.stationCode.toUpperCase();
const commuId = msg.payload.serial.split('-')[2];
const ctxPrefix = `prev_${msg.payload.serial}`;

// Tolerance constant used throughout the code (for initialization and ACKNOWLEDGE loop)
const tolerance = 1; // cm

if (DEBUG) {
    node.warn("Handle WATER_GATE :" + JSON.stringify({
        stationPrefix: stationPrefix,
        serial: msg.payload.serial,
        commuId: commuId,
        ctxPrefix: ctxPrefix
    }, null, 2));
}

// Calculate initial STATUS_FULLY_OPEN and STATUS_FULLY_CLOSE based on current door position
// These are sensor readings that reflect physical gate position at command start
const initialDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL") || 0;
const initialGateHeight = flow.get(ctxPrefix + "_GATE_HEIGHT") || 500; // Fallback: 500cm (5m)

const initialFullyOpen = initialDoorLevel >= initialGateHeight ? 1 : 0;
const initialFullyClose = initialDoorLevel <= tolerance ? 1 : 0;

flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", initialFullyOpen);
flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", initialFullyClose);

if (DEBUG) {
    node.warn(`[${executionId}] Initial gate status: door=${initialDoorLevel}cm, fullyOpen=${initialFullyOpen}, fullyClose=${initialFullyClose}`);
}

//--

const mode = flow.get(`${ctxPrefix}_MODE`) || 'NORMAL';
if (DEBUG) node.warn(`[${executionId}] Gate Mode: ${mode}`);

// Check for any errors
let hasError = false;
const ctxError = `${ctxPrefix}_ERROR`;
const errorValue = flow.get(ctxError);

if (errorValue === 1) {
    hasError = true;
    if (DEBUG) {
        node.warn(`[${executionId}] Found ${ctxError}`)
    }
} else {
    hasError = false;
    if (DEBUG) {
        node.warn(`[${executionId}] Not found ${ctxError}`)
    }
}

if (DEBUG) {
    node.warn("Handle WATER_GATE :" + JSON.stringify({
        stationPrefix,
        serial: msg.payload.serial,
        commuId,
        ctxPrefix,
        errorValue,
        hasError,
        mode
    }, null, 2));
}

//--

// ===== EARLY INITIALIZATION: Store target_door_level BEFORE KEEPALIVEs =====
// This allows ABORT commands during any phase to access the target value
const gateHeight = flow.get(ctxPrefix + "_GATE_HEIGHT") || 500; // Fallback: 500cm (5m)

// Cap target_door_level to gate's physical height
let targetDoorLevel = msg.payload.target_door_level;
if (targetDoorLevel > gateHeight) {
    if (DEBUG) node.warn(`[${executionId}] Target door level ${targetDoorLevel}cm exceeds gate height ${gateHeight}cm - capping to gate height`);
    targetDoorLevel = gateHeight;
}

// Store target immediately so abort commands can access it during KEEPALIVE/INITIATED phases
flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", targetDoorLevel);

if (DEBUG) {
    node.warn(`[${executionId}] Stored target_door_level: ${targetDoorLevel}cm (accessible to abort commands)`);
}

//--

// ===== GENERATE RANDOM KEEPALIVE COUNTS =====
const phase1Count = Math.floor(Math.random() * 3) + 1; // 1, 2, or 3

if (DEBUG) {
    node.warn(`[${executionId}] Random KEEPALIVE count for Phase 1: ${phase1Count}`);
}

// ===== PHASE 1: SEND KEEPALIVEs (every 3 seconds) =====
for (let i = 0; i < phase1Count; i++) {
    sendAck('KEEPALIVE', i * 3000, executionId);
}

const phase1End = phase1Count * 3000;

if (DEBUG) {
    node.warn(`[${executionId}] Phase 1 ends at t+${phase1End}ms`);
}

// ===== CHECKPOINT 1: EARLY TERMINATION (INTERRUPT1, TIMEOUT1, ERROR1, DISCARDED) =====
if (mode === 'INTERRUPT1') {
    sendAck('INTERRUPT', phase1End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: INTERRUPT1 → Final at t+${phase1End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

if (mode === 'TIMEOUT1') {
    sendAck('TIMEOUT', phase1End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: TIMEOUT1 → Final at t+${phase1End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

if (mode === 'ERROR1') {
    sendAck('ERROR', phase1End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: ERROR1 → Final at t+${phase1End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

if (mode === 'DISCARDED') {
    sendAck('DISCARDED', phase1End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: DISCARDED → Final at t+${phase1End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

// ===== SEND INITIATED STATUS =====
if (DEBUG) {
    node.warn(`[${executionId}] Path: Complex (${mode}) → Proceeding to INITIATED`);
}

sendAck('INITIATED', phase1End + 3000, executionId);

// ===== GENERATE PHASE 2 KEEPALIVE COUNT =====
//const phase2Count = Math.floor(Math.random() * 3) + 1; // 1, 2, or 3
// TEMPORARY: No KEEPALIVE for Phase 2
const phase2Count = 0

if (DEBUG) {
    node.warn(`[${executionId}] Random KEEPALIVE count for Phase 2: ${phase2Count}`);
}

// ===== PHASE 2: SEND KEEPALIVEs (every 3 seconds after INITIATED) =====
for (let i = 0; i < phase2Count; i++) {
    sendAck('KEEPALIVE', phase1End + 3000 + (i * 3000), executionId);
}

const phase2End = phase1End + 3000 + (phase2Count * 3000);

if (DEBUG) {
    node.warn(`[${executionId}] Phase 2 ends at t+${phase2End}ms`);
}

// ===== CHECKPOINT 2: PRE-MOVEMENT CHECKS (INTERRUPT2, TIMEOUT2, ERROR2) =====

if (mode === 'INTERRUPT2') {
    sendAck('INTERRUPT', phase2End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: INTERRUPT2 → Final at t+${phase2End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

if (mode === 'TIMEOUT2') {
    sendAck('TIMEOUT', phase2End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: TIMEOUT2 → Final at t+${phase2End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

if (mode === 'ERROR2') {
    sendAck('ERROR', phase2End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: ERROR2 → Final at t+${phase2End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

// PRE-MOVEMENT ERROR CHECK (legacy _ERROR flag for backward compatibility)
if (hasError) {
    sendAck('ERROR', phase2End + 3000, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: ERROR (legacy flag, pre-movement) → Final at t+${phase2End + 3000}ms`);
    if (DEBUG) node.warn(`[${executionId}] *** RETURNING EARLY - NO MORE CODE SHOULD EXECUTE ***`);
    return null;
}

// ===== PHASE 3: ACKNOWLEDGE LOOP (Gate Movement Simulation) =====

if (DEBUG) {
    node.warn(`[${executionId}] Passed all pre-movement checks → Proceeding to ACKNOWLEDGE loop`);
}

// Initialize door level simulation
let currentDelay = phase2End + 3000;
let currentDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL") || 0;
// gateHeight and targetDoorLevel already set earlier (before KEEPALIVEs) to support abort commands

// tolerance is already defined at the top of the code (line 187)
// step will be calculated randomly for each iteration inside the loop (10-20cm)
const avgStep = 15; // Average step size (middle of 10-20cm range)

// Calculate estimated number of iterations needed
const estimatedDistance = Math.abs(targetDoorLevel - currentDoorLevel);
const estimatedIterations = Math.ceil(estimatedDistance / avgStep);

// Auto-trigger modes: If ERROR3/INTERRUPT3/TIMEOUT3 is set at start, randomly decide when to trigger it
let triggerIterationForMode = null;
if (mode === 'ERROR3' || mode === 'INTERRUPT3' || mode === 'TIMEOUT3') {
    // Trigger between iteration 1 and estimated iterations (or at least iteration 2)
    const maxTriggerIteration = Math.max(estimatedIterations, 2);
    triggerIterationForMode = Math.floor(Math.random() * maxTriggerIteration) + 1;

    if (DEBUG) {
        node.warn(`[${executionId}] Auto-trigger mode detected: ${mode}`);
        node.warn(`[${executionId}] Will trigger at iteration #${triggerIterationForMode} (out of estimated ${estimatedIterations} iterations)`);
    }
}

if (DEBUG) {
    node.warn(`[${executionId}] ACKNOWLEDGE loop initialization:`);
    node.warn(`  - currentDoorLevel: ${currentDoorLevel} cm`);
    node.warn(`  - targetDoorLevel: ${targetDoorLevel} cm`);
    node.warn(`  - tolerance: ${tolerance} cm`);
    node.warn(`  - step: random 10-20 cm per iteration (avg: ${avgStep}cm)`);
    node.warn(`  - gateHeight: ${gateHeight} cm`);
    node.warn(`  - estimatedIterations: ${estimatedIterations}`);
}

let iterationCount = 0;
const maxIterations = 100; // Safety limit

// Flag to track if execution was interrupted during ACKNOWLEDGE loop
let wasInterrupted = false;

// Array to store all scheduled timer IDs for cleanup on abort
const scheduledTimers = [];

// ACKNOWLEDGE loop: simulate gate movement
while (Math.abs(targetDoorLevel - currentDoorLevel) > tolerance && iterationCount < maxIterations) {
    // ===== EARLY ABORT CHECK (before scheduling any timers) =====
    // Check if ABORT command was received
    const currentMode = flow.get(ctxPrefix + "_MODE") || 'NORMAL';
    if (currentMode === 'ABORTED') {
        if (DEBUG) node.warn(`[${executionId}] [EARLY ABORT] Detected at iteration ${iterationCount + 1} - breaking loop`);
        wasInterrupted = true;
        break; // Exit loop immediately, don't schedule more timers
    }

    // Calculate random step for this iteration (10-20 cm)
    const step = Math.floor(Math.random() * 11) + 10;

    // Calculate next door position
    let nextDoorLevel;
    let statusGateOn;

    if (targetDoorLevel > currentDoorLevel) {
        // Opening (moving up)
        nextDoorLevel = Math.min(currentDoorLevel + step, targetDoorLevel);
        statusGateOn = 1; // opening
    } else {
        // Closing (moving down)
        nextDoorLevel = Math.max(currentDoorLevel - step, targetDoorLevel);
        statusGateOn = 2; // closing
    }

    // Capture values for setTimeout closure
    const doorLevelForThisIteration = nextDoorLevel;
    const gateStatusForThisIteration = statusGateOn;
    const stepForThisIteration = step;
    const previousDoorLevel = currentDoorLevel; // Save current position before movement
    const delayForThisIteration = currentDelay;
    const iterationNumber = iterationCount + 1;

    // Random check timing: interruption can occur at any point during this 3s iteration (0-3000ms)
    const randomCheckDelay = Math.floor(Math.random() * 3001); // 0-3000ms

    // Schedule interruption check at random time during this iteration
    const checkTimerId = setTimeout(() => {
        // Check if execution was already interrupted by a previous iteration
        if (wasInterrupted) {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] Skipping check #${iterationNumber} - already interrupted`);
            return;
        }

        // ===== CHECKPOINT 3: DURING-MOVEMENT CHECKS (at random time) =====

        // Get current MODE for checking INTERRUPT3, TIMEOUT3, ERROR3
        const currentMode = flow.get(ctxPrefix + "_MODE") || 'NORMAL';

        // Check if this is the iteration where auto-trigger should occur
        const shouldTriggerMode = (triggerIterationForMode !== null && iterationNumber === triggerIterationForMode);

        // Check for ABORT mode (inserted before ERROR3 check)
        if (currentMode === 'ABORTED') {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] ABORT detected during movement at iteration #${iterationNumber} (gate stops at ${previousDoorLevel}cm)`);

            // Set flag to prevent SUCCESS from being sent
            wasInterrupted = true;

            // ✓ CLEANUP: Clear all remaining scheduled timers
            if (DEBUG) node.warn(`[${executionId}] Clearing ${scheduledTimers.length} scheduled timers`);
            for (const timerId of scheduledTimers) {
                clearTimeout(timerId);
            }
            scheduledTimers.length = 0; // Empty the array

            // Gate stopped at PREVIOUS position (before this movement would have occurred)
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
            flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

            // Set target = current to tell simulation to stop moving
            flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

            // Update fully open/close status based on where gate stopped
            const fullyOpen = previousDoorLevel >= gateHeight ? 1 : 0;
            const fullyClose = previousDoorLevel <= tolerance ? 1 : 0;
            flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
            flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

            // Reset MODE back to NORMAL for next command
            flow.set(ctxPrefix + "_MODE", 'NORMAL');

            // Trigger data_stream with current partial position
            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay
                executionId
            );

            // Send ABORT after data_stream (NOTE: 'ABORT', not 'INTERRUPT')
            setTimeout(() => {
                sendAck('ABORT', 0, executionId);
            }, 2000); // 2 seconds (1s after data_stream)

            return; // Stop further processing
        }

        // Check for ERROR3 mode (during movement, detected at random time)
        // Trigger if: (1) MODE changed dynamically to ERROR3, OR (2) Auto-trigger iteration reached
        if (currentMode === 'ERROR3' && (triggerIterationForMode === null || shouldTriggerMode)) {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] ERROR3 detected during movement at iteration #${iterationNumber} (gate stops at ${previousDoorLevel}cm)`);

            // Set flag to prevent SUCCESS from being sent
            wasInterrupted = true;

            // Gate stopped at PREVIOUS position (before this movement would have occurred)
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
            flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

            // Set target = current to tell simulation to stop moving
            flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

            // Update fully open/close status based on where gate stopped
            const fullyOpen = previousDoorLevel >= gateHeight ? 1 : 0;
            const fullyClose = previousDoorLevel <= tolerance ? 1 : 0;
            flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
            flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

            // Trigger data_stream with current partial position
            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay
                executionId
            );

            // Send ERROR after data_stream
            setTimeout(() => {
                sendAck('ERROR', 0, executionId);
            }, 2000); // 2 seconds (1s after data_stream)

            return; // Stop further processing
        }

        // Check for legacy _ERROR flag (backward compatibility with pre-movement check)
        const errorValue = flow.get(ctxPrefix + "_ERROR") || 0;
        if (errorValue === 1) {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] ERROR (legacy flag) detected during movement at iteration #${iterationNumber} (gate stops at ${previousDoorLevel}cm)`);

            // Set flag to prevent SUCCESS from being sent
            wasInterrupted = true;

            // Gate stopped at PREVIOUS position (before this movement would have occurred)
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
            flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

            // Set target = current to tell simulation to stop moving
            flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

            // Update fully open/close status based on where gate stopped
            const fullyOpen = previousDoorLevel >= gateHeight ? 1 : 0;
            const fullyClose = previousDoorLevel <= tolerance ? 1 : 0;
            flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
            flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

            // Trigger data_stream with current partial position
            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay
                executionId
            );

            // Send ERROR after data_stream
            setTimeout(() => {
                sendAck('ERROR', 0, executionId);
            }, 2000); // 2 seconds (1s after data_stream)

            return; // Stop further processing
        }

        // Check for INTERRUPT3
        // Trigger if: (1) MODE changed dynamically to INTERRUPT3, OR (2) Auto-trigger iteration reached
        if (currentMode === 'INTERRUPT3' && (triggerIterationForMode === null || shouldTriggerMode)) {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] INTERRUPT3 detected during movement at iteration #${iterationNumber} (gate stops at ${previousDoorLevel}cm)`);

            // Set flag to prevent SUCCESS from being sent
            wasInterrupted = true;

            // Gate stopped at PREVIOUS position (before this movement would have occurred)
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
            flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

            // Set target = current to tell simulation to stop moving
            flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

            // Update fully open/close status based on where gate stopped
            const fullyOpen = previousDoorLevel >= gateHeight ? 1 : 0;
            const fullyClose = previousDoorLevel <= tolerance ? 1 : 0;
            flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
            flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

            // Trigger data_stream with current partial position
            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay
                executionId
            );

            // Send INTERRUPT after data_stream
            setTimeout(() => {
                sendAck('INTERRUPT', 0, executionId);
            }, 2000); // 2 seconds (1s after data_stream)

            return; // Stop further processing
        }

        // Check for TIMEOUT3
        // Trigger if: (1) MODE changed dynamically to TIMEOUT3, OR (2) Auto-trigger iteration reached
        if (currentMode === 'TIMEOUT3' && (triggerIterationForMode === null || shouldTriggerMode)) {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration + randomCheckDelay}ms] TIMEOUT3 detected during movement at iteration #${iterationNumber} (gate stops at ${previousDoorLevel}cm)`);

            // Set flag to prevent SUCCESS from being sent
            wasInterrupted = true;

            // Gate stopped at PREVIOUS position (before this movement would have occurred)
            flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", previousDoorLevel);
            flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

            // Set target = current to tell simulation to stop moving
            flow.set(ctxPrefix + "_SENSOR_TARGET_DOOR_LEVEL", previousDoorLevel);

            // Update fully open/close status based on where gate stopped
            const fullyOpen = previousDoorLevel >= gateHeight ? 1 : 0;
            const fullyClose = previousDoorLevel <= tolerance ? 1 : 0;
            flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
            flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

            // Trigger data_stream with current partial position
            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay
                executionId
            );

            // Send TIMEOUT after data_stream
            setTimeout(() => {
                sendAck('TIMEOUT', 0, executionId);
            }, 2000); // 2 seconds (1s after data_stream)

            return; // Stop further processing
        }

        // ===== NO INTERRUPTION - PROCEED WITH NORMAL MOVEMENT =====
        // If we reach here, no interruption occurred, so gate moves to new position

        // Update flow context (gate has moved to this position)
        flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", doorLevelForThisIteration);
        flow.set(ctxPrefix + "_STATUS_GATE_ON", gateStatusForThisIteration);

        // Update STATUS_FULLY_OPEN and STATUS_FULLY_CLOSE based on new position
        const currentFullyOpen = doorLevelForThisIteration >= gateHeight ? 1 : 0;
        const currentFullyClose = doorLevelForThisIteration <= tolerance ? 1 : 0;
        flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", currentFullyOpen);
        flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", currentFullyClose);

    }, delayForThisIteration + randomCheckDelay);

    // Store timer ID for potential cleanup
    scheduledTimers.push(checkTimerId);

    // Schedule ACKNOWLEDGE at exactly 3s mark (regardless of when interruption check happened)
    const ackTimerId = setTimeout(() => {
        if (wasInterrupted) {
            if (DEBUG) node.warn(`[${executionId}] [t+${delayForThisIteration}ms] Skipping ACKNOWLEDGE #${iterationNumber} - interrupted`);
            return;
        }

        // Send ACKNOWLEDGE with current door level
        sendAck('ACKNOWLEDGE', 0, executionId);

        if (DEBUG) {
            node.warn(`[${executionId}] [t+${delayForThisIteration}ms] ACKNOWLEDGE #${iterationNumber}: door ${doorLevelForThisIteration}cm (step: ${stepForThisIteration}cm), status ${gateStatusForThisIteration} (${gateStatusForThisIteration === 1 ? 'opening' : 'closing'})`);
        }

    }, delayForThisIteration);

    // Store timer ID for potential cleanup
    scheduledTimers.push(ackTimerId);

    // Update for next iteration
    currentDoorLevel = nextDoorLevel;
    currentDelay += 3000;
    iterationCount++;
}

if (DEBUG) {
    node.warn(`[${executionId}] ACKNOWLEDGE loop will run ${iterationCount} iterations`);
    node.warn(`[${executionId}] Final door level will be: ${currentDoorLevel} cm`);
    node.warn(`[${executionId}] ACKNOWLEDGE loop ends at t+${currentDelay}ms`);
}

// ===== HANDLE EARLY ABORT (if loop was interrupted) =====
if (wasInterrupted) {
    if (DEBUG) node.warn(`[${executionId}] [ABORT HANDLER] Processing ABORT - gate stopped at ${currentDoorLevel}cm`);

    // Update gate state immediately
    flow.set(ctxPrefix + "_SENSOR_DOOR_LEVEL", currentDoorLevel);
    flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

    // Update fully open/close status based on where gate stopped
    const fullyOpen = currentDoorLevel >= gateHeight ? 1 : 0;
    const fullyClose = currentDoorLevel <= tolerance ? 1 : 0;
    flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
    flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

    // Reset MODE back to NORMAL for next command
    flow.set(ctxPrefix + "_MODE", 'NORMAL');

    // Trigger data_stream with current partial position
    triggerDataStreamPublish(
        msg.payload.stationCode,
        msg.payload.serial,
        msg.payload.measurement,
        1000,  // 1 second delay
        executionId
    );

    // Send ABORT after data_stream
    setTimeout(() => {
        sendAck('ABORT', 0, executionId);
        if (DEBUG) node.warn(`[${executionId}] [ABORT HANDLER] Sent ABORT status`);
    }, currentDelay + 2000); // After all pending timers + 2 seconds

    return null;
}

// ===== FINAL STATUS (After ACKNOWLEDGE loop completes successfully) =====

const finalSuccessTimerId = setTimeout(() => {
    // Check if execution was interrupted during ACKNOWLEDGE loop
    if (wasInterrupted) {
        if (DEBUG) {
            node.warn(`[${executionId}] Execution was interrupted - skipping SUCCESS`);
        }
        return; // Don't send SUCCESS if interrupted
    }

    // NORMAL mode - SUCCESS
    // Gate has reached target position, set status to stopped
    flow.set(ctxPrefix + "_STATUS_GATE_ON", 0);

    // Update fully open/close status based on final door position
    const finalDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL");
    const fullyOpen = finalDoorLevel >= gateHeight ? 1 : 0;
    const fullyClose = finalDoorLevel <= tolerance ? 1 : 0;
    flow.set(ctxPrefix + "_STATUS_FULLY_OPEN", fullyOpen);
    flow.set(ctxPrefix + "_STATUS_FULLY_CLOSE", fullyClose);

    if (DEBUG) {
        node.warn(`[${executionId}] ACKNOWLEDGE loop completed successfully`);
        node.warn(`[${executionId}] Final door level: ${finalDoorLevel}cm`);
        node.warn(`[${executionId}] Updated ${ctxPrefix}_STATUS_GATE_ON = 0 (stopped at target)`);
        node.warn(`[${executionId}] Updated ${ctxPrefix}_STATUS_FULLY_OPEN = ${fullyOpen}`);
        node.warn(`[${executionId}] Updated ${ctxPrefix}_STATUS_FULLY_CLOSE = ${fullyClose}`);
    }

    // Trigger data_stream with final door position (gate at target)
    triggerDataStreamPublish(
        msg.payload.stationCode,
        msg.payload.serial,
        msg.payload.measurement,
        1000,  // 1 second delay
        executionId
    );

    // Send SUCCESS after data_stream
    setTimeout(() => {
        sendAck('SUCCESS', 0, executionId);
        if (DEBUG) {
            node.warn(`[${executionId}] Final status: SUCCESS`);
            node.warn(`[${executionId}] === Command Processing Complete ===\n`);
        }
    }, 2000); // 2 seconds (1s after data_stream)

}, currentDelay + 3000);

// Store final SUCCESS timer ID for potential cleanup
scheduledTimers.push(finalSuccessTimerId);

return null;
