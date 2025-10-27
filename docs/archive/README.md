# Node-RED Water Management Simulator

A sophisticated water management system simulator that models real-world water infrastructure including gates, pumps, water levels, and rainfall.

## 📁 Project Structure

```
nodered/
├── simulator_flow.json          # Main Node-RED flow file (import this into Node-RED)
├── functions/                    # Extracted JavaScript function nodes
│   ├── function-mapping.json    # Mapping of files to Node IDs
│   ├── global-utilities-function.js
│   ├── simulate-water-gate.js
│   ├── simulate-water-pump.js
│   └── ... (27 function files total)
├── sync-functions.js             # Sync script (updates flow file from .js files)
├── watch.js                      # File watcher (auto-sync on changes)
├── package.json                  # NPM configuration
└── README.md                     # This file
```

## 🚀 Getting Started

### Initial Setup

1. **Install Node.js** (if not already installed)
2. **No npm dependencies required** - uses only Node.js built-in modules

### Workflow Options

You have two ways to work with the function code:

#### Option 1: Manual Sync (Recommended for occasional edits)

1. Edit any `.js` file in the `functions/` directory
2. Run the sync script to update `simulator_flow.json`:
   ```bash
   npm run sync
   ```
   or
   ```bash
   node sync-functions.js
   ```
3. Import the updated `simulator_flow.json` into Node-RED

#### Option 2: Auto-Sync (Recommended for active development)

1. Start the file watcher:
   ```bash
   npm run watch
   ```
   or
   ```bash
   node watch.js
   ```
2. Edit any `.js` file in the `functions/` directory
3. The sync happens automatically when you save!
4. Import the updated `simulator_flow.json` into Node-RED
5. Press `Ctrl+C` to stop watching

## 📝 Editing Function Code

### File Structure

Each function file includes a header comment with metadata:

```javascript
/**
 * Node ID: 2055e05ecb90a1a0
 * Node Name: Global utilities function
 * Node Type: function
 * Group: 68483932a0250467
 */

// Your JavaScript code here
msg.payload = "Hello";
return msg;
```

### Important Rules

1. **DO NOT** modify the header comment (it contains the Node ID mapping)
2. **DO NOT** rename files (the mapping depends on filenames)
3. **DO** edit the JavaScript code below the header comment
4. **DO** run sync after making changes (or use the watcher)

### Example: Editing a Function

1. Open `functions/simulate-water-gate.js`
2. Make your changes to the code
3. Save the file
4. Run `npm run sync` or let the watcher handle it
5. The changes are now in `simulator_flow.json`

## 🔧 Available Scripts

| Command | Description |
|---------|-------------|
| `npm run sync` | Manually sync all .js files → simulator_flow.json |
| `npm run watch` | Start file watcher for automatic sync on changes |

## 📚 Function Files Overview

### Core Simulation Functions

- **global-utilities-function.js** - Mathematical and helper functions for the entire flow
- **simulate-water-gate.js** - Water gate simulation with hydraulic calculations
- **simulate-water-pump.js** - Water pump simulation with performance curves
- **simulate-mobile-pump.js** - Mobile pump simulation with engine parameters
- **simulate-water-level.js** - Water level sensor simulation with position-based behavior
- **simulate-rainfall.js** - Rainfall sensor simulation with accumulation
- **simulate-water-quality.js** - Water quality sensor simulation (pH, O2, salinity, conductivity, temperature) with realistic time-based variations

### Data Processing

- **prepare-mqtt-payload-simulate.js** - Prepare MQTT message payloads for simulate mode (uses `mqtt_message_buffer_simulate`)
- **prepare-mqtt-payload-testing.js** - Prepare MQTT message payloads for testing mode (uses `mqtt_message_buffer_testing`)
- **publish-to-mqtt-server.js** - Route messages to MQTT brokers
- **calculate-water-level.js** - Calculate water level changes based on physics
- **split-stations-devices-data.js** - Split station/device data for processing

### Command & Control

- **parse-command.js** - Parse incoming MQTT commands
- **command-water-pump.js** - Handle water pump control commands
- **command-water-gate.js** - Handle water gate control commands
- **build-data-command-payload.js** - Build command acknowledgment payloads

### Configuration

- **devices-template.js** - Device template definitions
- **stations-configuration.js** - Station configuration data
- **manage-flow-context.js** - Flow context management utilities

### Testing Functions

- **testing-water-gate.js** - Test function for water gates
- **testing-water-pump.js** - Test function for water pumps
- **testing-mobile-pump.js** - Test function for mobile pumps
- **testing-rainfall.js** - Test function for rainfall sensors
- **testing-water-level.js** - Test function for water level sensors
- **testing-water-quality.js** - Test function for water quality sensors

### Utilities

- **set-null-all-flow-context.js** - Set all flow context to null
- **delete-all-flow-context.js** - Delete all flow context data

## 🎯 How the Sync Works

The sync script:

1. Reads all `.js` files from the `functions/` directory
2. Extracts the Node ID from each file's header comment
3. Finds the corresponding function node in `simulator_flow.json`
4. Updates the `func` property with the new code
5. Preserves all other node properties (position, wiring, settings, etc.)
6. Writes the updated JSON back to `simulator_flow.json`

**Important:** Only the function code (`func` property) is updated. All other node properties like position, connections, and settings remain unchanged.

## ⚠️ Important Notes

### What Gets Synced

✅ Function code (`func` property)
❌ Node position, wiring, settings (preserved from original)
❌ Node name, ID, type (immutable)

### Best Practices

1. **Always sync before importing** to Node-RED
2. **Use version control** (Git) to track changes to both `.js` files and `simulator_flow.json`
3. **Test your changes** in Node-RED after syncing
4. **Keep backups** of `simulator_flow.json` before major changes

### Troubleshooting

**Sync fails with "Node ID not found"**
- The header comment was modified or removed
- Check that the Node ID in the header matches the flow file

**Changes don't appear in Node-RED**
- Make sure you ran the sync script
- Re-import the flow file into Node-RED (or reload/restart)

**File watcher not detecting changes**
- Make sure you're editing files in the `functions/` directory
- Only `.js` files trigger the watcher (not `function-mapping.json`)

## 🔍 Important Architecture Notes

### MQTT Payload Buffer Separation

The simulator uses **two separate MQTT message buffers** to prevent data conflicts:

- **Simulate Mode** (`simulate_mode: true`) → Uses `mqtt_message_buffer_simulate`
  - Processed by `prepare-mqtt-payload-simulate.js`
  - Handles realistic physics-based simulation data

- **Testing Mode** (`simulate_mode: false`) → Uses `mqtt_message_buffer_testing`
  - Processed by `prepare-mqtt-payload-testing.js`
  - Handles simple static-value testing data

This separation ensures that both flows can run simultaneously without overwriting each other's message buffers.

## 🔄 Workflow Summary

```
┌─────────────────────┐
│  Edit .js file      │
│  (in functions/)    │
└──────────┬──────────┘
           │
           ↓
┌─────────────────────┐
│  Run sync script    │
│  (manual or auto)   │
└──────────┬──────────┘
           │
           ↓
┌─────────────────────┐
│  simulator_flow.json│
│  gets updated       │
└──────────┬──────────┘
           │
           ↓
┌─────────────────────┐
│  Import to Node-RED │
│  Test changes       │
└─────────────────────┘
```

## 🎨 Benefits of This Setup

✅ **Better IDE Support** - Syntax highlighting, linting, autocomplete
✅ **Version Control Friendly** - Easy to see changes in git diffs
✅ **Easy Debugging** - Standard JavaScript files are easier to debug
✅ **Code Reusability** - Share functions across projects
✅ **Node-RED Compatible** - Maintains full compatibility with Node-RED

## 📖 Additional Resources

- **Node-RED Documentation:** https://nodered.org/docs/
- **MQTT Protocol:** https://mqtt.org/
- **Project Repository:** (Add your Git repo URL here)

## 👤 Author

**SWP** - Water Management Simulator Developer

---

**Last Updated:** October 9, 2025
