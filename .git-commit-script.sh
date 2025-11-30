#!/bin/bash
cd /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator

# Stage all changes
git add functions/command-water-gate.js
git add functions/stations-configuration.js
git add CHANGELOG.md
git add CLAUDE.md

# Create commit with the provided message
git commit -m "feat(water-gate): implement abort feature with race condition fixes (v4.5.1)

- Fix registry completion timing (mark complete immediately, not after delay)
- Add early ABORT detection in ACKNOWLEDGE loop before scheduling timers
- Enhance ABORT handler to check registry and exclude itself from search
- Improve test infrastructure with event-driven waits instead of hard-coded sleeps
- Implement comprehensive test suite with 5 scenarios (all passing)

Tests passing:
- Test A: Successful Abort During Movement ✅
- Test B: Abort Failed (Gate Idle) ✅
- Test C: Abort Too Late (Command Completed) ✅
- Test D: Concurrent Commands (FIFO) ✅
- Test E: Duplicate Commands (Same ID) ✅

🤖 Generated with Claude Code
Co-Authored-By: Claude <noreply@anthropic.com>"

# Show the commit log
echo ""
echo "=== Commit created successfully ==="
echo ""
git log -1 --stat

exit 0
