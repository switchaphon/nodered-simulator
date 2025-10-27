/**
 * Function: Build data_command payload
 * Node ID: 23aa79f48e703881
 * Group: c9f19205654a1b7c
 */

const DEBUG = false;

// Generate UUID (basic v4 style)
function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

const uuid = generateUUID();
const timestamp = Date.now();

let command_messages=[]

// Set `MODE` and `ERROR` for testing
flow.set('prev_STATION888-001-WATERPUMP_MODE', 'NORMAL');
flow.set('prev_STATION888-001-WATERPUMP_ERROR', 0);

//=== Command payload ===//
// WATER_PUMP
const command = {
    status: 'CREATED',
    id: uuid,
    serial: 'STATION888-001-WATERPUMP',
    stationCode: 'station888',
    measurement: 'WATER_PUMP',
    timestamp: timestamp,
    switch_on: 1
};

// WATER_GATE
// const command = {
//     id: uuid,
//     serial: "STATION888-001-WATERGATE",
//     stationCode: "station888",
//     measurement: "WATER_GATE",
//     timestamp: timestamp,
//     target_door_level: 100
// };
// === Command payload ===//

// command_messages.push({
//     topic: `data_command/${command.stationCode.toLowerCase()}/${command.measurement.toLowerCase()}`,
//     payload: command,
// });
// return command_messages;

msg.topic = `data_command/${command.stationCode.toLowerCase()}/${command.measurement.toLowerCase()}`;
msg.payload = [command];

if (DEBUG) {
    node.warn("Built command: " + JSON.stringify({topic: msg.topic, payload: msg.payload}, null, 2));
}

return msg;
