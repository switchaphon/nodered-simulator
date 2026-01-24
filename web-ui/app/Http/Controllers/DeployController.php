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

            // Determine output path (shared volume for Docker, local for dev)
            $sharedPath = '/shared-data/managed_config.json';
            $localPath = $basePath . '/config/managed_config.json';

            // Use shared volume if available, otherwise use local path
            if (is_dir('/shared-data')) {
                $outputPath = $sharedPath;
            } else {
                $outputPath = $localPath;
            }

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

            // Step 1: Export database to JSON (to shared volume)
            $logs[] = 'Step 1: Exporting database to managed_config.json...';
            $config = $this->exportToJson();

            // Determine output path (shared volume for Docker, local for dev)
            $sharedPath = '/shared-data/managed_config.json';
            $localPath = $basePath . '/config/managed_config.json';
            $outputPath = is_dir('/shared-data') ? $sharedPath : $localPath;

            File::put($outputPath, json_encode($config, JSON_PRETTY_PRINT));
            $logs[] = '✓ Exported ' . count($config['stations']) . ' stations, ' . count($config['device_templates']) . ' templates';
            $logs[] = '  → ' . $outputPath;

            // Note: With the new runtime config loading architecture, Node-RED reads
            // managed_config.json directly at startup/reload. We no longer need to:
            // - Convert JSON to JS files
            // - Sync JS files to flows.json
            // The config is loaded dynamically when Node-RED reloads flows.

            // Step 2: Trigger Node-RED config reload
            $nodeRedUrl = env('NODERED_API_URL', 'http://nodered:1880');
            $logs[] = 'Step 2: Triggering Node-RED config reload...';

            // Note: The new runtime config loading in Node-RED will automatically
            // pick up the updated managed_config.json when flows are reloaded.
            // We trigger a flow reload via the Node-RED Admin API.

            if ($request->input('reload_nodered', true)) {
                try {
                    $ch = curl_init($nodeRedUrl . '/flows');
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Content-Type: application/json',
                        'Node-RED-Deployment-Type: reload'
                    ]);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
                    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $error = curl_error($ch);
                    curl_close($ch);

                    if ($httpCode >= 200 && $httpCode < 300) {
                        $logs[] = '✓ Node-RED config reload triggered successfully';
                    } else {
                        $logs[] = '⚠ Node-RED reload returned HTTP ' . $httpCode;
                        if ($error) {
                            $logs[] = '  → ' . $error;
                        }
                    }
                } catch (\Exception $e) {
                    $logs[] = '⚠ Could not reach Node-RED: ' . $e->getMessage();
                }
            } else {
                $logs[] = 'Step 4: Skipped (reload_nodered=false)';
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

    /**
     * Trigger Node-RED config reload without full deploy
     * This reloads flows which causes the runtime config to be re-read
     */
    public function reloadNodeRed()
    {
        try {
            $nodeRedUrl = env('NODERED_API_URL', 'http://nodered:1880');

            $ch = curl_init($nodeRedUrl . '/flows');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Node-RED-Deployment-Type: reload'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($httpCode >= 200 && $httpCode < 300) {
                return response()->json([
                    'success' => true,
                    'message' => 'Node-RED config reload triggered successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Node-RED returned HTTP ' . $httpCode,
                    'error' => $error
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Node-RED reload failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Could not reach Node-RED: ' . $e->getMessage()
            ], 500);
        }
    }
}
