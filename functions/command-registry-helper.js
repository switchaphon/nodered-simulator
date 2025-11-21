/**
 * Function: Command Registry Helper
 * Purpose: Shared command registry functions for duplicate prevention
 * Node ID: a576d44e5de621e4
 * Group: 286ccbc7b3e57d5b
 * Version: 1.1-TTL-PERSISTENT-2025-11-13
 */

const DEBUG = true;
const COMMAND_REGISTRY_TTL = 7 * 24 * 60 * 60 * 1000; // 7 days in milliseconds

// ===== REGISTER SHARED COMMAND REGISTRY FUNCTIONS =====

/**
 * Check if a command was already processed (in-progress OR completed)
 *
 * This function prevents two scenarios:
 * 1. Concurrent duplicates: Same command sent twice while first is still processing
 * 2. MQTT retained messages: Old commands re-delivered after NodeRED restart
 *
 * @param {Object} flow - Node-RED flow context
 * @param {Object} node - Node-RED node object
 * @param {string} commandId - Command ID from msg.payload.id (UUID)
 * @param {string} serial - Device serial number from msg.payload.serial
 * @returns {boolean} - true if command was already processed (should be ignored), false if new
 */
global.set("cmd_isCommandProcessed", function(flow, node, commandId, serial) {
    const registry = flow.get('_command_registry') || {};
    const exists = registry[serial] && registry[serial][commandId];

    if (exists && DEBUG) {
        const entry = registry[serial][commandId];

        if (entry.completedTime) {
            // Command already completed
            const age = Date.now() - entry.completedTime;
            const ageHours = Math.round(age / (60 * 60 * 1000) * 10) / 10;
            node.warn(`[DUPLICATE IGNORED] Command ${commandId} for ${serial} ` +
                     `already completed with ${entry.finalStatus} ` +
                     `${ageHours} hours ago`);
        } else {
            // Command still in progress
            const age = Date.now() - entry.startTime;
            node.warn(`[DUPLICATE IGNORED] Command ${commandId} for ${serial} ` +
                     `still in progress (age: ${Math.round(age/1000)}s)`);
        }
    }

    return exists;
});

/**
 * Add a command to the registry (mark as in-progress)
 *
 * @param {Object} flow - Node-RED flow context
 * @param {Object} node - Node-RED node object
 * @param {string} commandId - Command ID from msg.payload.id (UUID)
 * @param {string} serial - Device serial number from msg.payload.serial
 * @param {string} execId - Execution ID (commandId_timestamp)
 */
global.set("cmd_addCommandRegistry", function(flow, node, commandId, serial, execId) {
    const registry = flow.get('_command_registry') || {};

    // Initialize device entry if doesn't exist
    if (!registry[serial]) {
        registry[serial] = {};
    }

    // Add command to registry
    registry[serial][commandId] = {
        executionId: execId,
        startTime: Date.now(),
        completedTime: null,  // Will be set when command completes
        finalStatus: null     // Will be set when command completes
    };

    flow.set('_command_registry', registry);

    if (DEBUG) {
        node.warn(`[REGISTER] Command ${commandId} for ${serial} (execId: ${execId})`);
    }
});

/**
 * Mark a command as completed (but keep in registry for TTL period)
 *
 * This function does NOT delete the command from registry immediately.
 * The command will be kept for 7 days to prevent re-processing of MQTT retained messages.
 * Cleanup happens via periodic cleanup function (cmd_cleanupExpiredCommands).
 *
 * @param {Object} flow - Node-RED flow context
 * @param {Object} node - Node-RED node object
 * @param {string} commandId - Command ID from msg.payload.id (UUID)
 * @param {string} serial - Device serial number from msg.payload.serial
 * @param {string} finalStatus - Final command status (SUCCESS, ERROR, TIMEOUT, etc.)
 */
global.set("cmd_completeCommandRegistry", function(flow, node, commandId, serial, finalStatus) {
    const registry = flow.get('_command_registry') || {};

    if (registry[serial] && registry[serial][commandId]) {
        const duration = Date.now() - registry[serial][commandId].startTime;

        // Mark as completed (don't delete - keep for TTL period)
        registry[serial][commandId].completedTime = Date.now();
        registry[serial][commandId].finalStatus = finalStatus;

        flow.set('_command_registry', registry);

        if (DEBUG) {
            const ttlDays = COMMAND_REGISTRY_TTL / (24 * 60 * 60 * 1000);
            node.warn(`[COMPLETE] Command ${commandId} for ${serial} ` +
                     `finished with ${finalStatus} (duration: ${Math.round(duration/1000)}s) ` +
                     `- will be kept for ${ttlDays} days`);
        }
    }
});

/**
 * Cleanup expired commands from registry (older than TTL)
 *
 * This function should be called periodically (e.g., daily via inject node).
 * It removes only COMPLETED commands that are older than the TTL period (7 days).
 * Commands still in-progress are never cleaned up.
 *
 * @param {Object} flow - Node-RED flow context
 * @param {Object} node - Node-RED node object
 * @returns {Object} - Statistics about cleanup operation { cleaned: number, registrySize: number }
 */
global.set("cmd_cleanupExpiredCommands", function(flow, node) {
    const registry = flow.get('_command_registry') || {};
    const now = Date.now();
    let cleanedCount = 0;
    let inProgressCount = 0;
    let completedCount = 0;

    for (const serial in registry) {
        for (const commandId in registry[serial]) {
            const entry = registry[serial][commandId];

            // Count statistics
            if (entry.completedTime) {
                completedCount++;

                // Only cleanup COMPLETED commands older than TTL
                if (now - entry.completedTime > COMMAND_REGISTRY_TTL) {
                    delete registry[serial][commandId];
                    cleanedCount++;
                }
            } else {
                inProgressCount++;
            }
        }

        // Cleanup empty device entries
        if (Object.keys(registry[serial]).length === 0) {
            delete registry[serial];
        }
    }

    // Save updated registry
    flow.set('_command_registry', registry);

    // Log cleanup results
    const ttlDays = COMMAND_REGISTRY_TTL / (24 * 60 * 60 * 1000);

    if (cleanedCount > 0) {
        node.warn(`[CLEANUP] Removed ${cleanedCount} expired commands (older than ${ttlDays} days)`);
    } else if (DEBUG) {
        node.warn(`[CLEANUP] No expired commands found`);
    }

    if (DEBUG) {
        node.warn(`[CLEANUP] Registry stats: ` +
                 `${inProgressCount} in-progress, ` +
                 `${completedCount} completed (kept), ` +
                 `${Object.keys(registry).length} devices total`);
    }

    return {
        cleaned: cleanedCount,
        inProgress: inProgressCount,
        completed: completedCount,
        devicesCount: Object.keys(registry).length
    };
});

// Pass message through unchanged (this node is just for registering functions)
return msg;
