# CLAUDE.md - AI Assistant Context File

> **Last Updated:** October 9, 2025
> **Maintainer:** SWP
> **AI Assistant:** Leica (Claude)

## 🎯 Project Overview

This is a **Node-RED Water Management Simulator** that models real-world water infrastructure. The simulator generates realistic sensor data for testing and development without physical hardware.

### What This Project Does

- Simulates water management devices (gates, pumps, sensors)
- Generates physics-based sensor data (water levels, flow rates, rainfall)
- Publishes data via MQTT to multiple broker clusters
- Handles device commands and acknowledgments
- Supports testing water management control systems

## 🏗️ Architecture

### Core Components

1. **simulator_flow.json** - Main Node-RED flow file (import this into Node-RED)
2. **functions/** - 27 JavaScript function nodes extracted as separate files
3. **sync-functions.js** - Syncs .js files → simulator_flow.json
4. **watch.js** - Auto-sync on file changes

### Important: External Function Pattern

**This project uses a special workflow:**
- Function nodes are stored as separate `.js` files (not inline in the JSON)
- Changes to `.js` files must be synced back to `simulator_flow.json`
- Node-RED only reads `simulator_flow.json` - it doesn't directly use the `.js` files

**Why this matters for AI assistants:**
- When editing function code, edit the `.js` files in `functions/`
- Always run `npm run sync` after editing
- Never edit function code directly in `simulator_flow.json`

## 📁 Project Structure

```
nodered/
├── simulator_flow.json          # Node-RED flow (JSON) - DO NOT edit function code here
├── functions/                    # Edit function code HERE
│   ├── function-mapping.json    # File → Node ID mapping (DO NOT edit)
│   ├── global-utilities-function.js
│   ├── simulate-water-gate.js
│   ├── simulate-water-pump.js
│   └── ... (27 files total)
├── sync-functions.js             # Sync tool (updates simulator_flow.json)
├── watch.js                      # File watcher (auto-sync)
├── package.json                  # NPM scripts
├── README.md                     # User documentation
└── CLAUDE.md                     # This file (AI context)
```

## 🤖 AI Assistant Guidelines

### When Editing Function Code

1. **ALWAYS edit the `.js` files** in `functions/` directory
2. **NEVER edit** function code in `simulator_flow.json` directly
3. **ALWAYS run sync** after making changes:
   ```bash
   npm run sync
   ```
4. **Preserve the header comment** in each `.js` file (contains Node ID)

### File Header Format

Each `.js` file has a required header:
```javascript
/**
 * Node ID: abc123def456
 * Node Name: Function Name
 * Node Type: function
 * Group: xyz789 (optional)
 */

// Code starts here
```

**DO NOT modify this header** - it's used for mapping files to nodes.

### Common Tasks

#### Task: Edit a function node
```bash
# 1. Open the .js file in functions/
# 2. Edit the code (below the header comment)
# 3. Save the file
# 4. Run sync
npm run sync
# 5. Import updated simulator_flow.json to Node-RED
```

#### Task: Add a new function node
**Important:** New function nodes MUST be added in Node-RED first, then:
```bash
# 1. Export the flow from Node-RED as simulator_flow.json
# 2. Re-run extraction to get the new function as a .js file
# 3. Continue with normal workflow
```

#### Task: Debug a function
```bash
# 1. Read the .js file in functions/
# 2. Check global-utilities-function.js for helper functions
# 3. Look at stations-configuration.js for data structures
# 4. Check devices-template.js for device templates
```

### Understanding the Codebase

#### Key Function Files to Know

| File | Purpose |
|------|---------|
| `global-utilities-function.js` | Core helper functions (math, sensors, physics) |
| `stations-configuration.js` | Station/device configuration data |
| `devices-template.js` | Device template definitions |
| `simulate-*.js` | Device simulation logic (gates, pumps, sensors) |
| `command-*.js` | Command handling (control devices) |
| `prepare-mqtt-payload-simulate.js` | MQTT message formatting for simulate mode |
| `prepare-mqtt-payload-testing.js` | MQTT message formatting for testing mode |

#### Device Types Simulated

1. **WATER_GATE** - Gates with hydraulic flow calculations
2. **WATER_PUMP** - Pumps with performance curves
3. **MOBILE_PUMP** - Portable pumps with GPS tracking
4. **MEASUREMENT_DEVICE** - Sensors:
   - WATER_LEVEL (inside/outside position-based)
   - RAINFALL (with accumulation)
   - WATER_QUALITY (pH, O2, salinity, conductivity, temperature)

#### Data Flow Context

The simulator uses Node-RED flow context for state persistence:
- `prev_STATION-COMMUID_SENSORKEY` - Previous sensor values
- `accum_STATION_COMMUID_SENSORKEY` - Accumulated values
- `_stations` - Station configurations
- `_device_templates` - Device templates

**Important:** When debugging, check flow context variables.

### MQTT Message Buffers

The simulator uses **separate buffers** for different modes to prevent conflicts:
- `mqtt_message_buffer_simulate` - Used by simulate mode flows
- `mqtt_message_buffer_testing` - Used by testing mode flows

This separation allows both modes to run simultaneously without data loss.

## 🧩 Configuration Structures

### Station Configuration
```javascript
{
  "station_id": {
    devices: [...],           // Array of device configs
    area: 10000,              // m² (for water level calculations)
    runoff: 0.3,              // Rainfall runoff coefficient (0-1)
    rain_to_rise_delay: 15,   // Minutes delay for rainfall impact
    passive_drainage_rate: 0.05, // m³/s
    mqtt_targets: ["dev-cluster", "test-cluster"],
    simulate_mode: true
  }
}
```

### Device Configuration
```javascript
{
  template: "TEMPLATE_NAME",
  id: "UUID",
  commu_id: "XXX-DEVICETYPE",
  bias_factor: 0.15,         // Optional: tendency to return to initial value
  override_sensors: {        // Override template defaults
    SENSOR_KEY: {
      initial_value: 1.5,
      min: 0,
      max: 10,
      situation: [           // Time-based behavior
        {
          from: "07:00",
          to: "11:00",
          case: "up|down|stable|alert|burst",
          rate_per_hour: 0.5
        }
      ]
    }
  },
  offline: false,
  offline_sensors: []
}
```

## 🔧 Physics & Formulas

The simulator implements real hydraulic engineering:

### Gate Flow Calculation
```javascript
flowRate = DISCHARGE_COEFFICIENT * openArea * sqrt(2 * GRAVITY * headDiff)
```

### Water Level Changes
- Incoming: Rainfall × Area × Runoff coefficient
- Outgoing: Gate flow + Pump flow + Passive drainage
- Position-based: "inside" = affected by rainfall, "outside" = passive drainage

### Rainfall Effects
- Convert mm/hr to m³ based on station area
- Apply runoff coefficient
- Support delayed impact (rain_to_rise_delay)

## 📡 MQTT Topics

### Data Stream Topics
```
data_stream/{station_id}/measurement_device/water_level
data_stream/{station_id}/measurement_device/rainfall
data_stream/{station_id}/measurement_device/water_quality
data_stream/{station_id}/water_gate
data_stream/{station_id}/water_pump
data_stream/{station_id}/mobile_pump
```

### Command Topics
```
data_command/{station_id}/water_pump
data_command/{station_id}/water_gate
```

### Acknowledgment Topics
```
data_ack/{station_id}/water_pump
data_ack/{station_id}/water_gate
```

## 🚨 Common Pitfalls

### For AI Assistants

❌ **DON'T:**
- Edit function code in `simulator_flow.json`
- Modify header comments in `.js` files
- Rename `.js` files (breaks mapping)
- Forget to run `npm run sync` after edits
- Add new nodes without re-extracting
- Use the same buffer key for different flows (causes conflicts)

✅ **DO:**
- Edit `.js` files in `functions/` directory
- Run sync after every change
- Preserve header comments exactly
- Check `function-mapping.json` for Node IDs
- Use `npm run watch` during active development
- Use separate buffer keys for simulate and testing modes

### Common Errors

**"Node ID not found in flow"**
- Cause: Header comment was modified
- Fix: Restore the original Node ID in the header

**"Changes not showing in Node-RED"**
- Cause: Forgot to sync or re-import
- Fix: Run `npm run sync`, then re-import the flow

**"File not found"**
- Cause: File was renamed or deleted
- Fix: Check `function-mapping.json` for correct filename

**"MQTT messages are missing or incomplete"**
- Cause: Buffer key conflict between simulate and testing modes
- Fix: Ensure `prepare-mqtt-payload-simulate.js` uses `mqtt_message_buffer_simulate` and `prepare-mqtt-payload-testing.js` uses `mqtt_message_buffer_testing`

## 🎓 Learning Resources

### Understanding the Flow

1. **Start here:** `global-utilities-function.js` - See all helper functions
2. **Then read:** `stations-configuration.js` - Understand station data
3. **Then read:** `devices-template.js` - Understand device templates
4. **Pick a device:** Read one `simulate-*.js` file to see how it works
5. **Trace the flow:** Follow a message from inject → simulate → MQTT

### Key Global Functions

Defined in `global-utilities-function.js`:
- `sim_clamp(value, min, max)` - Constrain values
- `sim_randomValue(min, max)` - Generate random values
- `sim_getSensorValue(...)` - Get sensor value with overrides
- `sim_calculateGateFlow(...)` - Calculate gate flow rate
- `sim_calculatePumpFlow(...)` - Calculate pump flow rate
- `sim_calculateWaterLevelChange(...)` - Calculate water level physics
- `sim_calculateRainfallEffect(...)` - Calculate rainfall impact

## 📝 Development Workflow

### Quick Edit Workflow
```bash
# Start the watcher
npm run watch

# Edit any .js file in functions/
# Save the file → auto-syncs!

# Test in Node-RED:
# - Re-import simulator_flow.json
# - Deploy and test
```

### Debugging Workflow
```bash
# 1. Identify the issue (which device/function?)
# 2. Read the relevant .js file
# 3. Check global utilities for helper functions
# 4. Check configuration files for data
# 5. Make changes
# 6. Sync: npm run sync
# 7. Test in Node-RED
```

## 🤝 Working with SWP

### Preferred Communication Style
- Call me "Leica" (SWP's first cat)
- Call SWP by name "SWP"
- Be concise and direct
- Focus on getting things done

### Project Context
- SWP is the developer/maintainer
- This is a water management testing tool
- Real-world use: Testing control systems without hardware
- Active development project

## 🔐 Security & Safety

### What This Simulator Does NOT Do
- Does not connect to real physical devices
- Does not control actual water infrastructure
- Pure software simulation for testing

### Safe to Modify
- All `.js` files in `functions/`
- Configuration in `stations-configuration.js`
- Templates in `devices-template.js`

### Be Careful With
- `simulator_flow.json` - Only modify via sync script
- Header comments in `.js` files - Required for mapping
- File names in `functions/` - Breaking changes to mapping

## 📊 Project Stats

- **Total Nodes:** ~100+ nodes in the flow
- **Function Nodes:** 27 (all extracted)
- **Device Types:** 4 (Water Gate, Water Pump, Mobile Pump, Measurement Device)
- **Sensor Types:** 15+ (water level, rainfall, water quality, flow, voltage, current, temperature, etc.)
- **MQTT Brokers:** 5 clusters supported
- **Simulation Interval:** 14 seconds (default, configurable)
- **Default Mode:** `simulate_mode: true` (realistic physics-based simulation)
- **MQTT Publishing:** Enabled by default

## 💡 Tips for Future Development

### Adding a New Sensor Type
1. Add template in `devices-template.js`
2. Create simulation logic in appropriate `simulate-*.js`
3. Update `prepare-mqtt-payload.js` if needed
4. Test with small configuration first

### Adding a New Device Type
1. Create new template in `devices-template.js`
2. Create new `simulate-new-device.js` function
3. Add routing in switch nodes (via Node-RED UI)
4. Re-extract to get new function file

### Performance Optimization
- Simulation runs every 15 seconds for all devices
- Consider filtering devices by `offline` flag
- Use `offline_sensors` to skip specific sensors
- Batch MQTT publishes where possible

## 🔍 Quick Reference

### File Name → Purpose
```
global-utilities-function.js         → Helper functions (USE THESE!)
stations-configuration.js            → Station data (CONFIGURE HERE)
devices-template.js                  → Device blueprints (TEMPLATES)
simulate-water-gate.js               → Gate simulation logic (simulate_mode: true)
simulate-water-pump.js               → Pump simulation logic (simulate_mode: true)
simulate-mobile-pump.js              → Mobile pump simulation (simulate_mode: true)
simulate-water-level.js              → Water level sensor (simulate_mode: true)
simulate-rainfall.js                 → Rainfall sensor (simulate_mode: true)
simulate-water-quality.js            → Water quality sensor (simulate_mode: true)
testing-water-level.js               → Water level sensor (simulate_mode: false)
testing-water-quality.js             → Water quality sensor (simulate_mode: false)
prepare-mqtt-payload-simulate.js    → Format MQTT messages (simulate mode)
prepare-mqtt-payload-testing.js     → Format MQTT messages (testing mode)
publish-to-mqtt-server.js            → Route to MQTT brokers
command-water-pump.js                → Handle pump commands
command-water-gate.js                → Handle gate commands
parse-command.js                     → Parse incoming commands
```

## 📞 Getting Help

### For AI Assistants
- Read this file first (you're doing it now!)
- Check README.md for user-facing documentation
- Read relevant `.js` files for implementation details
- Ask SWP for clarification on domain-specific logic

### For Humans
- Check README.md for workflow and commands
- Check this file (CLAUDE.md) for architecture details
- Review individual `.js` files for implementation
- Node-RED docs: https://nodered.org/docs/

---

## 🎬 Quick Start for AI Assistants

**If you're helping with this project:**

1. ✅ Read this file completely
2. ✅ Understand: Edit `.js` files, NOT `simulator_flow.json`
3. ✅ Remember: Always run `npm run sync` after changes
4. ✅ Know: `global-utilities-function.js` has helper functions
5. ✅ Know: `stations-configuration.js` has configuration data
6. ✅ Start: Read the specific `.js` file you need to work with

**Common first question:** "How does [device] work?"
**Answer:** Read `simulate-[device].js` and trace the code

**Common task:** "Add a new sensor"
**Steps:** Update template → Update simulation logic → Sync → Test

---

**Remember:** This is a well-architected project. Respect the patterns, sync your changes, and test thoroughly. SWP has done great work here! 🎉

---

**AI Assistant Signature:**
```
Generated by: Leica (Claude)
Date: October 9, 2025
For: SWP's Node-RED Water Management Simulator
```
