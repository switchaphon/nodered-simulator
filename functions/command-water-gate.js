/**
 * Function: Command WATER_GATE
 * Node ID: f46b1a783d51f253
 * Group: 8a87f018aeb67d26
 */

const DEBUG = false;
const CODE_VERSION = "v3.0-NO-SETTIMEOUT-2024-10-24";

function sendAck(status, execId) {
    const ack = {
        id: msg.payload.id,
        status_command: status,
        serial: msg.payload.serial,
        stationCode: msg.payload.stationCode,
        measurement: "WATER_GATE",
        timestamp: Date.now(),
        target_door_level: msg.payload.target_door_level,
        sensor_door_level: currentDoorLevel,
        status_fully_open: statusFullyOpen,
        status_fully_close: statusFullyClose,
        _debug_execution_id: execId  // Debug tracking field
    };

    const ackMsg = {
        topic: `data_ack/${msg.payload.stationCode.toLowerCase()}/${msg.payload.measurement.toLowerCase()}`,
        payload: ack
    };

    node.send(ackMsg);
    if (DEBUG) node.warn(`[${execId}] Sent ACK: ${status}`);
}

// Generate unique execution ID for tracking
const executionId = `${msg.payload.id}_${Date.now()}`;

if (DEBUG) {
    node.warn("Incoming payload: " + JSON.stringify(msg.payload, null, 2));
    node.warn(`CODE VERSION: ${CODE_VERSION}`);
    node.warn(`Execution ID: ${executionId}`);
}

// Get current flow context key
const stationPrefix = msg.payload.stationCode.toUpperCase();
const commuId = msg.payload.serial.split('-')[2];
const ctxPrefix = `prev_${msg.payload.serial}`;

if (DEBUG) {
    node.warn("Handle WATER_GATE :" + JSON.stringify({
        stationPrefix: stationPrefix,
        serial: msg.payload.serial,
        commuId: commuId,
        ctxPrefix: ctxPrefix
    }, null, 2));
}

// Get SENSOR_DOOR_LEVEL as new command flow context for simulation
const currentDoorLevel = flow.get(ctxPrefix + "_SENSOR_DOOR_LEVEL");
const statusFullyOpen = flow.get(ctxPrefix + "_STATUS_FULLY_OPEN");
const statusFullyClose = flow.get(ctxPrefix + "_STATUS_FULLY_CLOSE");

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

// === Case: DISCARDED / INTERRUPT before INITIATED === //
if (mode === 'DISCARDED' || mode === 'INTERRUPT') {
    sendAck(mode, executionId);
    if (DEBUG) node.warn(`[${executionId}] Path: ${mode} → Final status sent`);
    return null;
}

// === Send INITIATED immediately === //
sendAck("INITIATED", executionId);

// === Send final result immediately === //
if (mode === 'INTERRUPT') {
    sendAck("INTERRUPT", executionId);
    if (DEBUG) node.warn(`[${executionId}] Final status: INTERRUPT`);
} else if (mode === 'TIMEOUT') {
    sendAck("TIMEOUT", executionId);
    if (DEBUG) node.warn(`[${executionId}] Final status: TIMEOUT`);
} else {
    // NORMAL mode
    if (!hasError) {
        flow.set(ctxPrefix + "_STATUS_GATE_ON", msg.payload.target_door_level);
        sendAck("SUCCESS", executionId);
        if (DEBUG) node.warn(`[${executionId}] Final status: SUCCESS`);
    } else {
        sendAck("ERROR", executionId);
        if (DEBUG) node.warn(`[${executionId}] Final status: ERROR`);
    }
}

if (DEBUG) {
    node.warn(`[${executionId}] === Command Processing Complete ===\n`);
}

return null;