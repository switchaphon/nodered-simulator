# Water Gate Abort - Phased Implementation Plan

**Feature:** Water Gate Command Abort
**Version:** v4.4-ABORT-COMMAND-2025-11-21
**Date:** 2025-11-21

---

## Overview

This document breaks down the implementation into **4 phases** for systematic execution:

1. **Phase 1:** Preparation & Code Analysis
2. **Phase 2:** Core Implementation
3. **Phase 3:** Testing & Validation
4. **Phase 4:** Documentation & Deployment

---

## Phase 1: Preparation & Code Analysis

**Goal:** Understand current implementation and prepare for modifications

### Tasks

- [ ] **1.1** Backup current `functions/command-water-gate.js`
  - Copy to `functions/command-water-gate.js.backup-v4.3`
  - Document current version: v4.3-DUPLICATE-PREVENTION-2025-11-13

- [ ] **1.2** Review current code structure
  - Identify exact line numbers for modifications
  - Verify existing flow context variables
  - Confirm sendAck function location and structure

- [ ] **1.3** Review Command Registry Helper
  - Verify `cmd_isCommandProcessed` function
  - Verify `cmd_addCommandRegistry` function
  - Verify `cmd_completeCommandRegistry` function
  - Confirm registry structure

- [ ] **1.4** Test current behavior (baseline)
  - Send normal command, verify SUCCESS
  - Send concurrent commands, verify current behavior
  - Document baseline behavior

**Deliverables:**
- Backup file created
- Line numbers documented
- Baseline test results recorded

**Estimated Time:** 30 minutes

---

## Phase 2: Core Implementation

**Goal:** Implement all code changes for abort functionality

### Phase 2.1: Update sendAck Function

- [ ] **2.1.1** Locate finalStatuses array in sendAck function (around line 121-126)
- [ ] **2.1.2** Add `'ABORT'` to finalStatuses array
- [ ] **2.1.3** Verify syntax (no trailing comma issues)

**Code Change:**
```javascript
const finalStatuses = [
    'SUCCESS', 'ERROR', 'ERROR1', 'ERROR2', 'ERROR3',
    'TIMEOUT', 'TIMEOUT1', 'TIMEOUT2', 'TIMEOUT3',
    'INTERRUPT', 'INTERRUPT1', 'INTERRUPT2', 'INTERRUPT3',
    'DISCARDED', 'STATION_NOT_FOUND', 'MACHINE_NOT_FOUND',
    'ABORT'  // <-- ADD THIS
];
```

### Phase 2.2: Add Device Busy Check (FIFO)

- [ ] **2.2.1** Locate insertion point (after line 174, before line 178)
  - After: duplicate detection check
  - Before: `addCommandRegistry` call

- [ ] **2.2.2** Insert FIFO busy check logic
  - Check if `is_abort !== 1`
  - Loop through registry for same serial
  - Check for in-progress commands (no completedTime)
  - Send ERROR ACK if found
  - Return null to stop processing

- [ ] **2.2.3** Verify error message format
  - Include device serial
  - Include conflicting command ID
  - Include debug execution ID

**Code Block:** See implementation plan Section 4.A

### Phase 2.3: Add Abort Command Handler

- [ ] **2.3.1** Locate insertion point (after addCommandRegistry, around line 182)
  - After: command added to registry
  - Before: Phase 1 KEEPALIVE logic

- [ ] **2.3.2** Insert abort handler logic
  - Check if `is_abort === 1`
  - Get `STATUS_GATE_ON` from flow context
  - If 0 (idle): Send ERROR, return null
  - If 1 or 2 (moving): Set MODE='ABORTED', send SUCCESS, return null

- [ ] **2.3.3** Add warning logs
  - Log abort command detected
  - Log gate status check result

**Code Block:** See implementation plan Section 4.B

### Phase 2.4: Add ABORT Detection in ACKNOWLEDGE Loop

- [ ] **2.4.1** Locate Checkpoint 3 random check section (around line 484-649)
  - Find the setTimeout with random delay
  - Find where ERROR3/INTERRUPT3/TIMEOUT3 are checked

- [ ] **2.4.2** Insert ABORT check BEFORE ERROR3 check
  - Check if `currentMode === 'ABORTED'`
  - Set wasInterrupted flag
  - Stop gate at previousDoorLevel
  - Update flow context (STATUS_GATE_ON = 0)
  - Set target = current position
  - Update fully open/close status
  - Reset MODE to 'NORMAL'
  - Trigger data_stream
  - Send ABORT ACK after 2 seconds

- [ ] **2.4.3** Verify no auto-trigger logic for ABORT
  - ABORT should NOT check `triggerIterationForMode`
  - ABORT is only triggered by external command

**Code Block:** See implementation plan Section 4.C

### Phase 2.5: Update Code Version

- [ ] **2.5.1** Update CODE_VERSION constant (line 8)
  - Change from: `v4.3-DUPLICATE-PREVENTION-2025-11-13`
  - Change to: `v4.4-ABORT-COMMAND-2025-11-21`

- [ ] **2.5.2** Verify no other version strings need updating

**Deliverables:**
- All code modifications completed
- Code compiles without syntax errors
- Version updated

**Estimated Time:** 1.5 hours

---

## Phase 3: Testing & Validation

**Goal:** Verify all scenarios work correctly

### Phase 3.1: Sync and Deploy

- [ ] **3.1.1** Run `npm run sync` to update flows.json
- [ ] **3.1.2** Check sync output for errors
- [ ] **3.1.3** Import updated flows.json to Node-RED
- [ ] **3.1.4** Deploy to Node-RED
- [ ] **3.1.5** Verify no deployment errors
- [ ] **3.1.6** Check Node-RED debug log for startup errors

### Phase 3.2: Test Scenario A - Successful Abort

**Setup:**
```javascript
flow.set("prev_STATION999-001-WATERGATE_MODE", "NORMAL");
flow.set("prev_STATION999-001-WATERGATE_ERROR", 0);
flow.set("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL", 0);
flow.set("prev_STATION999-001-WATERGATE_GATE_HEIGHT", 200);
```

**Test Steps:**
- [ ] **3.2.1** Send Cmd1 (move to 100cm)
- [ ] **3.2.2** Wait 5-10 seconds (gate moving)
- [ ] **3.2.3** Send Cmd2 (abort command with is_abort: 1)
- [ ] **3.2.4** Monitor MQTT messages

**Expected Results:**
- [ ] Cmd2 receives SUCCESS immediately
- [ ] Cmd1 stops moving
- [ ] Cmd1 receives ABORT status
- [ ] Gate position at partial level (~30cm)
- [ ] data_stream published with partial position
- [ ] Registry: Both commands marked complete

**Verification Commands:**
```bash
# Monitor MQTT
mosquitto_sub -h dev.rpro.digitalsmart.city -p 1883 -t "data_ack/station999/#" -v

# Check flow context
flow.get("prev_STATION999-001-WATERGATE_SENSOR_DOOR_LEVEL")
flow.get("prev_STATION999-001-WATERGATE_STATUS_GATE_ON")
flow.get("_command_registry")
```

### Phase 3.3: Test Scenario B - Abort Failed (Gate Idle)

**Setup:**
```javascript
// Ensure gate is stopped
flow.set("prev_STATION999-001-WATERGATE_STATUS_GATE_ON", 0);
```

**Test Steps:**
- [ ] **3.3.1** Verify no command is running
- [ ] **3.3.2** Send abort command (is_abort: 1)
- [ ] **3.3.3** Monitor MQTT messages

**Expected Results:**
- [ ] Abort command receives ERROR
- [ ] Error message: "Gate is not moving"
- [ ] No state changes
- [ ] No phantom messages

### Phase 3.4: Test Scenario C - Abort Too Late

**Test Steps:**
- [ ] **3.4.1** Send Cmd1 with very short distance (2cm)
- [ ] **3.4.2** Wait for Cmd1 to complete (SUCCESS)
- [ ] **3.4.3** Send abort command immediately after
- [ ] **3.4.4** Monitor MQTT messages

**Expected Results:**
- [ ] Cmd1 receives SUCCESS
- [ ] Abort receives ERROR (gate not moving)
- [ ] Gate at final position (2cm)
- [ ] Registry: cmd1 SUCCESS, abort ERROR

### Phase 3.5: Test Scenario D - Concurrent Normal Commands (FIFO)

**Test Steps:**
- [ ] **3.5.1** Send Cmd1 (move to 100cm)
- [ ] **3.5.2** Immediately send Cmd2 (move to 50cm)
- [ ] **3.5.3** Monitor MQTT messages

**Expected Results:**
- [ ] Cmd1 proceeds normally (FIFO: first arrival wins)
- [ ] Cmd2 receives ERROR "Device is busy with command cmd1"
- [ ] Gate moves to 100cm (Cmd1's target), NOT 50cm
- [ ] Registry: cmd1 in-progress/completed, cmd2 NOT added

### Phase 3.6: Test Scenario E - Duplicate Commands

**Test Steps:**
- [ ] **3.6.1** Send Cmd1 (id=cmd008)
- [ ] **3.6.2** Immediately send duplicate (same id=cmd008)
- [ ] **3.6.3** Monitor MQTT messages

**Expected Results:**
- [ ] First cmd008 proceeds normally
- [ ] Second cmd008 silently ignored (no ACK)
- [ ] Only one execution
- [ ] Registry shows only one entry for cmd008

### Phase 3.7: Edge Case Testing

- [ ] **3.7.1** Test abort during Phase 1 (KEEPALIVE)
  - Expected: ERROR "Gate is not moving" (acceptable)

- [ ] **3.7.2** Test abort during Phase 2 (INITIATED)
  - Expected: ERROR "Gate is not moving" (acceptable)

- [ ] **3.7.3** Test multiple aborts (different IDs)
  - Expected: First succeeds, second gets ERROR

- [ ] **3.7.4** Test new command after abort
  - Expected: Works normally, MODE reset to NORMAL

**Deliverables:**
- All test scenarios passed
- Test results documented
- Any issues identified and resolved

**Estimated Time:** 2 hours

---

## Phase 4: Documentation & Deployment

**Goal:** Update all documentation and commit changes

### Phase 4.1: Update CHANGELOG.md

- [ ] **4.1.1** Add new version entry `[4.4.0] - 2025-11-21`

- [ ] **4.1.2** Document changes under "Added" section
  - Water Gate Abort Command feature
  - FIFO device busy check
  - ABORT status handling

- [ ] **4.1.3** Document changes under "Changed" section
  - Updated CODE_VERSION
  - Added 'ABORT' to final status list

**Draft Entry:**
```markdown
## [4.4.0] - 2025-11-21

### Added
- **Water Gate Abort Command:** Support for mid-execution abort via `is_abort: 1` flag
  - Abort command checks if gate is moving via `STATUS_GATE_ON` status
  - If moving: Sets MODE='ABORTED', returns SUCCESS
  - If idle: Returns ERROR "Gate is not moving"
  - Running command detects ABORTED in Checkpoint 3, stops at previous position
  - Sends final ACK with status 'ABORT'
  - Automatically resets MODE to 'NORMAL' after abort
- **FIFO Device Busy Check:** Prevent concurrent commands for same device serial
  - Only ONE in-progress command allowed per device at a time
  - Later arrivals rejected with ERROR "Device is busy"
  - Abort commands bypass this check (can interrupt)
  - First Come, First Serve (FIFO) principle enforced

### Changed
- Updated CODE_VERSION to v4.4-ABORT-COMMAND-2025-11-21
- Added 'ABORT' to final status list in sendAck function
- Command Registry tracks concurrent command prevention
```

### Phase 4.2: Update COMMAND-WATER-GATE-LOGIC.md

- [ ] **4.2.1** Add new section: "Abort Command Feature"

- [ ] **4.2.2** Document abort command payload structure

- [ ] **4.2.3** Document abort behavior and flow

- [ ] **4.2.4** Add abort command examples

**Section to Add:**
```markdown
## Abort Command Feature (v4.4+)

### Purpose
Allow operators to force-stop a moving Water Gate by sending an abort command.

### Payload Structure
{
  "id": "cmd-abort-001",
  "status": "CREATED",
  "serial": "STATION-001-WATERGATE",
  "measurement": "WATER_GATE",
  "is_abort": 1  // Special flag
}

### Behavior
- **If gate is moving:** Sets MODE='ABORTED', returns SUCCESS, gate stops at current position
- **If gate is idle:** Returns ERROR "Gate is not moving"
- **Concurrent commands:** Abort bypasses FIFO busy check

### Flow
1. Cmd1 starts moving gate
2. Cmd2 arrives with is_abort: 1
3. Cmd2 checks STATUS_GATE_ON
4. If moving: Cmd2 sets MODE='ABORTED', returns SUCCESS
5. Cmd1 detects ABORTED during ACKNOWLEDGE loop
6. Cmd1 stops at previous position
7. Cmd1 sends data_stream + ABORT status
8. MODE reset to NORMAL
```

### Phase 4.3: Update CLAUDE.md

- [ ] **4.3.1** Update "Current Status" section
  - Version: v4.5.0 → v4.4.0 (or keep as reference)
  - Latest Release: v4.5.0 → v4.4.0

- [ ] **4.3.2** Update "Component Versions" section
  - Command WATER_GATE: v4.3 → v4.4-ABORT-COMMAND-2025-11-21

- [ ] **4.3.3** Add abort command to "Field Naming Convention" if needed

- [ ] **4.3.4** Update "Command Processing Pattern" with abort handler example

### Phase 4.4: Update ROADMAP.md

- [ ] **4.4.1** Mark "Feature: Water Gate Command Abort" as complete
  - Change `[ ]` to `[x]`
  - Update status from "TODO" to "COMPLETED"

- [ ] **4.4.2** Add completion date

**Updated Content:**
```markdown
[x] Feature: Water Gate Command Abort

Goal: Allow operators to force-stop a moving Water Gate by sending a secondary "Abort" command.

Status: COMPLETED (2025-11-21)

Implementation: v4.4-ABORT-COMMAND-2025-11-21
```

### Phase 4.5: Git Commit & Tag

- [ ] **4.5.1** Stage all changes
  ```bash
  git add functions/command-water-gate.js
  git add CHANGELOG.md
  git add COMMAND-WATER-GATE-LOGIC.md
  git add CLAUDE.md
  git add ROADMAP.md
  git add docs/specs/feature-water-gate-abort.md
  git add docs/to-do/water-gate-abort-implementation-plan.md
  git add docs/to-do/abort-implementation-phases.md
  ```

- [ ] **4.5.2** Check git status
  ```bash
  git status
  ```

- [ ] **4.5.3** Review diff
  ```bash
  git diff --staged
  ```

- [ ] **4.5.4** Commit with descriptive message
  ```bash
  git commit -m "$(cat <<'EOF'
  feat: Add Water Gate abort command with FIFO busy check (v4.4.0)

  Implement abort command functionality that allows operators to force-stop
  a moving Water Gate mid-execution using is_abort: 1 flag.

  Features:
  - Abort command checks gate movement status (STATUS_GATE_ON)
  - If moving: Sets MODE='ABORTED', returns SUCCESS
  - If idle: Returns ERROR "Gate is not moving"
  - Running command detects ABORTED in Checkpoint 3, stops at previous position
  - Sends ABORT status and resets MODE to NORMAL

  FIFO Device Busy Check:
  - Prevent concurrent commands for same device serial
  - Only ONE in-progress command allowed per device
  - Later arrivals rejected with ERROR "Device is busy"
  - Abort commands bypass check (can interrupt)
  - First Come, First Serve (FIFO) enforced

  Changes:
  - Added abort handler before Phase 1
  - Added FIFO busy check before registry addition
  - Added ABORT detection in ACKNOWLEDGE loop (Checkpoint 3)
  - Added 'ABORT' to finalStatuses in sendAck
  - Updated CODE_VERSION to v4.4-ABORT-COMMAND-2025-11-21

  Testing:
  - Successful abort during movement ✓
  - Abort failed (gate idle) ✓
  - Abort too late (cmd completed) ✓
  - Concurrent normal commands (FIFO) ✓
  - Duplicate commands ✓

  Docs:
  - Updated CHANGELOG.md
  - Updated COMMAND-WATER-GATE-LOGIC.md
  - Updated CLAUDE.md
  - Updated ROADMAP.md

  🤖 Generated with [Claude Code](https://claude.com/claude-code)

  Co-Authored-By: Claude <noreply@anthropic.com>
  EOF
  )"
  ```

- [ ] **4.5.5** Create version tag
  ```bash
  git tag -a v4.4.0 -m "Release v4.4.0: Water Gate Abort Command + FIFO Busy Check"
  ```

- [ ] **4.5.6** Verify commit and tag
  ```bash
  git log -1
  git tag -l "v4.4*"
  ```

- [ ] **4.5.7** Push to remote (if ready)
  ```bash
  git push origin main
  git push origin v4.4.0
  ```

**Deliverables:**
- All documentation updated
- Changes committed with proper message
- Version tagged
- Pushed to remote repository

**Estimated Time:** 1 hour

---

## Phase Summary

| Phase | Focus | Tasks | Est. Time |
|-------|-------|-------|-----------|
| **Phase 1** | Preparation & Analysis | 4 tasks | 30 min |
| **Phase 2** | Core Implementation | 5 sections, ~15 tasks | 1.5 hours |
| **Phase 3** | Testing & Validation | 7 scenarios | 2 hours |
| **Phase 4** | Documentation & Deployment | 5 sections | 1 hour |
| **Total** | | ~40 tasks | **5 hours** |

---

## Execution Strategy

### Sequential Execution
Execute phases in order:
1. Complete all Phase 1 tasks
2. Complete all Phase 2 tasks
3. Complete all Phase 3 tasks
4. Complete all Phase 4 tasks

### Validation Points
After each phase:
- Review completed tasks
- Verify deliverables
- Fix any issues before proceeding

### Rollback Plan
If critical issues found:
1. Restore from backup (`command-water-gate.js.backup-v4.3`)
2. Run `npm run sync`
3. Re-import to Node-RED
4. Investigate and fix issues
5. Restart from failed phase

---

## Success Criteria

- [ ] All code changes implemented correctly
- [ ] All test scenarios pass
- [ ] No regression in existing functionality
- [ ] All documentation updated
- [ ] Changes committed and tagged
- [ ] ROADMAP task marked complete

---

**Ready to Begin?**

Please confirm before we start Phase 1!
