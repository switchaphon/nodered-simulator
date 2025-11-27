#!/bin/bash

# Inject Configuration into Node-RED Flow Context
# This script loads config/managed_config.json into Node-RED's _stations variable

CONFIG_FILE="config/managed_config.json"
NODERED_API="http://127.0.0.1:1880"

echo "Loading configuration from $CONFIG_FILE..."

# Extract stations and transform to lowercase keys
STATIONS_JSON=$(node -e "
const fs = require('fs');
const config = JSON.parse(fs.readFileSync('$CONFIG_FILE', 'utf8'));
const stations = {};
for (const key in config.stations) {
    const station = config.stations[key];
    stations[station.station_id.toLowerCase()] = station;
}
console.log(JSON.stringify(stations));
")

echo "Stations loaded: $(echo "$STATIONS_JSON" | node -e "const stdin=require('fs').readFileSync(0,'utf-8'); console.log(Object.keys(JSON.parse(stdin)).length)")"

# For now, we'll use a workaround: create a simple Node.js script that uses Node-RED's context API
# This requires accessing Node-RED's running instance

echo ""
echo "To manually load configuration into Node-RED:"
echo "1. Go to http://127.0.0.1:1880/"
echo "2. Create a function node with this code:"
echo ""
echo "=========================================="
cat <<'EOF'
const fs = require('fs');
const config = JSON.parse(fs.readFileSync('/Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/config/managed_config.json', 'utf8'));

const stations = {};
for (const key in config.stations) {
    const station = config.stations[key];
    stations[station.station_id.toLowerCase()] = station;
}

flow.set("_stations", stations);

node.warn("✓ Configuration loaded: " + Object.keys(stations).length + " stations");

return msg;
EOF
echo "=========================================="
echo ""
echo "3. Connect an inject node to it and click inject"
echo ""
echo "Or use the Node-RED UI console to execute:"
echo ""
echo "flow.set('_stations', $(echo $STATIONS_JSON | head -c 100)...)"
