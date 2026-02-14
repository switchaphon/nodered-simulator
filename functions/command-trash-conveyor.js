/**
 * Function: Command TRASH_CONVEYOR
 * Node ID: ebbd8d8984aeccf8
 * Group: 8a87f018aeb67d26
 */

/**
 * Command TRASH_CONVEYOR - WITH setTimeout (3 second intervals)
 * ==========================================================
 *
 * This version uses setTimeout to simulate realistic timing:
 * - KEEPALIVE sent every 3 seconds
 * - INITIATED sent after Phase 1 KEEPALIVEs
 * - Final status sent after Phase 2 KEEPALIVEs
 *
 * STATUS_CONVEYOR_ON values:
 * - 0: STOP
 * - 1: MOVING RIGHT
 * - 2: MOVING LEFT
 */

const DEBUG = false;
const CODE_VERSION = "v1.4-TIMESTAMP-FIX-2025-11-28";

/**
 * Send acknowledgment message to data_ack topic
 * @param {string} status - Status command (KEEPALIVE, INITIATED, SUCCESS, ERROR, etc.)
 * @param {number} delayMs - Delay in milliseconds before sending
 * @param {string} execId - Execution ID for tracking
 */
function sendAck(status, delayMs, execId) {
    // Factory function to create ACK object with current timestamp
    const createAck = () => ({
        id: msg.payload.id,
        status_command: status,
        serial: msg.payload.serial,
        stationCode: msg.payload.stationCode,
        measurement: "TRASH_CONVEYOR",
        timestamp: Date.now(),  // ✓ Captured at send time
        trash_conveyor_on: msg.payload.trash_conveyor_on,
        _debug_execution_id: execId  // Debug tracking field
    });

    // ===== CHECK IF FINAL STATUS =====
    const finalStatuses = [
        'SUCCESS', 'ERROR', 'ERROR1', 'ERROR2',
        'TIMEOUT', 'TIMEOUT1', 'TIMEOUT2',
        'INTERRUPT', 'INTERRUPT1', 'INTERRUPT2',
        'DISCARDED', 'STATION_NOT_FOUND', 'MACHINE_NOT_FOUND'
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
            if (DEBUG) node.warn(`[${execId}] [t+${delayMs}ms] Sent ACK: ${status}`);
        }, delayMs);
    } else {
        const ack = createAck();  // ✓ Create at send time
        const ackMsg = {
            topic: `data_ack/${msg.payload.stationCode.toLowerCase()}/${msg.payload.measurement.toLowerCase()}`,
            payload: ack
        };
        node.send([ackMsg, null]);
        if (DEBUG) node.warn(`[${execId}] [t+0ms] Sent ACK: ${status}`);
    }
}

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
    // commuId is the combination of parts [1] and [2]: "001-TRASHCONVEYOR"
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
        if (DEBUG) node.warn(`Template ${deviceConfig.template} not found`);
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

// ===== MAIN LOGIC =====

const executionId = `${msg.payload.id}_${Date.now()}`;

if (DEBUG) {
    node.warn(`\n========================================`);
    node.warn(`=== Command TRASH_CONVEYOR Received ===`);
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
            measurement: "TRASH_CONVEYOR",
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

// Register this command as in-progress
const addCommandRegistry = global.get("cmd_addCommandRegistry");
if (addCommandRegistry) {
    addCommandRegistry(flow, node, msg.payload.id, msg.payload.serial, executionId);
}

const stationPrefix = msg.payload.stationCode.toUpperCase();
const commuId = msg.payload.serial.split('-')[2];
const ctxPrefix = `prev_${msg.payload.serial}`;

// ===== STATION FILTERING (HARDCODED FOR TESTING) =====
// TODO: Remove or update this filter before production deployment
// const ALLOWED_STATIONS = ["STATION888"]; // Add your test stations here

// if (!ALLOWED_STATIONS.includes(stationPrefix)) {
//     if (DEBUG) {
//         node.warn(`[${executionId}] FILTERED: Station ${stationPrefix} not in allowed list [${ALLOWED_STATIONS.join(', ')}]`);
//         node.warn(`[${executionId}] Command ignored - no response sent`);
//     }
//     return null; // Ignore command silently (no ACK sent)
// }

if (DEBUG) node.warn(`[${executionId}] Station ${stationPrefix} is allowed - processing command`);

const mode = flow.get(`${ctxPrefix}_MODE`) || 'NORMAL';
if (DEBUG) node.warn(`[${executionId}] Locked MODE: ${mode}`);

// // ===== STATUS VALIDATION =====
// if (!msg.payload.status || msg.payload.status !== 'CREATED') {
//     if (DEBUG) node.warn(`[${executionId}] Invalid status: ${msg.payload.status} (expected: CREATED)`);
//     sendAck('WRONG_COMMAND', 0, executionId);
//     return null;
// }

// ===== DEVICE/MACHINE VALIDATION =====
// Check if device exists before processing command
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

// ===== CHECK ERROR STATUS =====
let hasError = false;
const ctxError = `${ctxPrefix}_ERROR`;
const errorValue = flow.get(ctxError) || 0;

if (errorValue === 1) {
    hasError = true;
    if (DEBUG) node.warn(`[${executionId}] Device has error: ${ctxError} = 1`);
} else {
    hasError = false;
    if (DEBUG) node.warn(`[${executionId}] Device has no error: ${ctxError} = ${errorValue}`);
}

// ===== GENERATE RANDOM KEEPALIVE COUNTS =====
const phase1Count = Math.floor(Math.random() * 3) + 1; // 1, 2, or 3
const phase2Count = Math.floor(Math.random() * 3) + 1; // 1, 2, or 3

if (DEBUG) {
    node.warn(`[${executionId}] Random KEEPALIVE counts: Phase1=${phase1Count}, Phase2=${phase2Count}`);
}

// ===== PHASE 1: SEND KEEPALIVEs (every 3 seconds) =====
for (let i = 0; i < phase1Count; i++) {
    sendAck('KEEPALIVE', i * 3000, executionId);
}

const phase1End = phase1Count * 3000;

if (DEBUG) {
    node.warn(`[${executionId}] Phase 1 ends at t+${phase1End}ms`);
}

// ===== BRANCH: SIMPLE PATHS (INTERRUPT1, TIMEOUT1, ERROR1, DISCARDED) =====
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

// ===== BRANCH: COMPLEX PATHS (NORMAL, INTERRUPT2, TIMEOUT2, ERROR2) =====
// NOTE: ERROR2 can be triggered in two ways:
// 1. Explicitly: mode === 'ERROR2' (for testing)
// 2. Implicitly: mode === 'NORMAL' && ERROR flag === 1 (real error condition)

if (DEBUG) {
    node.warn(`[${executionId}] Path: Complex (${mode}) → Phase 2`);
}

// Send INITIATED after Phase 1
sendAck('INITIATED', phase1End + 3000, executionId);

// PHASE 2: Send KEEPALIVEs (every 3 seconds)
for (let i = 0; i < phase2Count; i++) {
    sendAck('KEEPALIVE', phase1End + 3000 + (i * 3000), executionId);
}

const phase2End = phase1End + 3000 + (phase2Count * 3000);

if (DEBUG) {
    node.warn(`[${executionId}] Phase 2 ends at t+${phase2End}ms`);
}

// Send final status at phase2End + 3s
setTimeout(() => {
    if (mode === 'INTERRUPT2') {
        // For INTERRUPT2: trigger data_stream with current values, then send ACK
        triggerDataStreamPublish(
            msg.payload.stationCode,
            msg.payload.serial,
            msg.payload.measurement,
            1000,  // 1 second delay before ACK
            executionId
        );
        sendAck('INTERRUPT', 2000, executionId);  // 2 seconds delay (1s after data_stream)
        if (DEBUG) node.warn(`[${executionId}] Final status: INTERRUPT (data_stream scheduled)`);

    } else if (mode === 'TIMEOUT2') {
        // For TIMEOUT2: trigger data_stream with current values, then send ACK
        triggerDataStreamPublish(
            msg.payload.stationCode,
            msg.payload.serial,
            msg.payload.measurement,
            1000,  // 1 second delay before ACK
            executionId
        );
        sendAck('TIMEOUT', 2000, executionId);  // 2 seconds delay (1s after data_stream)
        if (DEBUG) node.warn(`[${executionId}] Final status: TIMEOUT2 (data_stream scheduled)`);

    } else if (mode === 'ERROR2') {
        // For ERROR2 (explicit mode): trigger data_stream with current values (conveyor status NOT updated), then send ACK
        // This is the same behavior as NORMAL mode with ERROR flag, but easier for testing
        triggerDataStreamPublish(
            msg.payload.stationCode,
            msg.payload.serial,
            msg.payload.measurement,
            1000,  // 1 second delay before ACK
            executionId
        );
        sendAck('ERROR', 2000, executionId);  // 2 seconds delay (1s after data_stream)
        if (DEBUG) node.warn(`[${executionId}] Final status: ERROR2 (explicit mode - conveyor status NOT updated, data_stream scheduled)`);

    } else {
        // NORMAL mode
        if (!hasError) {
            // SUCCESS: Update status FIRST, then trigger data_stream with updated values, then send ACK
            flow.set(`${ctxPrefix}_STATUS_CONVEYOR_ON`, msg.payload.trash_conveyor_on);
            if (DEBUG) {
                node.warn(`[${executionId}] Updated ${ctxPrefix}_STATUS_CONVEYOR_ON = ${msg.payload.trash_conveyor_on}`);
            }

            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay before ACK
                executionId
            );
            sendAck('SUCCESS', 2000, executionId);  // 2 seconds delay (1s after data_stream)
            if (DEBUG) {
                node.warn(`[${executionId}] Final status: SUCCESS (data_stream scheduled with updated status)`);
            }
        } else {
            // ERROR2 (implicit via ERROR flag): trigger data_stream with current values (conveyor status NOT updated), then send ACK
            // This represents a real error condition: mode=NORMAL but device has error flag set
            triggerDataStreamPublish(
                msg.payload.stationCode,
                msg.payload.serial,
                msg.payload.measurement,
                1000,  // 1 second delay before ACK
                executionId
            );
            sendAck('ERROR', 2000, executionId);  // 2 seconds delay (1s after data_stream)
            if (DEBUG) node.warn(`[${executionId}] Final status: ERROR2 (implicit via ERROR flag - conveyor status NOT updated, data_stream scheduled)`);
        }
    }
}, phase2End + 3000);

if (DEBUG) {
    node.warn(`[${executionId}] Scheduled final status at t+${phase2End + 3000}ms`);
    node.warn(`[${executionId}] === Command Processing Complete ===\n`);
}

return null;
