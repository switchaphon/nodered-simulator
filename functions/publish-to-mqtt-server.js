/**
 * Function: Publish to MQTT Server
 * Node ID: 8b9802c687ad1912
 * Group: 94692f37c89a5386
 */

/**
 * Node-RED Function Node: Route to MQTT
 * -------------------------------------
 * This node routes simulated MQTT messages to the correct MQTT broker outputs.
 * - Splits messages by MQTT target (e.g., dev-cluster, test-cluster).
 * - Outputs two arrays: one for each broker, to be sent to their respective MQTT out nodes.
 */

const DEBUG = false;

if (DEBUG) {
    node.warn("Incoming msg: " + JSON.stringify(msg, null, 2));
}

const stations = flow.get("_stations");
const messagesByBroker = {};

// ตรวจว่า msg.payload คือ Array จริง ๆ ก่อน
if (!msg.payload || !Array.isArray(msg.payload)) {
  node.error("msg.payload is not an array", msg);
  return null;
}

msg.payload.forEach(m => {
  const stationId = m.payload.station;
  const config = stations[stationId];
  if (!config || !Array.isArray(config.mqtt_targets)) return;

  config.mqtt_targets.forEach(broker => {
    messagesByBroker[broker] = messagesByBroker[broker] || [];
    messagesByBroker[broker].push({ topic: m.topic, payload: m.payload });
  });
});

//Output 1
msg.dev = messagesByBroker["dev-cluster"] || messagesByBroker["test-cluster"] || messagesByBroker["staging-cluster"] || [];

//Output 2
msg.dds = messagesByBroker["dds-cluster"] || [];

//Output 3
msg.hdy = messagesByBroker["hdy-cluster"] || [];

//Output 4
msg.rid = messagesByBroker["rid-cluster"] || [];

//Output 5
msg.swoc = messagesByBroker["swoc-cluster"] || [];


return [msg.dev, msg.dds, msg.hdy, msg.rid, msg.swoc];