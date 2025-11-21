/**
 * Function: Command Registry Cleanup
 * Purpose: Remove expired commands from registry (older than 7 days)
 * Node ID: fae20ec92f6ee980
 * Group: 286ccbc7b3e57d5b
 * Version: 1.0-TTL-CLEANUP-2025-11-13
 *
 * This function should be triggered periodically (e.g., daily via inject node)
 * to clean up old completed commands from the registry.
 */

const DEBUG = true;

// Get cleanup function from global context
const cleanupExpiredCommands = global.get("cmd_cleanupExpiredCommands");

if (cleanupExpiredCommands) {
    const result = cleanupExpiredCommands(flow, node);

    if (DEBUG) {
        node.warn(`========================================`);
        node.warn(`=== Command Registry Cleanup ===`);
        node.warn(`Cleaned: ${result.cleaned} expired commands`);
        node.warn(`In-Progress: ${result.inProgress} commands`);
        node.warn(`Completed (kept): ${result.completed} commands`);
        node.warn(`Devices: ${result.devicesCount} total`);
        node.warn(`========================================`);
    }

    // Return stats for monitoring/debugging
    return {
        payload: {
            cleaned: result.cleaned,
            inProgress: result.inProgress,
            completed: result.completed,
            devicesCount: result.devicesCount,
            timestamp: Date.now()
        }
    };
} else {
    node.error("cmd_cleanupExpiredCommands function not found - " +
               "ensure command-registry-helper node runs first during flow initialization");
    return null;
}
