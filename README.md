# Node-RED Water Management Simulator

**Version:** 4.2.0
**Last Updated:** October 27, 2025
**Maintainer:** Development Team
**Timezone:** GMT+7 (Asia/Bangkok)

A sophisticated water management system simulator that models real-world water infrastructure including gates, pumps, water levels, and rainfall. This simulator generates realistic, physics-based sensor data for testing and development without requiring physical hardware.

## Overview

This project simulates IoT water management devices (water pumps, water gates, sensors) for testing MQTT-based command and telemetry systems. It provides realistic, physics-based simulation with configurable behavior patterns.

### What This Project Does

- **Simulates water management devices** - Gates, pumps, mobile pumps, and sensors
- **Generates physics-based sensor data** - Water levels, flow rates, rainfall with realistic variations
- **Publishes data via MQTT** - To multiple broker clusters for integration testing
- **Handles device commands** - Control devices and receive realistic acknowledgments
- **Supports multiple testing scenarios** - NORMAL, INTERRUPT, TIMEOUT, ERROR, and DISCARDED modes

### Use Cases

- Testing water management control systems without physical hardware
- Developing IoT platforms and MQTT-based applications
- Training and demonstrations
- Algorithm validation and stress testing
- Integration testing for production systems

## Architecture

- **Node-RED Flow**: Receives commands via MQTT, simulates device behavior with realistic timing, publishes telemetry
- **MQTT Broker**: `dev.rpro.digitalsmart.city:1883` (development environment)
- **Web UI**: Laravel-based management interface for configuration (port 8001)
- **Database**: SQLite for station/device configuration management
- **Function Files**: Modular JavaScript files for each simulation component

## Project Structure

```
nodered-simulator/
├── functions/                      # NodeRED function node code
│   ├── command-water-pump.js      # Water pump command handler (v4.0)
│   ├── command-water-gate.js      # Water gate command handler (v3.0)
│   └── *.js                       # Other function nodes
├── web-ui/                        # Laravel web interface
├── managed_config.json            # Station/device configuration
├── simulator_flow.json            # NodeRED flow definition
├── settings.js                    # NodeRED settings
├── update_flow.py                 # Script to update WATER_PUMP
├── update_both_flows.py           # Script to update both commands
├── CHANGELOG.md                   # Detailed change history
└── README.md                      # This file
```

## Quick Start

### 1. Start NodeRED

```bash
cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator
node-red --userDir .
```

NodeRED UI available at: http://127.0.0.1:1880/

### 2. Start Web UI (Optional)

```bash
cd web-ui
php artisan serve --port=8001
```

Web UI available at: http://127.0.0.1:8001/

### 3. Send Test Command

Via Web UI or directly via MQTT:

```bash
mosquitto_pub -h dev.rpro.digitalsmart.city -p 1883 \
  -t "command/station999/water_pump" \
  -m '{"id":"test123","status":"CREATED","serial":"STATION999-001-WATERPUMP","stationCode":"STATION999","measurement":"WATER_PUMP","switch_on":1,"timestamp":1234567890}'
```

## Command Flow Behavior

### Water Pump Commands

**Modes:**
- `NORMAL` - Standard operation with SUCCESS/ERROR
- `INTERRUPT1` - Early abort before INITIATED
- `INTERRUPT2` - Late abort after INITIATED
- `TIMEOUT` - Timeout after INITIATED
- `DISCARDED` - Command discarded immediately

**Timing (3-second intervals):**
1. **Phase 1**: 1-3 KEEPALIVE messages (0s, 3s, 6s)
2. **INITIATED**: After Phase 1 + 3s
3. **Phase 2**: 1-3 KEEPALIVE messages (every 3s)
4. **data_stream**: Phase2End + 1s
5. **Final Status**: Phase2End + 3s (SUCCESS/ERROR/INTERRUPT/TIMEOUT)

**Example Timeline (2 KEEPALIVEs per phase):**
```
t=0s    : Command received
t=0s    : KEEPALIVE (Phase 1, #1)
t=3s    : KEEPALIVE (Phase 1, #2)
t=9s    : INITIATED
t=9s    : KEEPALIVE (Phase 2, #1)
t=12s   : KEEPALIVE (Phase 2, #2)
t=16s   : data_stream published
t=18s   : SUCCESS/ERROR
```

## Configuration

### Station Configuration

Stations and devices are configured in `managed_config.json`:

```json
{
  "stations": {
    "station999": {
      "id": 2,
      "station_id": "station999",
      "station_name": "Test Station 999",
      "simulate_mode": 1,
      "devices": [
        {
          "id": 8,
          "commu_id": "001-WATERPUMP",
          "template": "water_pump_v1",
          "offline_sensors": []
        }
      ]
    }
  }
}
```

### Flow Context Variables

Each device has context variables to control behavior:

- `prev_{SERIAL}_MODE` - Execution mode (NORMAL, INTERRUPT1, etc.)
- `prev_{SERIAL}_ERROR` - Error flag (0 or 1)
- `prev_{SERIAL}_STATUS_PUMP_ON` - Current pump state

Example:
- `prev_STATION999-001-WATERPUMP_MODE = "DISCARDED"`
- `prev_STATION999-001-WATERPUMP_ERROR = 0`

## Debugging

### Debug Field

All messages include `_debug_execution_id` for tracking:

```json
{
  "id": "cmd123",
  "status_command": "SUCCESS",
  "serial": "STATION999-001-WATERPUMP",
  "_debug_execution_id": "cmd123_1234567890"
}
```

**If messages are missing this field**, they're coming from a different NodeRED instance!

### Common Issues

#### Ghost Messages (INITIATED/SUCCESS without _debug_execution_id)

**Symptom:** Messages appear without debug ID, often 10-20 seconds after command

**Cause:** Multiple NodeRED instances listening to same MQTT broker

**Solution:**
1. Check for other NodeRED instances: `ps aux | grep node-red`
2. Disable production flows during development
3. Use station filtering in production code

#### setTimeout Timers Not Clearing

**Symptom:** Messages continue appearing after flow redeploy

**Cause:** setTimeout timers persist in Node.js event loop

**Solution:**
1. Completely restart NodeRED process
2. Or wait for all timers to expire (~30 seconds)

## Development Workflow

### Updating Function Code

1. Edit function files in `functions/` directory
2. Run update script:

```bash
# Update WATER_PUMP only
python3 update_flow.py

# Update both WATER_PUMP and WATER_GATE
python3 update_both_flows.py
```

3. Reload NodeRED flows:

```bash
curl -X POST http://127.0.0.1:1880/flows \
  -H "Content-Type: application/json" \
  -H "Node-RED-Deployment-Type: reload"
```

### Testing Modes

Test each mode by setting flow context:

```javascript
// In NodeRED debug console
flow.set("prev_STATION999-001-WATERPUMP_MODE", "DISCARDED");
flow.set("prev_STATION999-001-WATERPUMP_ERROR", 0);
```

Then send a command and observe the behavior.

## Production Recommendations

### 1. Station Filtering

Add filtering to prevent processing commands for other stations:

```javascript
const assignedStations = ['STATION001', 'STATION002'];
if (!assignedStations.includes(msg.payload.stationCode.toUpperCase())) {
    return null;
}
```

### 2. Separate MQTT Brokers

Use different brokers for dev/prod:
- Development: `dev.rpro.digitalsmart.city`
- Production: `prod.rpro.digitalsmart.city`

### 3. Proper Error Handling

Always return null after handling modes:

```javascript
if (mode === 'DISCARDED') {
    sendAck('DISCARDED', executionId);
    return null; // IMPORTANT!
}
```

### 4. Monitoring

- Track execution IDs in logs
- Monitor for duplicate message processing
- Alert on messages without debug IDs

## Troubleshooting

### Check Running NodeRED Instances

```bash
ps aux | grep node-red
lsof -i :1880
```

### View NodeRED Logs

```bash
tail -f /tmp/nodered-clean.log
```

### Check MQTT Messages

Use MQTT Explorer or mosquitto_sub:

```bash
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "#" -v
```

### Kill All NodeRED Processes

```bash
killall -9 node
```

## Git Workflow

### Initial Setup (Already Complete)

```bash
git init
git config user.name "Your Name"
git config user.email "your.email@example.com"
git remote add origin https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator
```

### Making Changes

1. **Make your changes** to function files or configuration
2. **Test locally** with Node-RED
3. **Check status**:
   ```bash
   git status
   git diff
   ```
4. **Stage and commit**:
   ```bash
   git add <files>
   git commit -m "Description of changes"
   ```
5. **Tag releases** (follow semantic versioning):
   ```bash
   git tag -a vX.Y.Z -m "Release vX.Y.Z: Description"
   ```
6. **Push to GitLab**:
   ```bash
   git push origin main
   git push origin vX.Y.Z
   ```

### Versioning Scheme

This project uses [Semantic Versioning](https://semver.org/):
- **vA.B.C** format
- **C** (Patch): Bug fixes, increment C (e.g., v4.2.0 → v4.2.1)
- **B** (Minor): New features, backward compatible (e.g., v4.2.5 → v4.3.0)
- **A** (Major): Breaking changes (e.g., v4.9.3 → v5.0.0)

## Version History

See [CHANGELOG.md](CHANGELOG.md) for detailed version history and release notes.

**Current Version:** v4.2.0 (2025-10-27)

**Component Versions:**
- Command WATER_PUMP: v4.2-STREAM-BEFORE-ACK-2025-10-27
- Command WATER_GATE: v3.0-NO-SETTIMEOUT-2024-10-24
- Command TRASH_SCREEN: (stub)
- Command TRASH_CONVEYOR: (stub)

## Additional Documentation

- **[01-README.md](01-README.md)** - Comprehensive project documentation with detailed features
- **[CHANGELOG.md](CHANGELOG.md)** - Complete version history and release notes
- **[Web UI Guide](web-ui/)** - Laravel web interface documentation

## License

Internal development tool - Not for public distribution

## Contributors

- Development Team @ Digital Smart City
- Assisted by Claude (Anthropic)

---

**Repository:** https://git.rpro.digitalsmart.city/grandline/rpro/simulator/nodered-simulator

**Last Updated:** 2025-10-27
