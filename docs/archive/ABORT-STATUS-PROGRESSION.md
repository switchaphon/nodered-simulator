# Abort Command: Simplified Status Progression (v4.9)

**Date:** 2025-11-28
**Version:** v4.9 (Enhanced abort with disable_abort & DISCARDED detection)
**Status:** Implemented & Synced ✓

---

## Change Summary

Abort commands follow a simplified status progression: **INITIATED → SUCCESS/ERROR/DISCARDED**

**New in v4.9:**
- `disable_abort` configuration (template + device override)
- DISCARDED mode detection (prevents aborting already-doomed commands)
- Enhanced error_message field for debugging

This matches the pattern of simple normal commands without the full KEEPALIVE/ACKNOWLEDGE cycle.

---

## Before vs After

### Before (Immediate Response)

```
T+0ms: Abort command received
T+0ms: ✓ Sent ACK: SUCCESS (or ERROR)

Total duration: 0ms
```

**Issues:**
- Too fast, no time for MODE propagation
- Application might miss the ACK

### After (Simplified Progression)

#### Case 1: Successful Abort (Command Found)

```
T+0ms:    Abort command received
T+0ms:    ✓ Sent ACK: INITIATED
T+0ms:    Set MODE to ABORTED (signals original command to stop)
T+3000ms: ✓ Sent ACK: SUCCESS

Total duration: 3 seconds
```

#### Case 2: Failed Abort (No Command to Abort)

```
T+0ms:    Abort command received
T+0ms:    ✓ Sent ACK: INITIATED
T+3000ms: ✓ Sent ACK: ERROR (error_message: "No active command to abort")

Total duration: 3 seconds
```

#### Case 3: Abort Disabled (NEW - v4.9)

```
T+0ms:    Abort command received
T+0ms:    ✓ Sent ACK: INITIATED
         [Check: disable_abort=1 for device]
T+3000ms: ✓ Sent ACK: ERROR (error_message: "Abort is disabled for this device")

Total duration: 3 seconds

Original command: Continues normally (NOT aborted)
```

**Use Case:** Simulate water gates that don't respond to abort commands (hardware failure, safety interlock, etc.)

#### Case 4: Command Already Discarded (NEW - v4.9)

```
T+0ms:    Abort command received
T+0ms:    ✓ Sent ACK: INITIATED
         [Check: Is in-progress command in DISCARDED mode?]
T+3000ms: ✓ Sent ACK: DISCARDED

Total duration: 3 seconds

Original command: Continues with DISCARDED flow (already doomed)
```

**Meaning:** The command you're trying to abort is already being discarded, so aborting is unnecessary.

---

## Implementation Details (v4.9)

### Code Changes (command-water-gate.js)

**Location:** Lines 277-325

```javascript
// ===== ABORT COMMAND HANDLER =====
if (msg.payload.is_abort === 1) {
    // Send INITIATED immediately
    sendAck('INITIATED', 0, executionId);

    // CHECK 1: Is abort disabled for this device?
    if (isAbortDisabled) {
        node.warn(`[ABORT COMMAND] [${executionId}] Abort disabled for this device`);
        msg.payload._abort_error_message = "Abort is disabled for this device";
        sendAck('ERROR', 3000, executionId);
        return null;
    }

    // CHECK 2: Is there an in-progress command to abort?
    const registry = flow.get('_command_registry') || {};
    const serialCommands = registry[msg.payload.serial] || {};
    let inProgressCommandId = null;

    for (const cmdId in serialCommands) {
        const entry = serialCommands[cmdId];
        if (cmdId !== msg.payload.id && !entry.completedTime) {
            inProgressCommandId = cmdId;
            break;
        }
    }

    if (!inProgressCommandId) {
        node.warn(`[ABORT COMMAND] [${executionId}] No in-progress command to abort`);
        msg.payload._abort_error_message = "No active command to abort";
        sendAck('ERROR', 3000, executionId);
        return null;
    }

    // CHECK 3: Is in-progress command in DISCARDED mode?
    const ctxPrefix = `prev_${msg.payload.serial}`;
    const inProgressMode = flow.get(ctxPrefix + "_MODE") || 'NORMAL';

    if (inProgressMode === 'DISCARDED') {
        node.warn(`[ABORT COMMAND] [${executionId}] Command ${inProgressCommandId} is DISCARDED`);
        sendAck('DISCARDED', 3000, executionId);
        return null;
    }

    // SUCCESS: Found valid in-progress command to abort
    node.warn(`[ABORT COMMAND] [${executionId}] Aborting command ${inProgressCommandId}`);
    flow.set(ctxPrefix + "_MODE", 'ABORTED');
    sendAck('SUCCESS', 3000, executionId);
    return null;
}
```

---

## Status Progression Timeline

### Successful Abort Flow

```
Application                     Abort Command                    Original Command
    │                                │                                  │
    ├─ Send abort                    │                                  │
    │  is_abort=1                    │                                  │
    ▼                                ▼                                  │
T+0ms                          KEEPALIVE ──────────────────────────► App receives
                                     │                                  │
                                     │                           (continues execution)
                                     │                           ACKNOWLEDGE #5
                                     ▼                                  │
T+3000ms                       INITIATED ──────────────────────────► App receives
                                     │                                  │
                                     │                           ACKNOWLEDGE #6
                                     │                                  │
                                     ▼                                  │
T+6000ms                      ACKNOWLEDGE ─────────────────────────► App receives
                                     │                                  │
                                     │                                  │
                                     ▼                                  ▼
T+7000ms                    MODE = 'ABORTED' ──────────────────►  Detects ABORT
                                     │                           Clear timers
                                     │                           Stop at 88cm
                                     │                                  │
                                     ▼                                  ▼
T+9000ms                        SUCCESS ────────────────────────► App receives
                              (abort accepted)                    (abort confirmed)
                                                                       │
                                                                       ▼
                                                               Send ABORT ACK
                                                            (original command stopped)
```

### Failed Abort Flow (No Command)

```
Application                     Abort Command
    │                                │
    ├─ Send abort                    │
    │  is_abort=1                    │
    ▼                                ▼
T+0ms                          KEEPALIVE ──────────────────────────► App receives
                                     │
                                     │
                                     ▼
T+3000ms                       INITIATED ──────────────────────────► App receives
                                     │
                                     │
                                     ▼
T+6000ms                          ERROR ────────────────────────────► App receives
                              (no command to abort)               (abort rejected)
```

---

## Benefits

### 1. **Consistency with Normal Commands**

Both normal and abort commands follow similar patterns:

```
Normal Command:
KEEPALIVE(s) → INITIATED → ACKNOWLEDGE(s) → SUCCESS/ERROR

Abort Command (Success):
KEEPALIVE → INITIATED → ACKNOWLEDGE → SUCCESS

Abort Command (Failure):
KEEPALIVE → INITIATED → ERROR
```

### 2. **Better Application UX**

- Progressive status updates keep application informed
- No sudden immediate response (more predictable)
- Time for application to prepare for abort result

### 3. **Timing Alignment**

- 3-second intervals match normal command timing
- Gives original command time to detect and respond
- Prevents race conditions

### 4. **Clear State Transitions**

```javascript
// Application can track abort progress
switch (ack.status_command) {
    case 'KEEPALIVE':
        console.log('Abort request received');
        break;
    case 'INITIATED':
        console.log('Abort processing started');
        break;
    case 'ACKNOWLEDGE':
        console.log('Abort signal sent to gate');
        break;
    case 'SUCCESS':
        console.log('Gate successfully stopped');
        break;
    case 'ERROR':
        console.log('No active command to abort');
        break;
}
```

---

## Timing Details

### Successful Abort (9 seconds total)

| Time | Status | Description |
|------|--------|-------------|
| T+0ms | KEEPALIVE | Abort request acknowledged |
| T+3000ms | INITIATED | Starting abort process |
| T+6000ms | ACKNOWLEDGE | Sending abort signal to gate |
| T+7000ms | (internal) | MODE set to 'ABORTED' |
| T+9000ms | SUCCESS | Abort completed successfully |

**Why 7 seconds for MODE?**
- ACKNOWLEDGE sent at T+6000ms
- Give 1 second for original command to receive ACKNOWLEDGE
- Set MODE at T+7000ms (just before final SUCCESS)
- Original command detects MODE change within next iteration

### Failed Abort (6 seconds total)

| Time | Status | Description |
|------|--------|-------------|
| T+0ms | KEEPALIVE | Abort request acknowledged |
| T+3000ms | INITIATED | Checking for active command |
| T+6000ms | ERROR | No command found to abort |

---

## Example Scenario

### Timeline with Both Commands

```
15:39:00.000 - [Command1] Received (target 300cm)
15:39:00.000 - [Command1] ✓ Sent ACK: KEEPALIVE
15:39:03.000 - [Command1] ✓ Sent ACK: INITIATED
15:39:09.000 - [Command1] ✓ Sent ACK: ACKNOWLEDGE #1 (door 13cm)
15:39:12.000 - [Command1] ✓ Sent ACK: ACKNOWLEDGE #2 (door 28cm)
15:39:15.000 - [Command1] ✓ Sent ACK: ACKNOWLEDGE #3 (door 40cm)

15:39:18.000 - [Abort] Received (is_abort=1)
15:39:18.000 - [Abort] ✓ Sent ACK: KEEPALIVE
15:39:18.000 - [Command1] ✓ Sent ACK: ACKNOWLEDGE #4 (door 55cm)

15:39:21.000 - [Abort] ✓ Sent ACK: INITIATED
15:39:21.000 - [Command1] ✓ Sent ACK: ACKNOWLEDGE #5 (door 70cm)

15:39:24.000 - [Abort] ✓ Sent ACK: ACKNOWLEDGE
15:39:24.000 - [Command1] ✓ Sent ACK: ACKNOWLEDGE #6 (door 88cm)

15:39:25.000 - [Abort] Set MODE to ABORTED
15:39:25.160 - [Command1] ABORT detected (gate stops at 88cm)
15:39:25.160 - [Command1] Clearing 27 scheduled timers

15:39:27.000 - [Abort] ✓ Sent ACK: SUCCESS
15:39:27.000 - [Command1] Sent ACK: ABORT (stopped at 88cm)
```

---

## ACK Payloads

### Abort KEEPALIVE

```json
{
  "id": "abort456",
  "status_command": "KEEPALIVE",
  "serial": "STATION888-001-WATERGATE",
  "stationCode": "station888",
  "measurement": "WATER_GATE",
  "timestamp": 1764232742985,
  "is_abort": 1,
  "target_door_level": 300,
  "sensor_door_level": 88,
  "status_fully_open": 0,
  "status_fully_close": 0,
  "_debug_execution_id": "abort456_1764232742985"
}
```

### Abort INITIATED

```json
{
  "id": "abort456",
  "status_command": "INITIATED",
  "is_abort": 1,
  "target_door_level": 300,
  "sensor_door_level": 88,
  ...
}
```

### Abort ACKNOWLEDGE

```json
{
  "id": "abort456",
  "status_command": "ACKNOWLEDGE",
  "is_abort": 1,
  "target_door_level": 300,
  "sensor_door_level": 88,
  ...
}
```

### Abort SUCCESS

```json
{
  "id": "abort456",
  "status_command": "SUCCESS",
  "is_abort": 1,
  "target_door_level": 300,
  "sensor_door_level": 88,
  ...
}
```

**Note:** `is_abort: 1` is present in ALL abort ACKs to identify them.

---

## Testing

### Test Case 1: Successful Abort

**Setup:**
```bash
# Start normal command
mosquitto_pub -h broker -p 1883 -t "data_command/station888/water_gate" \
  -m '{"id":"cmd1","target_door_level":300,"serial":"STATION888-001-WATERGATE",...}'

# Wait 15 seconds

# Send abort
mosquitto_pub -h broker -p 1883 -t "data_command/station888/water_gate" \
  -m '{"id":"abort1","is_abort":1,"serial":"STATION888-001-WATERGATE",...}'
```

**Expected ACKs (Abort):**
```
T+0s:  KEEPALIVE (is_abort=1)
T+3s:  INITIATED (is_abort=1)
T+6s:  ACKNOWLEDGE (is_abort=1)
T+9s:  SUCCESS (is_abort=1)
```

**Expected ACKs (Original Command):**
```
(continues normally until abort detected)
T+~25s: ABORT (original command stopped)
```

### Test Case 2: Failed Abort (No Command)

**Setup:**
```bash
# Send abort when no command is running
mosquitto_pub -h broker -p 1883 -t "data_command/station888/water_gate" \
  -m '{"id":"abort2","is_abort":1,"serial":"STATION888-001-WATERGATE",...}'
```

**Expected ACKs:**
```
T+0s: KEEPALIVE (is_abort=1)
T+3s: INITIATED (is_abort=1)
T+6s: ERROR (is_abort=1)
```

---

## Application Integration

### Handling Abort Status Progression

```javascript
// Track abort command state
const abortState = {
    id: null,
    startTime: null,
    status: null
};

// Handle ACK messages
function handleAck(ack) {
    if (ack.is_abort === 1) {
        // This is an abort command ACK
        abortState.id = ack.id;
        abortState.status = ack.status_command;

        switch (ack.status_command) {
            case 'KEEPALIVE':
                console.log('Abort request acknowledged');
                abortState.startTime = Date.now();
                showStatus('Aborting...', 'warning');
                break;

            case 'INITIATED':
                console.log('Abort processing started');
                showStatus('Stopping gate...', 'warning');
                break;

            case 'ACKNOWLEDGE':
                console.log('Abort signal sent to gate');
                showStatus('Gate stopping...', 'warning');
                break;

            case 'SUCCESS':
                console.log('Gate successfully stopped');
                const duration = Date.now() - abortState.startTime;
                showStatus(`Stopped in ${duration}ms`, 'success');
                abortState = { id: null, startTime: null, status: null };
                break;

            case 'ERROR':
                console.log('Abort failed: No active command');
                showStatus('No active command to abort', 'error');
                abortState = { id: null, startTime: null, status: null };
                break;
        }
    } else {
        // Normal command ACK
        // ... handle normal command
    }
}
```

---

## Backward Compatibility

**Breaking Change: YES** (for abort commands only)

**Impact:**
- Applications expecting immediate SUCCESS/ERROR will now receive status progression
- Applications must wait 9 seconds (success) or 6 seconds (error) for final status
- Applications relying on immediate response need updates

**Migration Path:**

1. **Quick Fix (Ignore intermediate statuses):**
   ```javascript
   if (ack.is_abort === 1) {
       // Only process final statuses
       if (ack.status_command === 'SUCCESS' || ack.status_command === 'ERROR') {
           handleAbortResult(ack);
       }
   }
   ```

2. **Full Integration (Use all statuses):**
   ```javascript
   if (ack.is_abort === 1) {
       // Process all statuses for better UX
       handleAbortProgression(ack);
   }
   ```

---

## Files Modified

1. **functions/command-water-gate.js**
   - Lines 234-285: Added abort status progression
   - Removed immediate SUCCESS/ERROR response
   - Added timing delays (0ms, 3s, 6s, 7s, 9s)
   - MODE set at 7 seconds before final SUCCESS

2. **flows/flows.json** (synced automatically)

---

## Version History

| Version | Date | Change |
|---------|------|--------|
| v4.5 | 2025-11-22 | Abort race condition fixes |
| v4.6 | 2025-11-27 | FIFO + QoS + ACK logging + payload |
| v4.7 | 2025-11-27 | Immediate timer cleanup |
| **v4.8** | **2025-11-27** | **Abort status progression** |

---

**End of Document**
