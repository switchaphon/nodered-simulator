# Conversion Script Documentation

## Overview

The conversion script transforms the master configuration JSON (exported from the Laravel web application) into Node-RED compatible JavaScript configuration files.

## Files Created

1. **MANAGED_CONFIG_SCHEMA.md** - Complete schema documentation for `managed_config.json`
2. **scripts/convert-json-to-configuration.js** - Conversion script (executable)
3. **managed_config.example.json** - Complete working example

## Quick Start

### Basic Usage

```bash
# Convert using default input file (managed_config.json)
node scripts/convert-json-to-configuration.js

# Convert using custom input file
node scripts/convert-json-to-configuration.js path/to/custom-config.json

# Or use it as executable
./scripts/convert-json-to-configuration.js managed_config.example.json
```

### Output

The script generates two files:
- `functions/devices-template.js` - Device template definitions
- `functions/stations-configuration.js` - Station and device configurations

## Features

### Validation

The script validates:
- Required fields are present
- Template references exist in device_templates
- Station IDs are lowercase
- Time formats are valid (HH:MM)
- Device/station/template IDs are unique
- Boolean and numeric values are correct types

### Error Handling

If validation fails, the script:
- Lists all validation errors
- Exits without creating files
- Returns exit code 1

### Logging

The script provides detailed logging:
- `✓` INFO - Successful operations
- `→` DEBUG - Detailed progress
- `⚠` WARN - Warnings
- `✗` ERROR - Errors

### Example Output

```
[2025-10-11T11:44:47.421Z] ✓ Starting conversion from managed_config.example.json
[2025-10-11T11:44:47.430Z] → Reading input file...
[2025-10-11T11:44:47.430Z] → Parsing JSON...
[2025-10-11T11:44:47.430Z] → Validating configuration...
[2025-10-11T11:44:47.430Z] ✓ Validation passed (6 templates, 1 stations)
[2025-10-11T11:44:47.430Z] → Generating devices-template.js...
[2025-10-11T11:44:47.431Z] ✓ Created functions/devices-template.js
[2025-10-11T11:44:47.431Z] → Generating stations-configuration.js...
[2025-10-11T11:44:47.431Z] ✓ Created functions/stations-configuration.js
[2025-10-11T11:44:47.432Z] ✓ Conversion completed successfully!
[2025-10-11T11:44:47.432Z] ✓ Summary:
[2025-10-11T11:44:47.432Z] ✓   - Device Templates: 6
[2025-10-11T11:44:47.432Z] ✓   - Stations: 1
[2025-10-11T11:44:47.432Z] ✓   - Total Devices: 7
```

## managed_config.json Schema

### Structure

```json
{
  "meta": {
    "version": "1.0.0",
    "exported_at": "ISO 8601 timestamp",
    "exported_by": "source name"
  },
  "device_templates": {
    "TEMPLATE_ID": { ... }
  },
  "stations": {
    "station_id": { ... }
  }
}
```

See `MANAGED_CONFIG_SCHEMA.md` for complete schema documentation.

## Integration with Laravel

### Export from SQLite

The Laravel application should:

1. Query the SQLite database
2. Build the `managed_config.json` structure
3. Write to `managed_config.json`

Example PHP code:

```php
$config = [
    'meta' => [
        'version' => '1.0.0',
        'exported_at' => now()->toIso8601String(),
        'exported_by' => 'Web UI Manager'
    ],
    'device_templates' => $this->exportDeviceTemplates(),
    'stations' => $this->exportStations()
];

File::put('managed_config.json', json_encode($config, JSON_PRETTY_PRINT));
```

### Run Conversion

```php
// In Laravel deployment controller
$exitCode = Artisan::call('exec', [
    'command' => 'node scripts/convert-json-to-configuration.js'
]);

if ($exitCode !== 0) {
    throw new \Exception('Conversion failed');
}
```

## Testing

### Validate Example

```bash
# Test with the example file
node scripts/convert-json-to-configuration.js managed_config.example.json

# Check generated files exist
ls -l functions/devices-template.js functions/stations-configuration.js
```

### Validation Examples

**Valid station ID:**
```json
"teststation001": { ... }  // ✓ lowercase
```

**Invalid station ID:**
```json
"TestStation001": { ... }  // ✗ not lowercase
```

**Valid time format:**
```json
{ "from": "07:00", "to": "11:00" }  // ✓ HH:MM format
```

**Invalid time format:**
```json
{ "from": "7:00", "to": "11:00" }   // ✗ must be 07:00
```

## Deployment Pipeline

The full deployment process (as defined in the project brief):

1. **Export:** Laravel exports SQLite → `managed_config.json`
2. **Convert:** Run `convert-json-to-configuration.js`
3. **Sync:** Run `sync-functions.js` to create `simulator_flow.json`
4. **Deploy:** POST `simulator_flow.json` to Node-RED API
5. **Restart:** Trigger Node-RED flow restart

## Important Notes

### Node-RED Headers

The script preserves the exact Node-RED function node headers:

```javascript
/**
 * Node ID: 47db918f1534ce44
 * Node Name: Devices Template
 * Node Type: function
 * Group: 1d04f4be5e191f58
 */
```

**Do not modify these headers** - they're required for the sync script to work.

### Date.now() Handling

The script automatically converts `updated_at` timestamps to `Date.now()` in the generated JavaScript:

```javascript
// In managed_config.json
"updated_at": "2025-10-11T10:30:00.000Z"

// In generated stations-configuration.js
updated_at: Date.now()
```

### Station Names

The `station_name` and `device_name` fields in `managed_config.json` are for UI display only. They're included in the generated files but not used by the simulator logic.

## Troubleshooting

### "Input file not found"

Make sure you're running the script from the project root directory:

```bash
cd /path/to/nodered-simulator
node scripts/convert-json-to-configuration.js
```

### "Template X not found"

A device references a template that doesn't exist in `device_templates`:

```json
{
  "stations": {
    "test001": {
      "devices": [
        {
          "template": "NONEXISTENT_v1"  // ✗ not in device_templates
        }
      ]
    }
  }
}
```

### "Station ID must be lowercase"

Station IDs must be lowercase:

```json
{
  "stations": {
    "Test001": { ... }  // ✗ change to "test001"
  }
}
```

### "Invalid time format"

Time values must be in "HH:MM" format (24-hour):

```json
{ "from": "7:00" }   // ✗ must be "07:00"
{ "from": "07:00" }  // ✓ correct
```

## Future Enhancements

Possible improvements for Phase 2+:

- [ ] Support for partial updates (only update specific stations)
- [ ] Backup before overwrite
- [ ] Dry-run mode (validate without writing)
- [ ] Diff output (show what changed)
- [ ] Support for configuration inheritance
- [ ] Template versioning and migration

## Support

For issues or questions:

1. Check `MANAGED_CONFIG_SCHEMA.md` for schema details
2. Review `managed_config.example.json` for examples
3. Check validation error messages
4. Review generated files for correctness

## Version History

- **v1.0.0** (2025-10-11)
  - Initial release
  - Full validation support
  - Comprehensive error handling
  - Example configuration included
