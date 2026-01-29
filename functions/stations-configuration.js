/**
 * Node ID: 44d26d0dbda7c4ab
 * Node Name: Stations Configuration
 * Node Type: function
 * Group: 69bce6bf58a8a979
 */

/**
 * Node-RED Function Node: Initialize Stations (Hybrid Architecture)
 * ------------------------------------------------------------------
 * Purpose:
 *   Load station configurations using a hybrid approach:
 *   - File-based config from persistent volume (user-managed data)
 *   - Hardcoded seed data as fallback for "Day 0" fresh deployments
 *
 *   This separates USER DATA from DEVELOPER LOGIC, allowing:
 *   - Users to manage stations via Web UI (persisted in volume)
 *   - Developers to update simulation code without wiping user data
 *   - Fresh deployments to start with working seed data
 *
 * Priority Order:
 *   1. /shared-data/managed_config.json       (K8s/Docker persistent volume)
 *   2. /data/config/managed_config.json       (Alternative mount path)
 *   3. /data/config/managed_config.default.json (Bundled default file)
 *
 * Scenario Handling:
 *   - Fresh Deploy (empty volume): Uses bundled default config file
 *   - User CRUD via Web UI:        Uses file from persistent volume
 *   - Developer code update:        Volume persists, user data survives
 *
 * Format (in managed_config.json):
 *   {
 *     "stations": {
 *       "<STATION_ID>": {
 *         "devices": [...],
 *         "mqtt_targets": [...],
 *         ...
 *       }
 *     }
 *   }
 */

// Configuration paths (in order of priority)
const CONFIG_PATHS = [
    '/shared-data/managed_config.json',           // Docker shared volume (K8s/Docker persistent)
    '/data/config/managed_config.json',           // Alternative mount path
    'config/managed_config.json',                 // Local project path (run from project root)
    '/data/config/managed_config.default.json'    // Bundled default file (Day 0 fallback)
];

/**
 * Attempt to read and parse config file
 * @param {string} filePath - Path to config file
 * @returns {object|null} - Parsed config or null if failed
 */
function tryLoadConfig(filePath) {
    try {
        const fs = global.get('fs');
        if (!fs) {
            node.warn('[Stations Config] fs module not available - check settings.js functionGlobalContext');
            return null;
        }
        if (fs.existsSync(filePath)) {
            const content = fs.readFileSync(filePath, 'utf8');
            const config = JSON.parse(content);
            node.warn(`[Stations Config] Loaded from: ${filePath}`);
            return config;
        }
    } catch (err) {
        node.warn(`[Stations Config] Failed to load ${filePath}: ${err.message}`);
    }
    return null;
}

/**
 * Load stations from managed_config.json
 * @returns {object} - Stations configuration
 */
function loadStations() {
    // Try each config path in order
    for (const configPath of CONFIG_PATHS) {
        const config = tryLoadConfig(configPath);
        if (config && config.stations) {
            // Add updated_at timestamp to each station
            const stations = config.stations;
            for (const stationId in stations) {
                if (!stations[stationId].updated_at) {
                    stations[stationId].updated_at = Date.now();
                }
            }
            return stations;
        }
    }
    
    // No config found at any path
    node.warn('[Stations Config] No config file found at any path - starting with empty stations');
    return {};
}

// Load stations from file
const stations = loadStations();

// Clear old station configuration
flow.set("_stations", undefined);

// Update new station configuration
flow.set("_stations", stations);

// Log summary
const stationCount = Object.keys(stations).length;
node.warn(`[Stations Config] Loaded ${stationCount} station(s)`);

return msg;
