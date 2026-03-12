# Post-Implementation Review: Water Propulsion Device Type

**PRP:** PRPs/PRP-water-propulsion.md
**Implementation date:** 2026-03-12
**Reviewer:** Nex (Claude)

## Summary

Added `WATER_PROPULSION` device type — functionally identical to `MOBILE_PUMP` with measurement `PROPULSION`. Created 3 JS function files, template entries in seeder/factory/JS, flow routing in 3 switch nodes, and 3 PHPUnit tests. All 293 tests pass.

## Accuracy Score: 7/10

The PRP was mostly correct but had **two critical errors** caught by the validation report that would have caused implementation failure if followed literally.

## Scope Comparison

| Requirement | PRP Status | Implementation Status | Notes |
|-------------|------------|----------------------|-------|
| simulate-water-propulsion.js | Planned | Implemented | From simulate-mobile-pump.js |
| testing-water-propulsion.js | Planned | Implemented | From testing-mobile-pump.js |
| command-water-propulsion.js | Planned | Implemented | From command-water-pump.js |
| DeviceTemplateSeeder entry | Planned | Implemented | After MOBILE_PUMP_v1 |
| devices-template.js entry | Planned | Implemented | After MOBILE_PUMP_v1 |
| function-mapping.json entries | Planned | Implemented | 3 new entries |
| flows.json nodes + wiring | Planned | Implemented | 3 nodes, 3 switch routes |
| PHPUnit test | Planned | Implemented | 3 tests in Seed/ directory |
| DeviceTemplateFactory builder | Not planned | Added | `waterPropulsion()` state — follows existing convention |
| Command node outputs: 2 | Not specified | Implemented | Critical detail missing from PRP |
| Cross-wire pattern | Not specified | Implemented | Simulate switch → testing node, vice versa |
| Group height expansion | Mentioned | Implemented | Calculated: 542→571, 502→531, 312→351 |

## Quality Metrics

| Metric | Target | Actual | Status |
|--------|--------|--------|--------|
| PHPUnit tests | All pass | 293 passed (783 assertions) | Pass |
| New tests | >0 | 3 (seeder, sensors, factory) | Pass |
| npm run sync | No errors | 43 nodes synced | Pass |
| Measurement naming | PROPULSION | Verified: 0 MOBILE_PUMP/WATER_PUMP leaks | Pass |
| Cross-wire correctness | Match existing pattern | Verified: simulate→testing, testing→simulate | Pass |
| Command node outputs | 2 (ACK + data_stream) | 2 | Pass |
| Switch outputs | 7, 7, 5 | 7, 7, 5 | Pass |

## Lessons Learned

### What Worked

1. **Validation report caught critical errors** — The switch output counts (PRP said 12→13/11→12, actual was 6→7/6→7) would have caused wrong wire index calculations if followed blindly.
2. **Cross-referencing function-mapping.json** — Revealed the cross-wire pattern (simulate switch → testing files and vice versa) which the PRP didn't document.
3. **TDD approach** — Writing the PHPUnit test first confirmed the seeder/factory worked before touching JS/flows.
4. **Script-based flows.json modification** — Using a Node.js script to modify flows.json was much safer than manual JSON editing.
5. **Existing codebase patterns** — Duplicating from MOBILE_PUMP (simulate/testing) and WATER_PUMP (command) was straightforward since the patterns are well-established.

### What Didn't Work

1. **PRP switch output counts were wrong** — The PRP author likely counted rules from a different version of flows.json or miscounted. This is the most dangerous type of error because it looks precise and authoritative.
2. **PRP test file path was wrong** — Referenced `web-ui/tests/Feature/DeviceTemplateSeederTest.php` which doesn't exist. Used `Seed/` subdirectory to match `SeedCctvTest.php`.
3. **PRP didn't specify cross-wire pattern** — The naming is confusing (simulate switch routes to testing files). Without investigating, this would have been wired wrong.
4. **PRP didn't specify command node outputs: 2** — All command nodes need 2 outputs (ACK + data_stream). Missing this would produce a node with 1 output that can't trigger data_stream.
5. **PRP didn't specify wire targets** — Needed to discover `969a0387a3fa9351` (ACK), `a178891a514b1d9f` (data_stream), `3f8c4247c66f8e1f` (MQTT publish) from existing nodes.
6. **`seed:from-files --force` wipes DeviceTemplateSeeder data** — The deploy→seed cycle cleared the new template because the config file didn't have it yet. Required re-seeding templates after `seed:from-files`.

### Add to Future PRPs

1. **Always verify switch node output counts** from the actual flows.json, not from memory or docs.
2. **Document wire targets explicitly** for all new nodes — readers shouldn't need to reverse-engineer from existing nodes.
3. **Document cross-wire pattern** in the project's CLAUDE.md — it's a codebase-specific convention that's not obvious.
4. **Include `outputs` property** for all new function nodes (1 for simulate/testing, 2 for command).
5. **Include factory state builder** when adding templates — every template has one, it's not optional.
6. **Test file paths must be verified** against existing directory structure before including in PRP.

## PRP Template Improvements

- [ ] Add "Wire Targets" column to node creation tables (not just node ID, group, x, y)
- [ ] Add "Outputs" column to node creation tables
- [ ] Require switch node state verification step: "Run `node -e` to confirm current outputs/rules count"
- [ ] Add factory state builder as a standard step when adding device templates
- [ ] Add "Seed Order" note: after seed:from-files, DeviceTemplateSeeder must re-run for new templates

## Files Inventory

### Created (4)
- `functions/simulate-water-propulsion.js` (344 lines — realistic simulation from mobile pump)
- `functions/testing-water-propulsion.js` (344 lines — fixed data simulation from mobile pump)
- `functions/command-water-propulsion.js` (445 lines — command handler from water pump)
- `web-ui/tests/Feature/Seed/SeedWaterPropulsionTest.php` (63 lines — 3 tests)

### Modified (6)
- `web-ui/database/seeders/DeviceTemplateSeeder.php` (+21 lines — WATER_PROPULSION_v1 entry)
- `web-ui/database/factories/DeviceTemplateFactory.php` (+25 lines — waterPropulsion() state)
- `functions/devices-template.js` (+21 lines — WATER_PROPULSION_v1 template)
- `functions/function-mapping.json` (+15 lines — 3 new entries)
- `flows/flows.json` (3 new function nodes, 3 switch routes expanded, 3 group heights)
- `config/managed_config.json` (updated via deploy — 8 templates, 20 stations)

## Effort

- Phases completed: 7/7
- Tasks completed: 7/7
- Retries on validation gates: 0
- User interventions needed: 0 (during implementation), 1 (deploy cycle for testing)
- Validation fixes applied from review: 5 (switch counts, test path, factory builder, wire targets, command outputs)
