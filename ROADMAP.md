Development Roadmap

Phase 5: Advanced Control Features (Active)

Focus: Enhanced command control and operational safety.

[ ] Feature: Water Gate Command Abort

Goal: Allow operators to force-stop a moving Water Gate by sending a secondary "Abort" command.

Context: Enhance command-water-gate.js to handle a specific "Abort Command" that overrides and stops any currently running command for the same device (same "serial"). If Cmd1 is running (hint: still `In progress` in `Command Registry` ), Cmd2 sets a specific status as "ABORT" in the Flow Context to signal Cmd1 to stop. Abort Failed incase gate is not moving or cmd1 already SUCCESS before cmd2 arrive.

Spec: Read Spec

Status: TODO
