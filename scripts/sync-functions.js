#!/usr/bin/env node

/**
 * Sync Functions Script
 *
 * This script synchronizes JavaScript function files back into the Node-RED flow JSON file.
 * It reads all .js files from the functions/ directory and updates the corresponding
 * function nodes in flows.json while preserving all other node properties.
 */

const fs = require('fs');
const path = require('path');

const FLOW_FILE = path.join(__dirname, '..', 'flows', 'flows.json');
const FUNCTIONS_DIR = path.join(__dirname, '..', 'functions');
const MAPPING_FILE = path.join(FUNCTIONS_DIR, 'function-mapping.json');

/**
 * Extract node ID from the header comment of a .js file
 */
function extractNodeIdFromFile(content) {
    const match = content.match(/\* Node ID: ([a-f0-9]+)/);
    return match ? match[1] : null;
}

/**
 * Extract the JavaScript code from a .js file (without the header comment)
 */
function extractFunctionCode(content) {
    // Remove the header comment block (/** ... */)
    const withoutHeader = content.replace(/^\/\*\*[\s\S]*?\*\/\s*\n/, '');
    return withoutHeader.trimEnd();
}

/**
 * Main sync function
 */
function syncFunctions() {
    console.log('🔄 Starting sync process...\n');

    // Check if files exist
    if (!fs.existsSync(FLOW_FILE)) {
        console.error(`❌ Error: Flow file not found: ${FLOW_FILE}`);
        process.exit(1);
    }

    if (!fs.existsSync(MAPPING_FILE)) {
        console.error(`❌ Error: Mapping file not found: ${MAPPING_FILE}`);
        process.exit(1);
    }

    // Load the flow JSON
    const flowContent = fs.readFileSync(FLOW_FILE, 'utf8');
    const flow = JSON.parse(flowContent);

    // Load the mapping
    const mapping = JSON.parse(fs.readFileSync(MAPPING_FILE, 'utf8'));

    let updatedCount = 0;
    let errorCount = 0;

    // Process each JavaScript file
    for (const [filename, metadata] of Object.entries(mapping)) {
        const jsFilePath = path.join(FUNCTIONS_DIR, filename);

        if (!fs.existsSync(jsFilePath)) {
            console.warn(`⚠️  Warning: File not found: ${filename}`);
            continue;
        }

        try {
            // Read the JavaScript file
            const jsContent = fs.readFileSync(jsFilePath, 'utf8');

            // Extract node ID and function code
            const nodeId = extractNodeIdFromFile(jsContent);
            if (!nodeId) {
                console.error(`❌ Error: Could not extract Node ID from ${filename}`);
                errorCount++;
                continue;
            }

            const functionCode = extractFunctionCode(jsContent);

            // Find the corresponding node in the flow
            const nodeIndex = flow.findIndex(node => node.id === nodeId);
            if (nodeIndex === -1) {
                console.error(`❌ Error: Node ID ${nodeId} not found in flow (${filename})`);
                errorCount++;
                continue;
            }

            // Update the function code in the flow (JSON.stringify will handle escaping)
            flow[nodeIndex].func = functionCode;

            console.log(`✅ Updated: ${filename} → Node ID: ${nodeId}`);
            updatedCount++;

        } catch (error) {
            console.error(`❌ Error processing ${filename}:`, error.message);
            errorCount++;
        }
    }

    // Write the updated flow back to the file
    try {
        const updatedFlowContent = JSON.stringify(flow, null, 4);
        fs.writeFileSync(FLOW_FILE, updatedFlowContent, 'utf8');

        console.log(`\n✨ Sync completed successfully!`);
        console.log(`   📝 Updated: ${updatedCount} function nodes`);
        if (errorCount > 0) {
            console.log(`   ⚠️  Errors: ${errorCount}`);
        }
        console.log(`   💾 Flow file updated: ${FLOW_FILE}\n`);

    } catch (error) {
        console.error(`\n❌ Fatal Error: Could not write flow file:`, error.message);
        process.exit(1);
    }
}

// Run the sync
if (require.main === module) {
    syncFunctions();
}

module.exports = { syncFunctions };
