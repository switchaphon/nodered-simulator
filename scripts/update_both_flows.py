#!/usr/bin/env python3
"""
Update both Command WATER_PUMP and Command WATER_GATE functions in flows/simulator_flow.json
"""
import json
import os

# Change to project root directory
os.chdir(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

# Read the new function codes
with open('functions/command-water-pump.js', 'r') as f:
    pump_code = f.read()
    # Remove the header comment (first 6 lines)
    pump_code = '\n'.join(pump_code.split('\n')[7:])

with open('functions/command-water-gate.js', 'r') as f:
    gate_code = f.read()
    # Remove the header comment (first 6 lines)
    gate_code = '\n'.join(gate_code.split('\n')[7:])

# Read the flow JSON
with open('flows/simulator_flow.json', 'r') as f:
    flow = json.load(f)

# Find and update both nodes
pump_updated = False
gate_updated = False

for node in flow:
    if node.get('type') == 'function':
        if node.get('name') == 'Command WATER_PUMP':
            print(f"Found node: {node['name']} (ID: {node['id']})")
            node['func'] = pump_code
            pump_updated = True
            print("✓ Updated WATER_PUMP function code")

        elif node.get('name') == 'Command WATER_GATE':
            print(f"Found node: {node['name']} (ID: {node['id']})")
            node['func'] = gate_code
            gate_updated = True
            print("✓ Updated WATER_GATE function code")

if pump_updated and gate_updated:
    # Write back to the file
    with open('flows/simulator_flow.json', 'w') as f:
        json.dump(flow, f, indent=4)
    print("✓ Saved flows/simulator_flow.json with BOTH updates")
else:
    if not pump_updated:
        print("✗ Could not find 'Command WATER_PUMP' function node")
    if not gate_updated:
        print("✗ Could not find 'Command WATER_GATE' function node")
    exit(1)
