#!/usr/bin/env node

/**
 * Test Suite for convert-json-to-configuration.js
 * ================================================
 *
 * This script tests various scenarios to ensure the conversion script
 * works correctly and validates inputs properly.
 */

const fs = require('fs');
const { execSync } = require('child_process');
const path = require('path');

// ANSI color codes for output
const colors = {
  reset: '\x1b[0m',
  green: '\x1b[32m',
  red: '\x1b[31m',
  yellow: '\x1b[33m',
  blue: '\x1b[34m',
  cyan: '\x1b[36m'
};

// Test results tracker
const results = {
  passed: 0,
  failed: 0,
  tests: []
};

/**
 * Print test header
 */
function printHeader(title) {
  console.log('\n' + colors.cyan + '='.repeat(60) + colors.reset);
  console.log(colors.cyan + title + colors.reset);
  console.log(colors.cyan + '='.repeat(60) + colors.reset + '\n');
}

/**
 * Print test result
 */
function printResult(name, passed, message = '') {
  const icon = passed ? '[PASS]' : '[FAIL]';
  const color = passed ? colors.green : colors.red;
  console.log(`${color}${icon} ${name}${colors.reset}`);
  if (message) {
    console.log(`  ${color}${message}${colors.reset}`);
  }

  results.tests.push({ name, passed, message });
  if (passed) {
    results.passed++;
  } else {
    results.failed++;
  }
}

/**
 * Run conversion script
 */
function runConversion(inputFile) {
  try {
    const output = execSync(`node scripts/convert-json-to-configuration.js ${inputFile}`, {
      encoding: 'utf8',
      cwd: process.cwd()
    });
    return { success: true, output };
  } catch (error) {
    return { success: false, output: error.stdout || error.stderr || error.message };
  }
}

/**
 * Create test config file
 */
function createTestConfig(filename, config) {
  const testDir = 'test-configs';
  if (!fs.existsSync(testDir)) {
    fs.mkdirSync(testDir);
  }
  const filePath = path.join(testDir, filename);
  fs.writeFileSync(filePath, JSON.stringify(config, null, 2));
  return filePath;
}

/**
 * Clean up test files
 */
function cleanup() {
  const testDir = 'test-configs';
  if (fs.existsSync(testDir)) {
    fs.rmSync(testDir, { recursive: true });
  }
}

/**
 * Test 1: Valid Configuration
 */
function testValidConfiguration() {
  printHeader('TEST 1: Valid Configuration');

  const result = runConversion('managed_config.example.json');

  if (result.success) {
    printResult('Valid config should convert successfully', true);

    // Check if output files exist
    const devicesExists = fs.existsSync('functions/devices-template.js');
    const stationsExists = fs.existsSync('functions/stations-configuration.js');

    printResult('devices-template.js should be created', devicesExists);
    printResult('stations-configuration.js should be created', stationsExists);

    // Check if files have content
    if (devicesExists && stationsExists) {
      const devicesContent = fs.readFileSync('functions/devices-template.js', 'utf8');
      const stationsContent = fs.readFileSync('functions/stations-configuration.js', 'utf8');

      printResult('devices-template.js should have content', devicesContent.length > 100);
      printResult('stations-configuration.js should have content', stationsContent.length > 100);

      // Check for Node-RED headers
      const hasDevicesHeader = devicesContent.includes('Node ID: 47db918f1534ce44');
      const hasStationsHeader = stationsContent.includes('Node ID: 342eaa418db1a479');

      printResult('devices-template.js should have Node-RED header', hasDevicesHeader);
      printResult('stations-configuration.js should have Node-RED header', hasStationsHeader);

      // Check for flow.set() calls
      const hasDevicesFlowSet = devicesContent.includes('flow.set("_device_templates"');
      const hasStationsFlowSet = stationsContent.includes('flow.set("_stations"');

      printResult('devices-template.js should set flow context', hasDevicesFlowSet);
      printResult('stations-configuration.js should set flow context', hasStationsFlowSet);
    }
  } else {
    printResult('Valid config should convert successfully', false, result.output);
  }
}

/**
 * Test 2: Missing Meta Field
 */
function testMissingMeta() {
  printHeader('TEST 2: Missing Meta Field');

  const config = {
    device_templates: {},
    stations: {}
  };

  const testFile = createTestConfig('missing-meta.json', config);
  const result = runConversion(testFile);

  printResult('Should fail with missing meta', !result.success);

  if (!result.success) {
    const hasMissingMetaError = result.output.includes('Missing "meta" object');
    printResult('Should show missing meta error', hasMissingMetaError,
                hasMissingMetaError ? '' : 'Expected: Missing "meta" object');
  }
}

/**
 * Test 3: Invalid Template Reference
 */
function testInvalidTemplateReference() {
  printHeader('TEST 3: Invalid Template Reference');

  const config = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Test'
    },
    device_templates: {
      WATER_GATE_v1: {
        measurement: 'WATER_GATE',
        type: null,
        version: 1,
        sensors: {}
      }
    },
    stations: {
      teststation: {
        devices: [
          {
            template: 'NONEXISTENT_TEMPLATE',
            id: 'test-001',
            commu_id: '001-TEST',
            offline: false,
            offline_sensors: []
          }
        ],
        mqtt_targets: ['test'],
        simulate_mode: true
      }
    }
  };

  const testFile = createTestConfig('invalid-template.json', config);
  const result = runConversion(testFile);

  printResult('Should fail with invalid template reference', !result.success);

  if (!result.success) {
    const hasTemplateError = result.output.includes('Template "NONEXISTENT_TEMPLATE" not found');
    printResult('Should show template not found error', hasTemplateError);
  }
}

/**
 * Test 4: Invalid Time Format
 */
function testInvalidTimeFormat() {
  printHeader('TEST 4: Invalid Time Format');

  const config = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Test'
    },
    device_templates: {
      WATER_LEVEL_SENSOR_v1: {
        measurement: 'MEASUREMENT_DEVICE',
        type: 'WATER_LEVEL',
        version: 1,
        sensors: {
          SENSOR_WATER_LEVEL: { min: 0, max: 10 }
        }
      }
    },
    stations: {
      teststation: {
        devices: [
          {
            template: 'WATER_LEVEL_SENSOR_v1',
            id: 'test-001',
            commu_id: '001-WATERLEVEL',
            override_sensors: {
              SENSOR_WATER_LEVEL: {
                situation: [
                  { from: '7:00', to: '11:00', case: 'up' }  // Invalid: should be 07:00
                ]
              }
            },
            offline: false,
            offline_sensors: []
          }
        ],
        mqtt_targets: ['test'],
        simulate_mode: true
      }
    }
  };

  const testFile = createTestConfig('invalid-time.json', config);
  const result = runConversion(testFile);

  printResult('Should fail with invalid time format', !result.success);

  if (!result.success) {
    const hasTimeError = result.output.includes("Invalid 'from' time") ||
                        result.output.includes("Invalid 'to' time");
    printResult('Should show invalid time error', hasTimeError);
  }
}

/**
 * Test 5: Uppercase Station ID
 */
function testUppercaseStationId() {
  printHeader('TEST 5: Uppercase Station ID');

  const config = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Test'
    },
    device_templates: {
      WATER_GATE_v1: {
        measurement: 'WATER_GATE',
        type: null,
        version: 1,
        sensors: {}
      }
    },
    stations: {
      TestStation001: {  // Invalid: should be lowercase
        devices: [],
        mqtt_targets: ['test'],
        simulate_mode: true
      }
    }
  };

  const testFile = createTestConfig('uppercase-station.json', config);
  const result = runConversion(testFile);

  printResult('Should fail with uppercase station ID', !result.success);

  if (!result.success) {
    const hasStationError = result.output.includes('Station ID must be lowercase');
    printResult('Should show lowercase station error', hasStationError);
  }
}

/**
 * Test 6: Missing Required Device Fields
 */
function testMissingDeviceFields() {
  printHeader('TEST 6: Missing Required Device Fields');

  const config = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Test'
    },
    device_templates: {
      WATER_GATE_v1: {
        measurement: 'WATER_GATE',
        type: null,
        version: 1,
        sensors: {}
      }
    },
    stations: {
      teststation: {
        devices: [
          {
            // Missing: template, id, commu_id, offline, offline_sensors
          }
        ],
        mqtt_targets: ['test'],
        simulate_mode: true
      }
    }
  };

  const testFile = createTestConfig('missing-device-fields.json', config);
  const result = runConversion(testFile);

  printResult('Should fail with missing device fields', !result.success);

  if (!result.success) {
    const hasMissingFieldError = result.output.includes('Missing template field') ||
                                  result.output.includes('Missing id field') ||
                                  result.output.includes('Missing commu_id field');
    printResult('Should show missing field errors', hasMissingFieldError);
  }
}

/**
 * Test 7: Invalid Boolean Type
 */
function testInvalidBooleanType() {
  printHeader('TEST 7: Invalid Boolean Type');

  const config = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Test'
    },
    device_templates: {
      WATER_GATE_v1: {
        measurement: 'WATER_GATE',
        type: null,
        version: 1,
        sensors: {}
      }
    },
    stations: {
      teststation: {
        devices: [
          {
            template: 'WATER_GATE_v1',
            id: 'test-001',
            commu_id: '001-GATE',
            offline: 'false',  // Invalid: should be boolean, not string
            offline_sensors: []
          }
        ],
        mqtt_targets: ['test'],
        simulate_mode: 'true'  // Invalid: should be boolean, not string
      }
    }
  };

  const testFile = createTestConfig('invalid-boolean.json', config);
  const result = runConversion(testFile);

  printResult('Should fail with invalid boolean type', !result.success);

  if (!result.success) {
    const hasBooleanError = result.output.includes('must be a boolean');
    printResult('Should show boolean type error', hasBooleanError);
  }
}

/**
 * Test 8: Empty Configuration
 */
function testEmptyConfiguration() {
  printHeader('TEST 8: Empty Configuration (Valid Edge Case)');

  const config = {
    meta: {
      version: '1.0.0',
      exported_at: new Date().toISOString(),
      exported_by: 'Test'
    },
    device_templates: {},
    stations: {}
  };

  const testFile = createTestConfig('empty-config.json', config);
  const result = runConversion(testFile);

  printResult('Should succeed with empty but valid config', result.success);

  if (result.success) {
    const hasZeroTemplates = result.output.includes('Device Templates: 0');
    const hasZeroStations = result.output.includes('Stations: 0');
    printResult('Should report 0 templates', hasZeroTemplates);
    printResult('Should report 0 stations', hasZeroStations);
  }
}

/**
 * Print final summary
 */
function printSummary() {
  console.log('\n' + colors.cyan + '='.repeat(60) + colors.reset);
  console.log(colors.cyan + 'TEST SUMMARY' + colors.reset);
  console.log(colors.cyan + '='.repeat(60) + colors.reset + '\n');

  console.log(`Total Tests: ${results.passed + results.failed}`);
  console.log(`${colors.green}Passed: ${results.passed}${colors.reset}`);
  console.log(`${colors.red}Failed: ${results.failed}${colors.reset}`);

  const percentage = results.passed + results.failed > 0
    ? Math.round((results.passed / (results.passed + results.failed)) * 100)
    : 0;

  console.log(`\nSuccess Rate: ${percentage}%\n`);

  if (results.failed > 0) {
    console.log(colors.red + 'Failed Tests:' + colors.reset);
    results.tests.filter(t => !t.passed).forEach(t => {
      console.log(`  ${colors.red}[FAIL] ${t.name}${colors.reset}`);
      if (t.message) {
        console.log(`    ${t.message}`);
      }
    });
    console.log('');
  }
}

/**
 * Main test runner
 */
function main() {
  console.log(colors.blue + '\nRunning Conversion Script Tests\n' + colors.reset);

  try {
    // Run all tests
    testValidConfiguration();
    testMissingMeta();
    testInvalidTemplateReference();
    testInvalidTimeFormat();
    testUppercaseStationId();
    testMissingDeviceFields();
    testInvalidBooleanType();
    testEmptyConfiguration();

    // Print summary
    printSummary();

    // Exit with appropriate code
    process.exit(results.failed > 0 ? 1 : 0);

  } catch (error) {
    console.error(colors.red + '\n[FAIL] Test suite failed with error:' + colors.reset);
    console.error(error);
    process.exit(1);
  } finally {
    // Clean up test files
    cleanup();
  }
}

// Run tests
if (require.main === module) {
  main();
}

module.exports = { main };
