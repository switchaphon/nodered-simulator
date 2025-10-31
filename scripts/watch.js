#!/usr/bin/env node

/**
 * File Watcher for Automatic Synchronization
 *
 * This script watches the functions/ directory for changes to .js files
 * and automatically runs the sync script to update flow.json
 */

const fs = require('fs');
const path = require('path');
const { syncFunctions } = require('./sync-functions');

const FUNCTIONS_DIR = path.join(__dirname, '..', 'functions');

console.log('👀 Watching for changes in functions/ directory...');
console.log(`📂 Watching: ${FUNCTIONS_DIR}`);
console.log('🛑 Press Ctrl+C to stop\n');

// Debounce timer to avoid multiple syncs for rapid changes
let syncTimeout = null;
const DEBOUNCE_DELAY = 500; // milliseconds

/**
 * Debounced sync function
 */
function debouncedSync(filename) {
    if (syncTimeout) {
        clearTimeout(syncTimeout);
    }

    syncTimeout = setTimeout(() => {
        console.log(`\n📝 Change detected in: ${filename}`);
        console.log('─'.repeat(60));
        syncFunctions();
        console.log('─'.repeat(60));
        console.log('👀 Watching for changes...\n');
    }, DEBOUNCE_DELAY);
}

// Watch the functions directory
fs.watch(FUNCTIONS_DIR, { recursive: false }, (eventType, filename) => {
    // Only process .js files (ignore the mapping.json and other files)
    if (filename && filename.endsWith('.js')) {
        debouncedSync(filename);
    }
});

// Handle graceful shutdown
process.on('SIGINT', () => {
    console.log('\n\n👋 Stopping file watcher...');
    process.exit(0);
});
