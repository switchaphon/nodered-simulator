/**
 * Node ID: a904a0069038d3b3
 * Node Name: Parse Command
 * Node Type: function
 * Group: 6bedb079097c8b0b
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming command: " + JSON.stringify({topic: msg.topic, payload: msg.payload}, null, 2));
}

// Extract topic components
const parts = msg.topic.split("/");
msg.stationCode = parts[1];
msg.measurement = parts[2];

msg.commands = msg.payload;
return msg;