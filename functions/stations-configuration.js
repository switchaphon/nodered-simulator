/**
 * Node ID: 44d26d0dbda7c4ab
 * Node Name: Stations Configuration
 * Node Type: function
 * Group: 69bce6bf58a8a979
 */

/**
 * Node-RED Function Node: Initialize Stations (Runtime Config Loading)
 * ---------------------------------------------------------------------
 * Purpose:
 *   Load station configurations from the shared volume at runtime.
 *   This separates USER DATA from DEVELOPER LOGIC, allowing:
 *   - Users to manage stations via Web UI
 *   - Developers to update simulation code without wiping data
 *
 * Configuration Source:
 *   1. Primary: /shared-data/managed_config.json (Docker volume)
 *   2. Fallback: /data/config/managed_config.json (local path)
 *   3. Default: Empty stations object if no config found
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
    '/shared-data/managed_config.json',      // Docker shared volume
    '/data/config/managed_config.json',      // Alternative mount
    'config/managed_config.json'             // Local development
];

// Default fallback stations (empty for fresh deployments)
const DEFAULT_STATIONS = {};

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
    
    // No config found, use default
    node.warn('[Stations Config] No config file found, using default empty stations');
    return DEFAULT_STATIONS;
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
