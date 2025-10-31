#!/usr/bin/env node

/**
 * Extract Existing Configuration to config/managed_config.json
 * =============================================================
 *
 * This script extracts the existing configuration from the .js files
 * and creates a config/managed_config.json file for testing purposes.
 *
 * Usage:
 *   node scripts/extract-existing-config.js
 */

const fs = require('fs');
const path = require('path');

// Change to project root directory
process.chdir(path.dirname(__dirname));

/**
 * Log messages to stderr (GMT+7 Bangkok time)
 */
function log(message, level = 'INFO') {
  const now = new Date();
  const timestamp = now.toLocaleString('en-GB', {
    timeZone: 'Asia/Bangkok',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false
  }).replace(',', '');
  const prefix = {
    'INFO': '✓',
    'WARN': '⚠',
    'ERROR': '✗',
    'DEBUG': '→'
  }[level] || '•';

  console.error(`[${timestamp} GMT+7] ${prefix} ${message}`);
}

/**
 * Exit with error
 */
function exitWithError(message, error = null) {
  log(message, 'ERROR');
  if (error) {
    console.error(error);
  }
  process.exit(1);
}

/**
 * Extract JavaScript object from file
 */
function extractJsObject(fileContent, variableName) {
  try {
    // Remove comments and find the variable declaration
    const regex = new RegExp(`const\\s+${variableName}\\s*=\\s*({[\\s\\S]*?});\\s*(?:flow\\.set|$)`, 'm');
    const match = fileContent.match(regex);

    if (!match) {
      throw new Error(`Could not find '${variableName}' declaration in file`);
    }

    // Use eval to parse the JavaScript object (safe here as we control the input)
    // We need to handle Date.now() calls
    const objectString = match[1];
    const sanitized = objectString.replace(/Date\.now\(\)/g, 'null');

    // Create a safe evaluation context
    const evaluated = eval('(' + sanitized + ')');

    return evaluated;
  } catch (error) {
    throw new Error(`Failed to extract ${variableName}: ${error.message}`);
  }
}

/**
 * Main extraction function
 */
function extractConfiguration() {
  log('Starting extraction from existing configuration files', 'INFO');

  // Step 1: Read devices-template.js
  log('Reading devices-template.js...', 'DEBUG');
  let devicesTemplateContent;
  try {
    devicesTemplateContent = fs.readFileSync('functions/devices-template.js', 'utf8');
  } catch (error) {
    exitWithError('Failed to read functions/devices-template.js', error);
  }

  // Step 2: Extract device_templates
  log('Extracting device templates...', 'DEBUG');
  let deviceTemplates;
  try {
    deviceTemplates = extractJsObject(devicesTemplateContent, 'device_templates');
  } catch (error) {
    exitWithError('Failed to extract device templates', error);
  }

  // Add template_name to each template (for UI display)
  Object.keys(deviceTemplates).forEach(templateId => {
    if (!deviceTemplates[templateId].template_name) {
      // Generate a readable name from the template ID
      deviceTemplates[templateId].template_name = templateId
        .replace(/_v\d+$/, '')
        .split('_')
        .map(word => word.charAt(0) + word.slice(1).toLowerCase())
        .join(' ') + ' v' + deviceTemplates[templateId].version;
    }
  });

  log(`Extracted ${Object.keys(deviceTemplates).length} device templates`, 'INFO');

  // Step 3: Read stations-configuration.js
  log('Reading stations-configuration.js...', 'DEBUG');
  let stationsConfigContent;
  try {
    stationsConfigContent = fs.readFileSync('functions/stations-configuration.js', 'utf8');
  } catch (error) {
    exitWithError('Failed to read functions/stations-configuration.js', error);
  }

  // Step 4: Extract stations
  log('Extracting stations configuration...', 'DEBUG');
  let stations;
  try {
    stations = extractJsObject(stationsConfigContent, 'stations');
  } catch (error) {
    exitWithError('Failed to extract stations', error);
  }

  // Remove updated_at (will be added by conversion script as Date.now())
  Object.keys(stations).forEach(stationId => {
    delete stations[stationId].updated_at;

    // Add station_name if not present
    if (!stations[stationId].station_name) {
      stations[stationId].station_name = stationId.toUpperCase();
    }

    // Add device_name to each device if not present
    stations[stationId].devices.forEach(device => {
      if (!device.device_name) {
        device.device_name = `${device.template} - ${device.commu_id}`;
      }
    });
  });

  log(`Extracted ${Object.keys(stations).length} stations`, 'INFO');

  // Calculate total devices
  const totalDevices = Object.values(stations).reduce(
    (sum, station) => sum + station.devices.length,
    0
  );
  log(`Total devices: ${totalDevices}`, 'INFO');

  // Step 5: Create managed_config.json structure
  const managedConfig = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Extraction Script (from existing files)'
    },
    device_templates: deviceTemplates,
    stations: stations
  };

  // Step 6: Write to managed_config.json
  log('Writing managed_config.json...', 'DEBUG');
  try {
    fs.writeFileSync(
      'config/managed_config.json',
      JSON.stringify(managedConfig, null, 2),
      'utf8'
    );
    log('Created managed_config.json', 'INFO');
  } catch (error) {
    exitWithError('Failed to write managed_config.json', error);
  }

  // Step 7: Summary
  log('Extraction completed successfully!', 'INFO');
  log('Summary:', 'INFO');
  log(`  - Device Templates: ${Object.keys(deviceTemplates).length}`, 'INFO');
  log(`  - Stations: ${Object.keys(stations).length}`, 'INFO');
  log(`  - Total Devices: ${totalDevices}`, 'INFO');
  log('  - Output: managed_config.json', 'INFO');
}

// Main execution
if (require.main === module) {
  try {
    extractConfiguration();
  } catch (error) {
    exitWithError('Unexpected error during extraction', error);
  }
}

module.exports = { extractConfiguration };
