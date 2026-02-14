<?php

namespace Tests\Feature\Cctv;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceCctvDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function createCctvDevice(array $overrides = []): Device
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->cctv()->create();

        return Device::factory()->create(array_merge([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ], $overrides));
    }

    public function test_REQ_CCTV_001_device_shows_config_card(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('cctv_config.json', false);
        $response->assertSee('ftp_config.json', false);
        $response->assertSee('snapshot_interval_minutes', false);
        $response->assertSee('background_image', false);
    }

    public function test_REQ_CCTV_002_device_hides_sensors_table(): void
    {
        $device = $this->createCctvDevice();

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertDontSee('Sensor Key', false);
        $response->assertDontSee('No sensors configured', false);
    }

    public function test_REQ_CCTV_003_device_shows_ftp_targets(): void
    {
        $device = $this->createCctvDevice([
            'overrides_json' => [
                'ftp_targets' => [
                    [
                        'host' => 'ftp.test.com',
                        'port' => 21,
                        'username' => 'devftp',
                        'password' => 'secret123',
                        'remote_path' => '/snap',
                        'passive_mode' => true,
                    ],
                ],
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('ftp.test.com', false);
        $response->assertSee('devftp', false);
    }

    public function test_REQ_CCTV_004_device_masks_ftp_password(): void
    {
        $device = $this->createCctvDevice([
            'overrides_json' => [
                'ftp_targets' => [
                    [
                        'host' => 'ftp.test.com',
                        'port' => 21,
                        'username' => 'devftp',
                        'password' => 'secret123',
                        'remote_path' => '/snap',
                        'passive_mode' => true,
                    ],
                ],
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('****', false);
        $response->assertDontSee('secret123', false);
    }

    public function test_REQ_CCTV_005_device_shows_empty_ftp_message(): void
    {
        // Station without mqtt_targets → no FTP targets generated even with ftp_defaults
        $station = Station::factory()->create(['config_json' => [
            'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05, 'simulate_mode' => 1,
            // No mqtt_targets key
        ]]);
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('No FTP targets configured', false);
    }

    public function test_REQ_FTP_004_device_shows_generated_ftp_from_defaults(): void
    {
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster', 'test-cluster'],
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('${FTP_HOST}', false);
        $response->assertSee('devftp', false);
        $response->assertSee('testftp', false);
        $response->assertSee('/dev_cluster', false);
        $response->assertSee('/test_cluster', false);
        $response->assertDontSee('No FTP targets configured', false);
    }

    public function test_REQ_CCTV_006_device_shows_override_source(): void
    {
        $device = $this->createCctvDevice([
            'overrides_json' => [
                'snapshot_interval_minutes' => 5,
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('Overridden', false);
    }

    public function test_REQ_CCTV_007_non_cctv_device_shows_sensors(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('Sensor Key', false);
        $response->assertDontSee('cctv_config.json', false);
    }

    public function test_REQ_CCTV_012_device_shows_ftp_username_chips(): void
    {
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000,
                'runoff' => 0.3,
                'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05,
                'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster', 'test-cluster'],
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('devftp', false);
        $response->assertSee('testftp', false);
    }

    public function test_REQ_CCTV_013_device_shows_ftp_home_dir(): void
    {
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000,
                'runoff' => 0.3,
                'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05,
                'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster', 'test-cluster'],
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('dev_cluster', false);
        $response->assertSee('test_cluster', false);
    }

    public function test_REQ_CCTV_014_show_displays_all_targets_when_partial_override(): void
    {
        // Override only devftp — testftp should still show generated default config
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster', 'test-cluster'],
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
            'overrides_json' => [
                'ftp_targets' => [
                    ['host' => 'ftp.custom.com', 'port' => 2121, 'username' => 'devftp', 'password' => 'pass', 'remote_path' => '/dev_cluster', 'passive_mode' => true],
                ],
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        // Both chips should appear
        $response->assertSee('devftp', false);
        $response->assertSee('testftp', false);
        // Overridden target shows custom host
        $response->assertSee('ftp.custom.com', false);
        // Non-overridden target should NOT show "No FTP targets configured"
        $response->assertDontSee('No FTP targets configured', false);
        // testftp should fall back to ftp_defaults (${FTP_HOST})
        $response->assertSee('${FTP_HOST}', false);
    }
}
