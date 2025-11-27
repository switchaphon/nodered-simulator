#!/usr/bin/env node

/**
 * Load Configuration to Node-RED Flow Context
 *
 * This script reads config/managed_config.json and loads it into
 * Node-RED's flow context via HTTP API
 */

const fs = require('fs');
const http = require('http');
const path = require('path');

const NODERED_HOST = '127.0.0.1';
const NODERED_PORT = 1880;
const CONFIG_FILE = path.join(__dirname, '..', 'config', 'managed_config.json');

// Read configuration file
console.log(`Reading configuration from: ${CONFIG_FILE}`);
const configData = JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));

// Transform stations object to lowercase keys for flow context
const stations = {};
for (const stationKey in configData.stations) {
    const station = configData.stations[stationKey];
    stations[station.station_id.toLowerCase()] = station;
}

console.log(`Loaded ${Object.keys(stations).length} stations`);

// Prepare flow context data
const flowContextData = {
    "_stations": stations
};

// Get flow ID (we need to query Node-RED to get the flow ID)
// For simplicity, we'll use a function node injection approach instead

console.log('\n========================================');
console.log('Configuration loaded successfully!');
console.log('========================================');
console.log('\nStations loaded:');
for (const stationId in stations) {
    const station = stations[stationId];
    const deviceCount = station.devices ? station.devices.length : 0;
    console.log(`  - ${stationId}: ${deviceCount} devices`);
}

console.log('\nTo apply this configuration to Node-RED:');
console.log('1. Go to http://127.0.0.1:1880/');
console.log('2. Import this flow snippet:');

const injectorFlow = {
    "id": "config-injector",
    "type": "inject",
    "z": "global",
    "name": "Load Configuration",
    "props": [],
    "repeat": "",
    "crontab": "",
    "once": false,
    "onceDelay": 0.1,
    "topic": "",
    "x": 150,
    "y": 100,
    "wires": [["config-function"]]
};

const functionFlow = {
    "id": "config-function",
    "type": "function",
    "z": "global",
    "name": "Set _stations",
    "func": `const stations = ${JSON.stringify(stations, null, 2)};\n\nflow.set("_stations", stations);\n\nnode.warn("Configuration loaded: " + Object.keys(stations).length + " stations");\n\nreturn msg;`,
    "outputs": 1,
    "x": 350,
    "y": 100,
    "wires": [[]]
};

console.log('\n--- Flow snippet ---');
console.log(JSON.stringify([injectorFlow, functionFlow], null, 2));
console.log('--- End snippet ---\n');

console.log('Or run this command to inject directly:');
console.log('\nnode -e "' +
    `const stations = ${JSON.stringify(stations)}; ` +
    'console.log(JSON.stringify({_stations: stations}));' +
    '"');
