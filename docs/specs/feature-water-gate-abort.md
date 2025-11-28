Feature Spec: Water Gate Command Abort

1. Objective

Enhance command-water-gate.js to handle a specific "Abort Command" that overrides and stops any currently running command for the same device (same "serial").

2. The Concept (Dual Command Flow)

Refer to "Case 1 abort success" and "Case 2 abort failed" diagrams.

Command 1 (Cmd1): The original command that started the gate movement (Long running process).

Command 2 (Cmd2): The new command with is_abort: 1 flag.

Desired Behavior:

Cmd2 Arrives: System checks if Cmd1 is currently processing/moving the gate.

Signal: If Cmd1 is running (hint: still `In progress` in `Command Registry` ), Cmd2 sets a specific status as "ABORT" in the Flow Context to signal Cmd1 to stop.

Cmd2 Result:

If valid and signal sent: Cmd2 returns SUCCESS immediately.

If invalid (gate idle, wrong payload): Cmd2 returns ERROR.

Cmd1 Reaction:

Cmd1 (in its async loop) detects the signal.

Cmd1 stops gate movement at the previous position.

Cmd1 sends final ACK with status 'ABORT'.

3. Data Structures

Input Payload (Cmd2)

{
  "id": "cmd-abort-001",
  "status": "CREATED",
  "serial": "STATION-001-WATERGATE",
  "measurement": "WATER_GATE",
  "is_abort": 1
}

Flow Context Updates

Existing variables: prev_{serial}_MODE, prev_{serial}_STATUS_GATE_ON.
New Logic: introduce a new state value: 'ABORTED'.

4. Implementation Details

A. Modify command-water-gate.js (Main Logic)

Step 1: Handle "Abort Command" (Cmd2) Entry

At the very top of the function (before Phase 1), check for is_abort: 1.

Condition: If msg.payload.is_abort === 1

Action:

Check prev_{serial}_STATUS_GATE_ON.

If 0 (Stopped/Idle): No command to abort.

Send Cmd2 ACK: status_command: 'ERROR', error_message: 'Gate is not moving'.

Return null (Stop Cmd2).

If 1 or 2 (Moving):

Set Context: flow.set(prev_{serial}_STATUS_GATE_ON, 0).

Log: Warn [ABORT COMMAND] Overriding current command....

Send Cmd2 ACK: status_command: 'SUCCESS'.

Return null (Stop Cmd2 - it has done its job).

Step 2: Update Running Loop (Cmd1)

Modify the existing Phase 3: ACKNOWLEDGE Loop validation checks.

Current Check: Checks for ERROR3, INTERRUPT3, TIMEOUT3.

Add Check: Check for status_command: 'ABORT'.

Condition: if (currentMode === 'ABORTED')

Action:

Stop: Gate stops at previousDoorLevel.

Update State: STATUS_GATE_ON = 0.

Trigger Data Stream: Force publish data_stream at partial position.

Send ACK: status_command: 'ABORT' (Note: Spec requires 'ABORT', not 'INTERRUPT').

Exit: return (Stop loop).

5. Acceptance Criteria

Scenario A: Successful Abort

Send Cmd1 (Target: 100cm). Gate starts moving.

Wait 5 seconds (Gate is at ~30cm).

Send Cmd2 (Target: irrelevant, is_abort: 1).

Verify Cmd2: Receives SUCCESS immediately or other status depend on prev_{serial}_MODE. (same flow as normal command)

Verify Cmd1: Stops moving. Receives ABORT status shortly after.

Verify State: Gate position remains at ~30cm (not 100cm).

Scenario B: Abort Failed (Gate Idle)

Ensure Gate is stopped (STATUS_GATE_ON = 0).

Send Cmd2 (is_abort: 1).

Verify Cmd2: Receives ERROR.

Verify State: No status change, no phantom messages.

Scenario C: Abort Failed (cmd1 already SUCCESS before cmd2 arrive)

Ensure Gate was mobing and compalted before cmd2 arriving (STATUS_GATE_ON = 0).

Send Cmd2 (is_abort: 1).

Verify Cmd2: Receives ERROR. while Cmd1: Receives SUCCESS or other status depend on prev_{serial}_MODE.

Verify State: No status change, no phantom messages.
