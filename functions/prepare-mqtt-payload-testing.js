/**
 * Function: Prepare MQTT Payload
 * Node ID: 3f8c4247c66f8e1f
 * Group: 94692f37c89a5386
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming msg: " + JSON.stringify(msg.payload));
}

// Collect and send the batch together (Testing mode buffer)
let buffer = flow.get("mqtt_message_buffer_testing") || [];

if (msg.payload && msg.topic && msg.mqtt_target) {
    buffer.push(msg);
}

flow.set("mqtt_message_buffer_testing", []);
return { payload: buffer };