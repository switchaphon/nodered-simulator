/**
 * Function: Manage: flow context
 * Node ID: 1c23ae97a2bf7785
 * Group: de9c0cb8d22c546b
 */

const stationCodes = Array.isArray(msg.reset_stations) ? msg.reset_stations : [msg.reset_stations];
const commuIds = msg.reset_commu_id ? (Array.isArray(msg.reset_commu_id) ? msg.reset_commu_id : [msg.reset_commu_id]) : [];
const sensorKeys = msg.reset_sensors ? (Array.isArray(msg.reset_sensors) ? msg.reset_sensors : [msg.reset_sensors]) : [];
const action = msg.action

// node.warn("stationCodes: " + JSON.stringify(stationCodes));
// node.warn("commuIds: " + JSON.stringify(commuIds));
// node.warn("sensorKeys: " + JSON.stringify(sensorKeys));
// node.warn("action: " + JSON.stringify(action));


const flowKeys = flow.keys();
let matchedKeys = [];

stationCodes.forEach(stationCode => {
    if (!stationCode) return;

    // Case 1: stationCode only
    // if (commuIds.length === 0 && sensorKeys.length === 0) {
    //     const keys = flowKeys.filter(k => k.startsWith(`prev_${stationCode}-`));
    //     matchedKeys.push(...keys);
    //     node.warn("Case 1: stationCode only" + keys);
    // }

    //Convert stationCode to UpperCase
    stationCode = stationCode.toUpperCase();

    // Case 1: stationCode only
    if (commuIds.length === 0 && sensorKeys.length === 0) {
        node.warn("Case 1: stationCode only: ");
        // Use RegExp to find exact word stationCode (surrounded by non-word char such as -, _, /, or end of line)
        // const regex = new RegExp(`(^|\\W)${stationCode}(\\W|$)`);
        const regex = new RegExp(`(^|[^a-zA-Z0-9])${stationCode}([^a-zA-Z0-9]|$)`);
        const keys = flowKeys.filter(k => regex.test(k));
        matchedKeys.push(...keys);
    }

    // Case 2: stationCode + commuIds only
    else if (commuIds.length > 0 && sensorKeys.length === 0) {
        // node.warn("Case 2: stationCode + commuIds only");
        commuIds.forEach(commuId => {
            // node.warn(`prev_${stationCode}-${commuId}_`);
            const keys = flowKeys.filter(k => k.startsWith(`prev_${stationCode}-${commuId}_`));
            matchedKeys.push(...keys);
        });
    }

    // Case 3: stationCode + commuIds + sensorKeys
    else if (commuIds.length > 0 && sensorKeys.length > 0) {
        // node.warn("Case 3: stationCode + commuIds + sensorKeys");
        commuIds.forEach(commuId => {
            sensorKeys.forEach(sensorKey => {
                const exactKey = `prev_${stationCode}-${commuId}_${sensorKey}`;
                const prefixKey = `prev_${stationCode}-${commuId}_${sensorKey}_`;
                const keys = flowKeys.filter(k => k === exactKey || k.startsWith(prefixKey));
                matchedKeys.push(...keys);
                // node.warn("exactKey: " + exactKey);
                // node.warn("prefixKey: " + prefixKey);
                // node.warn("keys: " + keys);
            });
        });
    }
});
// node.warn("matchedKeys: " + JSON.stringify(matchedKeys, null, 2));

// Delete or set null
matchedKeys.forEach(key => {
    if (action === "delete") {
        flow.set(key, undefined);
    } else if (action === "set_null") {
        flow.set(key, null);
    } else if (action === "reset_error") {
        node.warn("reset_error:" + key);
        flow.set(key, 0);
    }
});

// Debug
node.warn({
    clearedKeys: matchedKeys,
    action,
    total: matchedKeys.length
});

// Log the clearing operation
node.log('Flow context data deleted at: ' + new Date().toISOString());

return msg;