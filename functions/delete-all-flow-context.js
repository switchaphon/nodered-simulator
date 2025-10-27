/**
 * Function: Delete all Flow Context
 * Node ID: a806ca1aae35dd40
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

// Delete flow context
flow.keys().forEach(key => {
    flow.set(key, undefined);
});

// Log the clearing operation
node.log('Flow context data deleted at: ' + new Date().toISOString());

return msg;