/**
 * Function: Set NULL all Flow Context
 * Node ID: 2185f059ca196101
 * Group: de9c0cb8d22c546b
 */

/**
 * Node-RED Function Node: Clear Flow Context Data
 * -------------------------------------
 * Purpose:
 *   Clear only the current flow's context data
 *   This includes:
 *   - All flow context data
 *   - All simulation-related data in the current flow
 */

// Clear flow context
flow.keys().forEach(key => {
    flow.set(key, null); //set null to key
});

// Log the clearing operation
node.log('Flow context data cleared at: ' + new Date().toISOString());

return msg;