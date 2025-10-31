#!/usr/bin/env python3
"""
Update the Command WATER_PUMP function in flows/simulator_flow.json with the new code
"""
import json
import os

# Change to project root directory
os.chdir(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

# Read the new function code
with open('functions/command-water-pump.js', 'r') as f:
    new_func_code = f.read()

# Remove the header comment (first 6 lines)
lines = new_func_code.split('\n')
new_func_code = '\n'.join(lines[7:])  # Skip the Node ID/Name/Type/Group comment block

# Read the flow JSON
with open('flows/simulator_flow.json', 'r') as f:
    flow = json.load(f)

# Find and update the Command WATER_PUMP node
updated = False
for node in flow:
    if node.get('type') == 'function' and node.get('name') == 'Command WATER_PUMP':
        print(f"Found node: {node['name']} (ID: {node['id']})")
        node['func'] = new_func_code
        updated = True
        print("✓ Updated function code")
        break

if updated:
    # Write back to the file
    with open('flows/simulator_flow.json', 'w') as f:
        json.dump(flow, f, indent=4)
    print("✓ Saved flows/simulator_flow.json")
else:
    print("✗ Could not find 'Command WATER_PUMP' function node")
    exit(1)
