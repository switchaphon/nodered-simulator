<?php

namespace App\Http\Controllers;

use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class DeployController extends Controller
{
    /**
     * Path to the parent directory (nodered-simulator)
     */
    private function getBasePath(): string
    {
        return dirname(base_path());
    }

    /**
     * Export database to managed_config.json
     */
    public function export()
    {
        try {
            $basePath = $this->getBasePath();

            // Export database to JSON
            $config = $this->exportToJson();

            // Write to managed_config.json
            $outputPath = $basePath . '/managed_config.json';
            File::put($outputPath, json_encode($config, JSON_PRETTY_PRINT));

            return response()->json([
                'success' => true,
                'message' => 'Configuration exported successfully',
                'file' => $outputPath,
                'stats' => [
                    'templates' => count($config['device_templates']),
                    'stations' => count($config['stations'])
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Export failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Deploy configuration to Node-RED
     * Steps: Export → Convert → Sync → (Optional) Deploy to Node-RED
     */
    public function deploy(Request $request)
    {
        try {
            $basePath = $this->getBasePath();
            $logs = [];

            // Step 1: Export database to JSON
            $logs[] = 'Step 1: Exporting database to managed_config.json...';
            $config = $this->exportToJson();
            $outputPath = $basePath . '/managed_config.json';
            File::put($outputPath, json_encode($config, JSON_PRETTY_PRINT));
            $logs[] = '✓ Exported ' . count($config['stations']) . ' stations, ' . count($config['device_templates']) . ' templates';

            // Step 2: Convert JSON to JS files
            $logs[] = 'Step 2: Converting JSON to JavaScript files...';
            $convertScript = $basePath . '/scripts/convert-json-to-configuration.js';
            $output = [];
            $returnCode = 0;

            exec("cd " . escapeshellarg($basePath) . " && node " . escapeshellarg($convertScript) . " managed_config.json 2>&1", $output, $returnCode);

            if ($returnCode !== 0) {
                throw new \Exception('Conversion failed: ' . implode("\n", $output));
            }

            $logs[] = '✓ Generated devices-template.js and stations-configuration.js';
            $logs = array_merge($logs, array_map(function($line) {
                return '  ' . $line;
            }, $output));

            // Step 3: Sync JS files to simulator_flow.json
            $logs[] = 'Step 3: Syncing to simulator_flow.json...';
            $syncScript = $basePath . '/scripts/sync-functions.js';
            $output = [];
            $returnCode = 0;

            exec("cd " . escapeshellarg($basePath) . " && node " . escapeshellarg($syncScript) . " 2>&1", $output, $returnCode);

            if ($returnCode !== 0) {
                throw new \Exception('Sync failed: ' . implode("\n", $output));
            }

            $logs[] = '✓ Updated simulator_flow.json';
            $logs = array_merge($logs, array_map(function($line) {
                return '  ' . $line;
            }, $output));

            // Step 4: (Optional) Deploy to Node-RED via API
            $nodeRedUrl = env('NODERED_URL');
            if ($nodeRedUrl && $request->input('deploy_to_nodered', false)) {
                $logs[] = 'Step 4: Deploying to Node-RED...';

                $flowContent = File::get($basePath . '/simulator_flow.json');
                $flows = json_decode($flowContent, true);

                // POST to Node-RED API
                $ch = curl_init($nodeRedUrl . '/flows');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($flows));

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode >= 200 && $httpCode < 300) {
                    $logs[] = '✓ Deployed to Node-RED successfully';
                } else {
                    $logs[] = '⚠ Node-RED deployment failed (HTTP ' . $httpCode . ')';
                }
            } else {
                $logs[] = 'Step 4: Skipped (Node-RED deployment not configured)';
            }

            return response()->json([
                'success' => true,
                'message' => 'Deployment completed successfully',
                'logs' => $logs
            ]);

        } catch (\Exception $e) {
            Log::error('Deployment failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Deployment failed: ' . $e->getMessage(),
                'logs' => $logs ?? []
            ], 500);
        }
    }

    /**
     * Export database to managed_config.json format
     */
    private function exportToJson(): array
    {
        // Get all templates
        $templates = DeviceTemplate::all()->map(function ($template) {
            return [
                'template_id' => $template->template_id,
                'template_name' => $template->template_name,
                'device_type' => $template->device_type,
                'measurement' => $template->config_json['measurement'] ?? null,
                'type' => $template->config_json['type'] ?? null,
                'version' => $template->config_json['version'] ?? '1.0',
                'sensors' => $template->config_json['sensors'] ?? [],
            ];
        })->keyBy('template_id')->toArray();

        // Get all stations with devices
        $stations = Station::with('devices.deviceTemplate')->get()->map(function ($station) {
            $devices = $station->devices->map(function ($device) {
                $config = [
                    'template' => $device->deviceTemplate->template_id,
                    'id' => $device->device_id,
                    'commu_id' => $device->commu_id,
                    'offline' => $device->is_offline, // Always include offline as boolean
                ];

                // Add overrides if they exist
                if (!empty($device->overrides_json)) {
                    $config = array_merge($config, $device->overrides_json);
                }

                return $config;
            })->toArray();

            return [
                'station_id' => $station->station_id,
                'station_name' => $station->station_name,
                'devices' => $devices,
                'area' => $station->config_json['area'] ?? 10000,
                'runoff' => $station->config_json['runoff'] ?? 0.3,
                'rain_to_rise_delay' => $station->config_json['rain_to_rise_delay'] ?? 15,
                'passive_drainage_rate' => $station->config_json['passive_drainage_rate'] ?? 0.05,
                'simulate_mode' => $station->config_json['simulate_mode'] ?? true,
                'mqtt_targets' => $station->config_json['mqtt_targets'] ?? [],
            ];
        })->keyBy('station_id')->toArray();

        return [
            'meta' => [
                'version' => '1.0',
                'exported_at' => now()->toIso8601String(),
                'exported_by' => 'Laravel Web UI',
            ],
            'device_templates' => $templates,
            'stations' => $stations,
        ];
    }
}
