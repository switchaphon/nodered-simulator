# WATER GATE Command Flow Diagrams

## Command 1: Normal Gate Movement (is_abort !== 1)

```
APPLICATION
    │
    │ data_command message
    ├─ id: "cmd123"
    ├─ target_door_level: 300 (cm)
    ├─ serial: "STATION999-001-WATERGATE"
    └─ measurement: "WATER_GATE"
    ▼
┌──────────────────────────────────────────────────────────────┐
│                  COMMAND VALIDATION PHASE                    │
├──────────────────────────────────────────────────────────────┤
│ [1] Create Execution ID: cmd123_1699012345678                │
│ [2] Duplicate Detection: Check if cmd123 already processed    │
│     └─ SKIP if duplicate (no ACK sent)                       │
│ [3] Device Busy Check (FIFO):                                │
│     └─ If device is busy with other command → Send ERROR     │
│         (Only ONE in-progress command per device allowed)    │
│ [4] Register command in registry                             │
│ [5] Validate station exists → Else STATION_NOT_FOUND         │
│ [6] Validate device exists → Else MACHINE_NOT_FOUND          │
│ [7] Initialize flow context variables:                       │
│     ├─ SENSOR_DOOR_LEVEL (current position)                  │
│     ├─ GATE_HEIGHT (max height, default 500cm)               │
│     ├─ STATUS_FULLY_OPEN (1 if at max)                       │
│     └─ STATUS_FULLY_CLOSE (1 if at min)                      │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│                  PHASE 1: KEEPALIVE MESSAGES                 │
├──────────────────────────────────────────────────────────────┤
│ Generate random phase1Count: 1-3                             │
│                                                              │
│ For each phase1 KEEPALIVE:                                   │
│   T+0ms   → data_ack: KEEPALIVE (if 1st)                     │
│   T+3000ms → data_ack: KEEPALIVE (if 2nd)                    │
│   T+6000ms → data_ack: KEEPALIVE (if 3rd)                    │
│                                                              │
│ Example with phase1Count=2:                                  │
│   data_ack ┌─ status_command: "KEEPALIVE"                    │
│   (ACK-1)  ├─ id: "cmd123"                                   │
│   T+0ms    ├─ serial: "STATION999-001-WATERGATE"             │
│            ├─ sensor_door_level: 0 (current)                 │
│            ├─ target_door_level: 300                         │
│            └─ timestamp: 1699012345000                       │
│                                                              │
│   data_ack ┌─ status_command: "KEEPALIVE"                    │
│   (ACK-2)  ├─ id: "cmd123"                                   │
│   T+3000ms ├─ sensor_door_level: 0                           │
│            └─ target_door_level: 300                         │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│          CHECKPOINT 1: EARLY TERMINATION                     │
├──────────────────────────────────────────────────────────────┤
│ Check MODE at flow context:                                  │
│                                                              │
│ IF MODE == 'INTERRUPT1' or 'TIMEOUT1' or 'ERROR1'           │
│    or 'DISCARDED':                                           │
│    ├─ Send final ACK (INTERRUPT/TIMEOUT/ERROR/DISCARDED)     │
│    └─ RETURN (no more processing)                            │
│ ELSE:                                                        │
│    └─ Continue to Phase 1 End                                │
│                                                              │
│ Assuming MODE == 'NORMAL' (proceed):                         │
│   T+6000ms (or T+3000ms if phase1Count=2)                    │
│   phase1End = phase1Count * 3000 = 6000ms (or 3000ms)        │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│               INITIATED MESSAGE                              │
├──────────────────────────────────────────────────────────────┤
│ T+(phase1End + 3000)ms:                                      │
│                                                              │
│   data_ack ┌─ status_command: "INITIATED"                    │
│   (ACK-3)  ├─ id: "cmd123"                                   │
│   T+9000ms ├─ serial: "STATION999-001-WATERGATE"             │
│   (or +6000)├─ sensor_door_level: 0                          │
│            ├─ target_door_level: 300                         │
│            └─ timestamp: 1699012346000                       │
│                                                              │
│ NOTE: phase1End = 6000ms (if 2 KEEPALIVES)                   │
│       → INITIATED sent at T+9000ms                           │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│                  PHASE 2: KEEPALIVE MESSAGES                 │
├──────────────────────────────────────────────────────────────┤
│ Generate phase2Count: currently 0 (no Phase 2 KEEPALIVEs)    │
│                                                              │
│ (In past versions, could have been 1-3 KEEPALIVEs)           │
│                                                              │
│ phase2End = phase1End + 3000 + (phase2Count * 3000)          │
│ phase2End = 6000 + 3000 + 0 = 9000ms                         │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│          CHECKPOINT 2: PRE-MOVEMENT CHECKS                   │
├──────────────────────────────────────────────────────────────┤
│ Check MODE and ERROR flag:                                   │
│                                                              │
│ IF MODE == 'INTERRUPT2' or 'TIMEOUT2' or 'ERROR2':          │
│    ├─ Send final ACK (INTERRUPT/TIMEOUT/ERROR)               │
│    └─ RETURN (no more processing)                            │
│ ELSE IF ERROR flag == 1:                                     │
│    ├─ Send ERROR ACK                                         │
│    └─ RETURN                                                 │
│ ELSE:                                                        │
│    └─ Continue to ACKNOWLEDGE Loop                           │
│                                                              │
│ Assuming all checks pass (proceed):                          │
│   phase2End = 9000ms                                         │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│          PHASE 3: ACKNOWLEDGE LOOP (Gate Movement)           │
├──────────────────────────────────────────────────────────────┤
│ Initialize:                                                  │
│   currentDoorLevel = 0 (cm)                                  │
│   targetDoorLevel = 300 (cm)                                 │
│   gateHeight = 500 (cm)                                      │
│   tolerance = 1 (cm)                                         │
│   currentDelay = 12000ms (phase2End + 3000)                  │
│                                                              │
│ ╔═══════════════════════════════════════════════════════╗   │
│ ║ ITERATION 1 (while currentDoorLevel ≠ targetDoorLevel)║   │
│ ╚═══════════════════════════════════════════════════════╝   │
│                                                              │
│ [Early Abort Check]: Read MODE from context                 │
│   → MODE == 'NORMAL' (not 'ABORTED'), continue              │
│                                                              │
│ Calculate:                                                   │
│   step = random 10-20 cm (e.g., 12cm)                       │
│   nextDoorLevel = min(0 + 12, 300) = 12 cm                  │
│   statusGateOn = 1 (opening)                                │
│                                                              │
│ Schedule Interruption Check:                                │
│   T+(12000 + random 0-3000)ms                               │
│   → Check for MODE = 'ABORTED', ERROR3, INTERRUPT3, etc.    │
│   → If normal: Update flow context with new door level      │
│   → Update STATUS_GATE_ON = 1, STATUS_FULLY_OPEN = 0,       │
│     STATUS_FULLY_CLOSE = 0                                  │
│                                                              │
│ Schedule ACKNOWLEDGE:                                       │
│   T+12000ms:                                                │
│                                                              │
│   data_ack ┌─ status_command: "ACKNOWLEDGE"                 │
│   (ACK-4)  ├─ id: "cmd123"                                   │
│   T+12000ms├─ serial: "STATION999-001-WATERGATE"             │
│            ├─ sensor_door_level: 12 (updated)               │
│            ├─ target_door_level: 300                        │
│            ├─ status_gate_on: 1 (opening)                   │
│            └─ timestamp: 1699012357000                      │
│                                                              │
│ Prepare for next iteration:                                 │
│   currentDoorLevel = 12 cm                                  │
│   currentDelay = 15000ms                                    │
│   iterationCount = 1                                        │
│                                                              │
│ ╔═══════════════════════════════════════════════════════╗   │
│ ║ ITERATION 2, 3, ... until target reached             ║   │
│ ║ (Same pattern repeated every 3 seconds)              ║   │
│ ║ With random steps, door moves: 12→27→38→52→...→300   ║   │
│ ╚═══════════════════════════════════════════════════════╝   │
│                                                              │
│ Each ACKNOWLEDGE updates:                                   │
│   - sensor_door_level (incremental movement)                │
│   - status_gate_on (1=opening, 2=closing, 0=stopped)        │
│   - status_fully_open/close (checked against gate height)    │
│                                                              │
│ Loop continues until:                                       │
│   abs(currentDoorLevel - targetDoorLevel) <= tolerance      │
│                                                              │
│ Example final iteration:                                    │
│   T+39000ms (if ~10 iterations):                            │
│   data_ack ┌─ status_command: "ACKNOWLEDGE"                 │
│            ├─ sensor_door_level: 299 (final)                │
│            ├─ target_door_level: 300                        │
│            ├─ status_gate_on: 1                             │
│            └─ ...                                           │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│          PHASE 4: FINAL SUCCESS (After Loop)                 │
├──────────────────────────────────────────────────────────────┤
│ T+(currentDelay + 3000)ms [e.g., T+42000ms]:                 │
│                                                              │
│ Pre-actions (in setTimeout callback):                        │
│   1. Check if wasInterrupted flag is set                     │
│      → If yes: SKIP SUCCESS (return early)                   │
│      → If no: Continue to SUCCESS                           │
│   2. Set STATUS_GATE_ON = 0 (stopped)                        │
│   3. Calculate final STATUS_FULLY_OPEN/CLOSE based on       │
│      final door level (300cm ≈ fully open)                  │
│   4. Trigger data_stream publish:                           │
│      ├─ Delay: 1000ms                                       │
│      └─ Contains device configuration, sensors config       │
│   5. After 1 more second (total 2s), send SUCCESS:          │
│                                                              │
│   data_ack ┌─ status_command: "SUCCESS"                     │
│   (FINAL)  ├─ id: "cmd123"                                   │
│   T+44000ms├─ serial: "STATION999-001-WATERGATE"             │
│            ├─ sensor_door_level: 300 (at target)            │
│            ├─ target_door_level: 300                        │
│            ├─ status_fully_open: 1                          │
│            ├─ status_fully_close: 0                         │
│            ├─ timestamp: 1699012359000                      │
│            └─ _debug_execution_id: "cmd123_1699012345678"   │
│                                                              │
│ REGISTRY: Mark command complete with 'SUCCESS' status       │
│                                                              │
│ Command processing ends ✓                                   │
└──────────────────────────────────────────────────────────────┘
```

---

## Command 2: Abort Gate Movement (is_abort === 1)

```
APPLICATION
    │
    │ Case A: Abort during normal movement
    │ Scenario: Command1 (normal) is in ACKNOWLEDGE loop
    │           Command2 (abort) arrives
    │
    │ data_command message
    ├─ id: "abort456"
    ├─ is_abort: 1
    ├─ serial: "STATION999-001-WATERGATE"
    └─ measurement: "WATER_GATE"
    ▼
┌──────────────────────────────────────────────────────────────┐
│                  COMMAND VALIDATION PHASE                    │
├──────────────────────────────────────────────────────────────┤
│ [1] Create Execution ID: abort456_1699012346500              │
│ [2] Duplicate Detection: Check if abort456 already processed  │
│     └─ SKIP if duplicate (no ACK sent)                       │
│ [3] Device Busy Check (FIFO):                                │
│     └─ SKIP FOR ABORT! (line 176: if is_abort !== 1 only)   │
│        Abort commands bypass FIFO busy check                 │
│        Reason: ABORT must execute even if device busy        │
│ [4] Register command in registry                             │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│              ABORT COMMAND HANDLER                           │
├──────────────────────────────────────────────────────────────┤
│ [1] Check if is_abort === 1                                  │
│     └─ YES, enter ABORT handler (line 219)                   │
│                                                              │
│ [2] Search registry for OTHER in-progress commands:          │
│     ├─ Loop through registry[serial]                         │
│     ├─ Skip current abort command (is_abort cmd itself)      │
│     ├─ Look for entry WITHOUT completedTime                  │
│     └─ inProgressCommandId = "cmd123" (found!)               │
│                                                              │
│ [3] If NO in-progress command found:                         │
│     ├─ Send ERROR ACK: "No in-progress command to abort"     │
│     └─ RETURN (can't abort nothing)                          │
│                                                              │
│ [4] If in-progress command found:                            │
│     ├─ Set MODE = 'ABORTED' in flow context                  │
│     │   (e.g., prev_STATION999-001-WATERGATE_MODE = 'ABORTED')
│     │                                                        │
│     │   This signals the original command to stop            │
│     │                                                        │
│     ├─ Send SUCCESS ACK to abort request itself:             │
│     │                                                        │
│     │   data_ack ┌─ status_command: "SUCCESS"                │
│     │   (ABORT   ├─ id: "abort456"                           │
│     │    ACK)    ├─ serial: "STATION999-001-WATERGATE"       │
│     │   T+0ms    ├─ error_message: none                      │
│     │            └─ _debug_execution_id: "abort456_1699012346500"
│     │                                                        │
│     └─ RETURN (no more processing)                           │
│                                                              │
│ Now the original command (cmd123) detects the ABORT...       │
└──────────────────────────────────────────────────────────────┘
    ▼
┌──────────────────────────────────────────────────────────────┐
│    ORIGINAL COMMAND DETECTS ABORT (during ACKNOWLEDGE loop) │
├──────────────────────────────────────────────────────────────┤
│ Timeline:                                                    │
│                                                              │
│ T+12000ms:                                                   │
│   Original Command1 is in iteration 1 of ACKNOWLEDGE loop    │
│   About to send ACKNOWLEDGE-1 for door level 12cm            │
│                                                              │
│ T+12000ms (slight delay):                                    │
│   Abort Command2 arrives and sets MODE = 'ABORTED'           │
│   Sends SUCCESS to abort request                             │
│                                                              │
│ T+12500ms (in interruption check setTimeout):                │
│   Original command checks: currentMode = flow.get(...)       │
│   Reads: MODE = 'ABORTED' (just set by abort command)        │
│                                                              │
│   ╔═════════════════════════════════════════════════════╗    │
│   ║ DETECTED ABORT (lines 579-616)                      ║    │
│   ╚═════════════════════════════════════════════════════╝    │
│                                                              │
│   [1] Set wasInterrupted = true                              │
│       (Prevents further ACKNOWLEDGE and SUCCESS)             │
│                                                              │
│   [2] Update flow context to STOP gate at previous position: │
│       ├─ SENSOR_DOOR_LEVEL = previousDoorLevel (e.g., 0cm)   │
│       ├─ STATUS_GATE_ON = 0 (stopped)                        │
│       ├─ SENSOR_TARGET_DOOR_LEVEL = 0 (stop moving)          │
│       ├─ STATUS_FULLY_OPEN = 0                               │
│       ├─ STATUS_FULLY_CLOSE = 1 (at bottom)                  │
│       └─ MODE = 'NORMAL' (reset for next command)            │
│                                                              │
│   [3] Trigger data_stream publish:                           │
│       ├─ Delay: 1000ms                                       │
│       └─ Shows gate stopped at partial position              │
│                                                              │
│   [4] Schedule ABORT ACK (after 2 seconds):                  │
│                                                              │
│       data_ack ┌─ status_command: "ABORT"                    │
│       (ABORT   ├─ id: "cmd123" (original command!)           │
│        FINAL)  ├─ serial: "STATION999-001-WATERGATE"         │
│       T+2000ms ├─ sensor_door_level: 0 (stopped position)    │
│                ├─ target_door_level: 300 (original target)   │
│                ├─ status_fully_open: 0                       │
│                ├─ status_fully_close: 1                      │
│                ├─ timestamp: 1699012347500                   │
│                └─ _debug_execution_id: "cmd123_1699012345678"│
│                                                              │
│   [5] Return from interruption check                         │
│       → Remaining ACKNOWLEDGE iterations are SKIPPED         │
│       → SUCCESS is never sent                                │
│                                                              │
│ T+15000ms:                                                   │
│   Original ACKNOWLEDGE loop continues scheduling             │
│   BUT wasInterrupted=true, so ACKNOWLEDGE callbacks return   │
│   early without sending messages                             │
│                                                              │
│ T+44000ms (original SUCCESS timeout):                        │
│   Final SUCCESS timeout fires but:                           │
│   Checks: if (wasInterrupted) return; → TRUE                 │
│   → SUCCESS is NOT sent ✓                                    │
│                                                              │
│ REGISTRY: Both commands marked complete                      │
│   ├─ cmd123: status='ABORT', completedTime=(timestamp)       │
│   └─ abort456: status='SUCCESS', completedTime=(timestamp)   │
│                                                              │
│ Abort completed successfully ✓                              │
└──────────────────────────────────────────────────────────────┘
```

---

## Case B: Abort with No In-Progress Command

```
APPLICATION
    │
    │ Scenario: No command is currently running
    │ Abort request arrives
    │
    │ data_command message
    ├─ id: "abort789"
    ├─ is_abort: 1
    ├─ serial: "STATION999-001-WATERGATE"
    └─ measurement: "WATER_GATE"
    ▼
┌──────────────────────────────────────────────────────────────┐
│              ABORT COMMAND HANDLER                           │
├──────────────────────────────────────────────────────────────┤
│ [1] Enter ABORT handler (is_abort === 1)                     │
│                                                              │
│ [2] Search registry for in-progress commands:                │
│     ├─ registry[serial] is empty (no commands)               │
│     ├─ OR all commands have completedTime set                │
│     └─ inProgressCommandId = null (NOT FOUND)                │
│                                                              │
│ [3] No in-progress command found:                            │
│     ├─ Send ERROR ACK:                                       │
│     │                                                        │
│     │   data_ack ┌─ status_command: "ERROR"                  │
│     │   (ERROR   ├─ id: "abort789"                           │
│     │    ABORT)  ├─ serial: "STATION999-001-WATERGATE"       │
│     │   T+0ms    ├─ error_message:                           │
│     │            │  "No in-progress command to abort"        │
│     │            ├─ timestamp: 1699012348000                 │
│     │            └─ _debug_execution_id: "abort789_16990123486789"
│     │                                                        │
│     └─ RETURN (processing ends)                              │
│                                                              │
│ Abort request failed (nothing to abort)                      │
└──────────────────────────────────────────────────────────────┘
```

---

## Message Flow Timeline Summary

### Command 1 (Normal) - Full Timeline:

```
T+0ms       KEEPALIVE-1
T+3000ms    KEEPALIVE-2
T+6000ms    (phase1 ends)
T+9000ms    INITIATED
T+12000ms   ACKNOWLEDGE-1 (door=12cm)
T+15000ms   ACKNOWLEDGE-2 (door=24cm)
...
T+39000ms   ACKNOWLEDGE-n (door=299cm) [loop ends when within tolerance]
T+42000ms   (phase2 ends, final callback scheduled)
T+44000ms   SUCCESS (gate at target 300cm)
```

### Command 2 (Abort during normal movement) - Full Timeline:

```
T+0ms       [Command1 in progress, already sent some ACKs]
T+12000ms   Abort request arrives
T+12000ms   ABORT: Send SUCCESS (abort request accepted)
T+12500ms   [Command1 detects ABORT in interruption check]
T+13000ms   [Command1 triggers data_stream]
T+14000ms   ABORT (original command1 stops at partial position)
T+15000ms   [Command1's next ACKNOWLEDGE is skipped due to wasInterrupted]
T+44000ms   [Command1's SUCCESS timeout fires but skipped due to wasInterrupted]
```

---

## Key Differences Between Normal and Abort

| Aspect | Normal Command | Abort Command |
|--------|---|---|
| **Trigger** | Regular command with target position | `is_abort=1` flag |
| **FIFO Check** | Enforced (device must be idle) | Bypassed (ABORT can interrupt) |
| **Processing** | Full lifecycle (KEEPALIVE → INITIATED → ACKNOWLEDGE → SUCCESS) | Minimal (searches registry, sets MODE, returns) |
| **Final Status** | SUCCESS (goal reached) or ERROR/INTERRUPT/TIMEOUT | SUCCESS (abort accepted) or ERROR (nothing to abort) |
| **Target Command** | Processes its own movement | Signals original command via MODE flag |
| **Detection Method** | None (processes linearly) | Original command monitors MODE in interruption check |
| **Gate State** | Moves to target position | Stops at interrupted position |
| **Registry Completion** | Immediate (line 136) | Immediate (line 136) |
| **ACK Delay** | Variable (depends on phase) | Immediate (T+0ms) |

---

## Critical Flow Context Variables

### Updated by Command (Normal):
- `prev_{SERIAL}_SENSOR_DOOR_LEVEL` - Gate position (cm)
- `prev_{SERIAL}_STATUS_GATE_ON` - Movement status (0/1/2)
- `prev_{SERIAL}_STATUS_FULLY_OPEN` - At max position (0/1)
- `prev_{SERIAL}_STATUS_FULLY_CLOSE` - At min position (0/1)
- `prev_{SERIAL}_SENSOR_TARGET_DOOR_LEVEL` - Target position (cm)

### Set by Abort:
- `prev_{SERIAL}_MODE` = 'ABORTED' - Signal to stop

### Reset by Abort Detector:
- `prev_{SERIAL}_MODE` = 'NORMAL' - Reset for next command
- `prev_{SERIAL}_SENSOR_DOOR_LEVEL` - Updated to stop position
- `prev_{SERIAL}_STATUS_GATE_ON` = 0 - Gate stopped
- `prev_{SERIAL}_STATUS_FULLY_OPEN/CLOSE` - Recalculated

---

## Why This Design Works

1. **Registry-based tracking**: FIFO queue prevents concurrent commands
2. **MODE flag signaling**: Non-blocking inter-command communication
3. **Early checks in loop**: ABORT detection at start of each iteration (line 527)
4. **Late checks in timers**: ABORT detection during random interruption checks (line 579)
5. **wasInterrupted flag**: Prevents SUCCESS from being sent after abort
6. **Immediate registry completion**: Allows next command to proceed immediately

