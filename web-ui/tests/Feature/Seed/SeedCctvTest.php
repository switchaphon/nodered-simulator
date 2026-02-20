<?php

namespace Tests\Feature\Seed;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedCctvTest extends TestCase
{
    use RefreshDatabase;

    private string $configPath;
    private ?string $backupPath = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configPath = base_path('../managed_config.json');

        if (file_exists($this->configPath)) {
            $this->backupPath = $this->configPath . '.bak';
            copy($this->configPath, $this->backupPath);
        }
    }

    protected function tearDown(): void
    {
        if ($this->backupPath && file_exists($this->backupPath)) {
            rename($this->backupPath, $this->configPath);
        }

        parent::tearDown();
    }

    private function writeConfig(array $config): void
    {
        file_put_contents($this->configPath, json_encode($config, JSON_PRETTY_PRINT));
    }

    private function makeConfig(array $templates = [], array $stations = []): array
    {
        return [
            'meta' => ['version' => '1.0'],
            'device_templates' => $templates,
            'stations' => $stations,
        ];
    }

    private function makeCctvTemplate(): array
    {
        return [
            'template_name' => 'CCTV Snapshot v1',
            'measurement' => 'CCTV',
            'type' => null,
            'version' => '1.0',
            'sensors' => [],
            'snapshot_interval_minutes' => 1,
            'ftp_defaults' => [
                'host' => '${FTP_HOST}',
                'port' => '${FTP_PORT}',
                'password' => '${FTP_PASSWORD}',
                'remote_path' => '/',
                'passive_mode' => true,
            ],
            'background_image' => 'default',
        ];
    }

    public function test_seed_imports_cctv_template_with_extra_config(): void
    {
        $this->writeConfig($this->makeConfig(
            templates: ['CCTV_v1' => $this->makeCctvTemplate()],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $template = DeviceTemplate::where('template_id', 'CCTV_v1')->first();
        $this->assertNotNull($template);
        $this->assertEquals('CCTV', $template->config_json['measurement']);
        $this->assertArrayHasKey('snapshot_interval_minutes', $template->config_json);
        $this->assertEquals(1, $template->config_json['snapshot_interval_minutes']);
        $this->assertArrayHasKey('ftp_defaults', $template->config_json);
        $this->assertEquals('${FTP_HOST}', $template->config_json['ftp_defaults']['host']);
        $this->assertArrayHasKey('background_image', $template->config_json);
    }

    public function test_seed_imports_cctv_device_with_ftp_overrides(): void
    {
        $ftpTargets = [
            ['host' => 'ftp.example.com', 'port' => 21, 'username' => 'user', 'password' => 'pass', 'remote_path' => '/cctv/'],
        ];

        $this->writeConfig($this->makeConfig(
            templates: ['CCTV_v1' => $this->makeCctvTemplate()],
            stations: [
                'station001' => [
                    'station_name' => 'Test Station',
                    'area' => 10000,
                    'runoff' => 0.3,
                    'devices' => [
                        [
                            'id' => fake()->uuid(),
                            'template' => 'CCTV_v1',
                            'commu_id' => '001-CCTV',
                            'offline' => false,
                            'ftp_targets' => $ftpTargets,
                            'snapshot_interval_minutes' => 5,
                            'background_image' => 'custom.jpg',
                        ],
                    ],
                ],
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $device = Device::first();
        $this->assertNotNull($device);
        $this->assertNotNull($device->overrides_json);
        $this->assertEquals($ftpTargets, $device->overrides_json['ftp_targets']);
        $this->assertEquals(5, $device->overrides_json['snapshot_interval_minutes']);
        $this->assertEquals('custom.jpg', $device->overrides_json['background_image']);
    }

    public function test_seed_merge_mode_skips_existing_cctv_devices(): void
    {
        $template = DeviceTemplate::factory()->cctv()->create();
        $station = Station::factory()->create(['station_code' => 'station001']);
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $this->writeConfig($this->makeConfig(
            templates: ['CCTV_v1' => $this->makeCctvTemplate()],
            stations: [
                'station001' => [
                    'station_name' => 'Test Station',
                    'area' => 10000,
                    'runoff' => 0.3,
                    'devices' => [
                        [
                            'id' => fake()->uuid(),
                            'template' => 'CCTV_v1',
                            'commu_id' => '002-CCTV',
                            'offline' => false,
                        ],
                    ],
                ],
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--merge' => true])
            ->assertExitCode(0);

        // Station skipped (already exists), so no new devices
        $this->assertEquals(1, Station::count());
        $this->assertEquals(1, Device::count());
    }

    public function test_seed_imports_device_name(): void
    {
        $this->writeConfig($this->makeConfig(
            templates: ['CCTV_v1' => $this->makeCctvTemplate()],
            stations: [
                'station001' => [
                    'station_name' => 'Test Station',
                    'area' => 10000,
                    'runoff' => 0.3,
                    'devices' => [
                        [
                            'id' => fake()->uuid(),
                            'template' => 'CCTV_v1',
                            'commu_id' => '001-CCTV',
                            'device_name' => 'Front Gate Camera',
                            'offline' => false,
                        ],
                    ],
                ],
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $device = Device::first();
        $this->assertNotNull($device);
        $this->assertEquals('Front Gate Camera', $device->device_name);
    }

    public function test_seed_falls_back_to_commu_id_when_no_device_name(): void
    {
        $this->writeConfig($this->makeConfig(
            templates: ['CCTV_v1' => $this->makeCctvTemplate()],
            stations: [
                'station001' => [
                    'station_name' => 'Test Station',
                    'area' => 10000,
                    'runoff' => 0.3,
                    'devices' => [
                        [
                            'id' => fake()->uuid(),
                            'template' => 'CCTV_v1',
                            'commu_id' => '001-CCTV',
                            'offline' => false,
                            // No device_name key at all
                        ],
                    ],
                ],
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $device = Device::first();
        $this->assertNotNull($device);
        $this->assertEquals('001-CCTV', $device->device_name);
    }

    public function test_passthrough_overrides_preserves_existing_device_fields(): void
    {
        $this->writeConfig($this->makeConfig(
            templates: ['WATER_PUMP_v1' => [
                'template_name' => 'Water Pump v1',
                'measurement' => 'WATER_PUMP',
                'type' => null,
                'version' => '1.0',
                'sensors' => ['STATUS_PUMP_ON' => ['initial_value' => 0, 'min' => 0, 'max' => 1]],
            ]],
            stations: [
                'station001' => [
                    'station_name' => 'Test Station',
                    'area' => 10000,
                    'runoff' => 0.3,
                    'devices' => [
                        [
                            'id' => fake()->uuid(),
                            'template' => 'WATER_PUMP_v1',
                            'commu_id' => '001-WATERPUMP',
                            'offline' => false,
                            'override_sensors' => ['STATUS_PUMP_ON' => ['min' => 0, 'max' => 2]],
                            'offline_sensors' => ['SENSOR_WATER_PH'],
                            'bias_factor' => 1.5,
                            'disable_abort' => 1,
                            'position' => 'outside',
                        ],
                    ],
                ],
            ],
        ));

        $this->artisan('seed:from-files', ['--no-extract' => true, '--force' => true])
            ->assertExitCode(0);

        $device = Device::first();
        $this->assertNotNull($device);
        $overrides = $device->overrides_json;

        $this->assertArrayHasKey('override_sensors', $overrides);
        $this->assertArrayHasKey('offline_sensors', $overrides);
        $this->assertArrayHasKey('bias_factor', $overrides);
        $this->assertEquals(1.5, $overrides['bias_factor']);
        $this->assertArrayHasKey('disable_abort', $overrides);
        $this->assertEquals(1, $overrides['disable_abort']);
        $this->assertArrayHasKey('position', $overrides);
        $this->assertEquals('outside', $overrides['position']);
    }
}
