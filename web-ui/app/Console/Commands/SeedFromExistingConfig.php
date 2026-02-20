<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedFromExistingConfig extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'seed:from-files
                            {--force : Force seeding without confirmation}
                            {--no-extract : Skip extraction and use existing managed_config.json}
                            {--merge : Merge mode — skip existing stations, only add new ones}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import configuration from existing Node-RED JavaScript files into database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Node-RED Configuration Seeder');
        $this->newLine();

        $mergeMode = $this->option('merge');

        if ($mergeMode) {
            $this->info('Mode: MERGE (skip existing, add new only)');
        }

        // Check if data already exists
        $existingData = DeviceTemplate::count() + Station::count() + Device::count();

        if ($existingData > 0 && !$this->option('force') && !$mergeMode) {
            $this->warn("Database already contains {$existingData} records.");

            if (!$this->confirm('Do you want to clear existing data and re-seed?', false)) {
                $this->info('Seeding cancelled.');
                return 0;
            }
        }

        // Step 1: Extract configuration from JS files
        if (!$this->option('no-extract')) {
            $this->info('Step 1: Extracting configuration from JavaScript files...');

            $noredProjectPath = base_path('..');
            $extractScript = $noredProjectPath . '/scripts/extract-existing-config.js';
            $outputPath = $noredProjectPath . '/managed_config.json';

            if (!file_exists($extractScript)) {
                $this->error("Extraction script not found at: {$extractScript}");
                return 1;
            }

            // Run extraction from the Node-RED project directory
            // Only redirect stdout to capture JSON, let stderr show in console
            $command = "cd \"{$noredProjectPath}\" && node scripts/extract-existing-config.js > managed_config.json";
            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                $this->error('Failed to extract configuration from JS files.');
                $this->error('Output: ' . implode("\n", $output));
                return 1;
            }

            $this->info('Extraction completed successfully.');
        } else {
            $this->info('Step 1: Skipping extraction (using existing managed_config.json)');
        }

        // Step 2: Load and parse managed_config.json
        $this->info('Step 2: Loading configuration JSON...');

        $configPath = base_path('../managed_config.json');

        if (!file_exists($configPath)) {
            $this->error("Configuration file not found at: {$configPath}");
            return 1;
        }

        $configJson = file_get_contents($configPath);
        $config = json_decode($configJson, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Failed to parse JSON: ' . json_last_error_msg());
            return 1;
        }

        // Step 3: Clear existing data (skip in merge mode)
        if ($mergeMode) {
            $this->info('Step 3: Merge mode — keeping existing data.');
        } elseif ($existingData > 0) {
            $this->info('Step 3: Clearing existing data...');

            DB::transaction(function () {
                Device::query()->delete();
                Station::query()->delete();
                DeviceTemplate::query()->delete();
            });

            $this->info('Existing data cleared.');
        } else {
            $this->info('Step 3: No existing data to clear.');
        }

        // Step 4: Import device templates
        $this->info('Step 4: Importing device templates...');

        $templateMap = [];
        $templateSkipped = 0;
        $templateCreated = 0;
        $templateBar = $this->output->createProgressBar(count($config['device_templates']));
        $templateBar->start();

        foreach ($config['device_templates'] as $templateId => $template) {
            if ($mergeMode) {
                $existing = DeviceTemplate::where('template_id', $templateId)->first();
                if ($existing) {
                    $templateMap[$templateId] = $existing->id;
                    $templateSkipped++;
                    $templateBar->advance();
                    continue;
                }
            }

            // Merge extra config keys (e.g., CCTV: ftp_targets, snapshot_interval_minutes)
            $knownTemplateKeys = ['template_id', 'template_name', 'device_type',
                                  'measurement', 'type', 'version', 'sensors'];
            $extraConfig = array_diff_key($template, array_flip($knownTemplateKeys));

            $deviceTemplate = DeviceTemplate::create([
                'template_id' => $templateId,
                'template_name' => $template['template_name'],
                'config_json' => array_merge([
                    'measurement' => $template['measurement'],
                    'type' => $template['type'] ?? null,
                    'version' => $template['version'] ?? '1.0',
                    'sensors' => $template['sensors'] ?? [],
                ], $extraConfig),
            ]);

            $templateMap[$templateId] = $deviceTemplate->id;
            $templateCreated++;
            $templateBar->advance();
        }

        $templateBar->finish();
        $this->newLine();
        if ($mergeMode && $templateSkipped > 0) {
            $this->info("Templates: {$templateCreated} created, {$templateSkipped} skipped (already exist).");
        } else {
            $this->info('Imported ' . count($config['device_templates']) . ' device templates.');
        }

        // Step 5: Import stations and devices
        $this->info('Step 5: Importing stations and devices...');

        $stationCreated = 0;
        $stationSkipped = 0;
        $deviceCount = 0;

        foreach ($config['stations'] as $stationId => $station) {
            // Extract devices before creating station
            $devices = $station['devices'] ?? [];
            unset($station['devices']);

            // In merge mode, skip stations that already exist
            if ($mergeMode) {
                $existing = Station::where('station_code', $stationId)->first();
                if ($existing) {
                    $this->line("  Skipping {$stationId} (already exists)");
                    $stationSkipped++;
                    continue;
                }
            }

            // Create station
            $stationModel = Station::create([
                'station_code' => $stationId,
                'station_id' => (string) \Illuminate\Support\Str::uuid(),
                'station_name' => $station['station_name'] ?? $stationId,
                'config_json' => $station,
                'is_enabled' => $station['enabled'] ?? true,
            ]);

            $stationCreated++;

            // Create devices for this station
            $deviceSkippedInStation = 0;
            foreach ($devices as $device) {
                $templateId = $templateMap[$device['template']] ?? null;

                if (!$templateId) {
                    $this->warn("Template '{$device['template']}' not found for device '{$device['id']}'");
                    continue;
                }

                // In merge mode, skip devices that already exist by device_id (UUID)
                if ($mergeMode && Device::where('device_id', $device['id'])->exists()) {
                    $deviceSkippedInStation++;
                    continue;
                }

                // Prepare overrides JSON — passthrough all non-structural keys
                $structuralKeys = ['template', 'id', 'commu_id', 'device_name', 'offline'];
                $overrides = array_diff_key($device, array_flip($structuralKeys));

                Device::create([
                    'station_id' => $stationModel->id,
                    'device_template_id' => $templateId,
                    'device_id' => $device['id'],
                    'commu_id' => $device['commu_id'],
                    'device_name' => $device['device_name'] ?? $device['commu_id'],
                    'is_offline' => $device['offline'] ?? false,
                    'overrides_json' => !empty($overrides) ? $overrides : null,
                ]);

                $deviceCount++;
            }
            if ($mergeMode && $deviceSkippedInStation > 0) {
                $this->line("  {$stationId}: {$deviceSkippedInStation} devices skipped (already exist)");
            }
        }

        if ($mergeMode) {
            $this->info("Stations: {$stationCreated} created, {$stationSkipped} skipped. Devices: {$deviceCount} created.");
        } else {
            $this->info("Imported {$stationCreated} stations and {$deviceCount} devices.");
        }

        // Summary
        $this->newLine();
        $this->info('Seeding completed successfully!');
        $this->table(
            ['Type', 'Count'],
            [
                ['Device Templates', DeviceTemplate::count()],
                ['Stations', Station::count()],
                ['Devices', Device::count()],
            ]
        );

        return 0;
    }
}
