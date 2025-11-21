#!/usr/bin/env python3
"""
Merge new command registry nodes from flows.json into flows.json.bak
to create final flows.json with correct node IDs and tab placement
"""

import json
import sys
from pathlib import Path

# Node IDs to extract from flows.json
NODE_IDS_TO_EXTRACT = [
    "a576d44e5de621e4",  # Command Registry Checker
    "fae20ec92f6ee980",  # Registry Cleanup function
    "ad64444619fa30dd"   # Cleanup the Command Registry (inject)
]

def main():
    # Paths
    flows_dir = Path(__file__).parent.parent / "flows"
    flows_current = flows_dir / "flows.json"
    flows_backup = flows_dir / "flows.json.bak"
    flows_output = flows_dir / "flows.json"

    print("Reading flows.json...")
    with open(flows_current, 'r', encoding='utf-8') as f:
        current_flow = json.load(f)

    print("Reading flows.json.bak...")
    with open(flows_backup, 'r', encoding='utf-8') as f:
        backup_flow = json.load(f)

    # Find the main tab ID from backup
    main_tab_id = None
    for node in backup_flow:
        if isinstance(node, dict) and node.get('type') == 'tab':
            main_tab_id = node.get('id')
            print(f"  ✓ Found main tab: {node.get('label', 'N/A')} (ID: {main_tab_id})")
            break

    if not main_tab_id:
        print("⚠️  Error: Could not find main tab in backup file!")
        sys.exit(1)

    # Extract nodes from current flow and apply fixes
    nodes_to_add = []
    for node in current_flow:
        if isinstance(node, dict) and node.get('id') in NODE_IDS_TO_EXTRACT:
            # Fix tab ID to match main flow
            original_tab = node.get('z')
            node['z'] = main_tab_id

            # Fix specific node configurations
            node_id = node.get('id')

            # Fix Command Registry Checker wiring
            if node_id == 'a576d44e5de621e4':
                original_wires = node.get('wires', [[]])
                node['wires'] = [['67041285b5593841']]  # Output to "by Measurement" switch
                print(f"  ✓ Found node: {node.get('id')} - {node.get('name', 'N/A')}")
                print(f"    → Updated wiring: {original_wires} → [['67041285b5593841']]")

            # Fix Registry Cleanup function group
            elif node_id == 'fae20ec92f6ee980':
                original_group = node.get('g')
                node['g'] = '286ccbc7b3e57d5b'  # Same group as Global utilities function
                print(f"  ✓ Found node: {node.get('id')} - {node.get('name', 'N/A')}")
                print(f"    → Updated group: {original_group} → 286ccbc7b3e57d5b")

            # Fix Cleanup inject node group
            elif node_id == 'ad64444619fa30dd':
                original_group = node.get('g')
                node['g'] = '286ccbc7b3e57d5b'  # Same group as Registry Cleanup function
                print(f"  ✓ Found node: {node.get('id')} - {node.get('name', 'N/A')}")
                print(f"    → Updated group: {original_group} → 286ccbc7b3e57d5b")
            else:
                print(f"  ✓ Found node: {node.get('id')} - {node.get('name', 'N/A')}")

            if original_tab != main_tab_id:
                print(f"    → Updated tab ID: {original_tab} → {main_tab_id}")

            nodes_to_add.append(node)

    if len(nodes_to_add) != len(NODE_IDS_TO_EXTRACT):
        print(f"\n⚠️  Warning: Expected {len(NODE_IDS_TO_EXTRACT)} nodes, found {len(nodes_to_add)}")
        found_ids = [n.get('id') for n in nodes_to_add]
        missing_ids = [nid for nid in NODE_IDS_TO_EXTRACT if nid not in found_ids]
        if missing_ids:
            print(f"  Missing nodes: {', '.join(missing_ids)}")

    # Check if nodes already exist in backup
    backup_node_ids = [n.get('id') for n in backup_flow if isinstance(n, dict)]
    existing_in_backup = [n for n in nodes_to_add if n.get('id') in backup_node_ids]

    if existing_in_backup:
        print(f"\n⚠️  Warning: {len(existing_in_backup)} nodes already exist in backup:")
        for node in existing_in_backup:
            print(f"  - {node.get('id')} - {node.get('name', 'N/A')}")
        print("  These will be skipped to avoid duplicates.")
        nodes_to_add = [n for n in nodes_to_add if n.get('id') not in backup_node_ids]

    # Update existing node wiring in backup flow
    # "Split Command" (a6262e58c30f38c4) should wire to Command Registry Checker
    for node in backup_flow:
        if isinstance(node, dict) and node.get('id') == 'a6262e58c30f38c4':
            original_wires = node.get('wires', [[]])
            node['wires'] = [['a576d44e5de621e4']]  # Wire to Command Registry Checker
            print(f"\n  ✓ Updated wiring for 'Split Command' (a6262e58c30f38c4):")
            print(f"    {original_wires} → [['a576d44e5de621e4']]")
            break

    # Expand group 286ccbc7b3e57d5b to include Registry Cleanup nodes
    for node in backup_flow:
        if isinstance(node, dict) and node.get('id') == '286ccbc7b3e57d5b':
            original_height = node.get('h', 152)
            node['h'] = 232  # Expand from 152 to 232 to include y=1540 nodes
            print(f"\n  ✓ Expanded group '286ccbc7b3e57d5b' height:")
            print(f"    {original_height} → 232 (to include Registry Cleanup nodes)")
            break

    # Merge: backup + new nodes
    merged_flow = backup_flow + nodes_to_add

    print(f"\nMerging flows:")
    print(f"  Backup flow: {len(backup_flow)} nodes")
    print(f"  New nodes:   {len(nodes_to_add)} nodes")
    print(f"  Final flow:  {len(merged_flow)} nodes")

    # Save as new flows.json
    print(f"\nWriting to {flows_output}...")
    with open(flows_output, 'w', encoding='utf-8') as f:
        json.dump(merged_flow, f, indent=4)

    print("✓ Successfully created new flows.json")
    print(f"✓ All nodes are now on tab: {main_tab_id}")
    print("\nNext steps:")
    print("  1. Run: npm run sync")
    print("  2. Import flows/flows.json in Node-RED")
    print("  3. Deploy and test")

if __name__ == '__main__':
    main()
