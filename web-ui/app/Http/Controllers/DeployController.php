<?php

namespace App\Http\Controllers;

use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Services\KubernetesLogService;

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

            // Use shared volume if available and writable, otherwise use local path
            if (is_dir('/shared-data') && is_writable('/shared-data')) {
                $outputPath = $sharedPath;
            } else {
                // Ensure local config directory exists
                $configDir = dirname($localPath);
                if (!is_dir($configDir)) {
                    mkdir($configDir, 0755, true);
                }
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
            if (is_dir('/shared-data') && is_writable('/shared-data')) {
                $outputPath = $sharedPath;
            } else {
                $configDir = dirname($localPath);
                if (!is_dir($configDir)) {
                    mkdir($configDir, 0755, true);
                }
                $outputPath = $localPath;
            }

            File::put($outputPath, json_encode($config, JSON_PRETTY_PRINT));
            $logs[] = '✓ Exported ' . count($config['stations']) . ' stations, ' . count($config['device_templates']) . ' templates';
            $logs[] = '  → ' . $outputPath;

            // Trigger CCTV config reload via HTTP endpoint (instant, no polling delay)
            $cctvReloadUrl = env('CCTV_RELOAD_URL', 'http://cctv-simulator-0-app:8080/reload');
            try {
                $ch = curl_init($cctvReloadUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);

                if ($httpCode >= 200 && $httpCode < 300) {
                    $logs[] = '✓ CCTV config reload triggered successfully';
                } else {
                    $logs[] = '⚠ CCTV reload returned HTTP ' . $httpCode;
                    if ($error) {
                        $logs[] = '  → ' . $error;
                    }
                }
            } catch (\Exception $e) {
                $logs[] = '⚠ Could not reach CCTV simulator: ' . $e->getMessage();
            }

            // Write trigger file as fallback (in case HTTP endpoint is unavailable)
            $triggerFile = '/shared-data/.cctv-reload';
            if (is_dir('/shared-data') && is_writable('/shared-data')) {
                @file_put_contents($triggerFile, (string) time());
            }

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
            // Trigger the "Start Simulation" inject node to reload configuration.
            // This re-executes the Device Templates → Stations Configuration chain
            // which reads the updated managed_config.json from the shared volume.
            // Node ID 84ad8867bab8e680 is the "Start Simulation" inject node.

            if ($request->input('reload_nodered', true)) {
                try {
                    $injectNodeId = '84ad8867bab8e680'; // Start Simulation inject node
                    $ch = curl_init($nodeRedUrl . '/inject/' . $injectNodeId);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_POST, true);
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

            // Step 3: Fetch pod logs for verification
            // Brief wait for log entries to propagate after reload
            sleep(1);

            $logs[] = '';
            $logs[] = 'Step 3: Fetching pod logs for verification...';

            $k8sService = app(KubernetesLogService::class);

            // Node-RED logs
            $nodeRedPod = env('NODERED_POD_NAME', 'nodered-0-app');
            $nodeRedResult = $k8sService->getPodLogs($nodeRedPod, 20, 10);
            if ($nodeRedResult['success']) {
                $filtered = $k8sService->filterLogs($nodeRedResult['logs'], [
                    '/Device Templates loaded/',
                    '/Stations Configuration/',
                ]);
                if (!empty($filtered)) {
                    $logs[] = '✓ Node-RED logs:';
                    foreach ($filtered as $line) {
                        $logs[] = '  ' . $line;
                    }
                } else {
                    $logs[] = '⚠ Node-RED logs fetched but no reload entries found (may need a moment)';
                }
            } else {
                $logs[] = '⚠ Could not fetch Node-RED logs: ' . $nodeRedResult['error'];
            }

            // CCTV logs
            $cctvPod = env('CCTV_POD_NAME', 'cctv-simulator-0-app');
            $cctvResult = $k8sService->getPodLogs($cctvPod, 20, 10);
            if ($cctvResult['success']) {
                $filtered = $k8sService->filterLogs($cctvResult['logs'], [
                    '/Reload trigger detected/',
                    '/Forcing config reload/',
                    '/Active cameras:/',
                    '/Started \(interval=/',
                ]);
                if (!empty($filtered)) {
                    $logs[] = '✓ CCTV Simulator logs:';
                    foreach ($filtered as $line) {
                        $logs[] = '  ' . $line;
                    }
                } else {
                    $logs[] = '⚠ CCTV logs fetched but no reload entries found (trigger check every 5s)';
                }
            } else {
                $logs[] = '⚠ Could not fetch CCTV logs: ' . $cctvResult['error'];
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
            $base = [
                'template_id' => $template->template_id,
                'template_name' => $template->template_name,
                'device_type' => $template->device_type,
                'measurement' => $template->config_json['measurement'] ?? null,
                'type' => $template->config_json['type'] ?? null,
                'version' => $template->config_json['version'] ?? '1.0',
                'sensors' => $template->config_json['sensors'] ?? [],
            ];

            // Pass through extra config keys (e.g., CCTV: ftp_targets, snapshot_interval_minutes)
            $knownConfigKeys = ['measurement', 'type', 'version', 'sensors'];
            $extra = array_diff_key($template->config_json ?? [], array_flip($knownConfigKeys));

            return array_merge($base, $extra);
        })->keyBy('template_id')->toArray();

        // Get all stations with devices
        $stations = Station::with('devices.deviceTemplate')->get()->map(function ($station) {
            $devices = $station->devices->map(function ($device) use ($station) {
                $config = [
                    'template' => $device->deviceTemplate->template_id,
                    'id' => $device->device_id,
                    'commu_id' => $device->short_commu_id,
                    'device_name' => $device->device_name,
                    'offline' => $device->is_offline, // Always include offline as boolean
                ];

                // Add overrides if they exist
                if (!empty($device->overrides_json)) {
                    $config = array_merge($config, $device->overrides_json);
                }

                // Generate default ftp_targets for CCTV devices without override
                $isCctv = ($device->deviceTemplate->config_json['measurement'] ?? '') === 'CCTV';
                if ($isCctv && !isset($config['ftp_targets'])) {
                    $ftpDefaults = $device->deviceTemplate->config_json['ftp_defaults'] ?? null;
                    $mqttTargets = $station->config_json['mqtt_targets'] ?? [];
                    if ($ftpDefaults && !empty($mqttTargets)) {
                        $config['ftp_targets'] = collect($mqttTargets)->map(function ($target) use ($ftpDefaults) {
                            $username = str_replace('-cluster', '', $target) . 'ftp';
                            return array_merge($ftpDefaults, [
                                'username' => $username,
                                'remote_path' => '/',
                            ]);
                        })->values()->toArray();
                    }
                }

                return $config;
            })->toArray();

            return [
                'station_id' => $station->station_id,
                'station_code' => $station->station_code,
                'station_name' => $station->station_name,
                'enabled' => $station->is_enabled,
                'devices' => $devices,
                'area' => $station->config_json['area'] ?? 10000,
                'runoff' => $station->config_json['runoff'] ?? 0.3,
                'rain_to_rise_delay' => $station->config_json['rain_to_rise_delay'] ?? 15,
                'passive_drainage_rate' => $station->config_json['passive_drainage_rate'] ?? 0.05,
                'simulate_mode' => (bool) ($station->config_json['simulate_mode'] ?? true),
                'mqtt_targets' => $station->config_json['mqtt_targets'] ?? [],
            ];
        })->keyBy('station_code')->toArray();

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
     * This triggers the "Start Simulation" inject node to re-read config
     */
    public function reloadNodeRed()
    {
        try {
            $nodeRedUrl = env('NODERED_API_URL', 'http://nodered:1880');
            $injectNodeId = '84ad8867bab8e680'; // Start Simulation inject node

            $ch = curl_init($nodeRedUrl . '/inject/' . $injectNodeId);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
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
