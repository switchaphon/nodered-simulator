<?php

namespace Tests\Feature\Deploy;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployCctvTest extends TestCase
{
    use RefreshDatabase;

    private string $exportPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->exportPath = base_path('..') . '/config/managed_config.json';
    }

    private function exportAndReadConfig(): array
    {
        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);

        return json_decode(file_get_contents($this->exportPath), true);
    }

    public function test_export_includes_cctv_template_with_extra_config_keys(): void
    {
        Station::factory()->create();
        DeviceTemplate::factory()->cctv()->create();

        $config = $this->exportAndReadConfig();

        $this->assertArrayHasKey('CCTV_v1', $config['device_templates']);
        $cctv = $config['device_templates']['CCTV_v1'];

        $this->assertEquals('CCTV', $cctv['measurement']);
        $this->assertArrayHasKey('snapshot_interval_minutes', $cctv);
        $this->assertEquals(1, $cctv['snapshot_interval_minutes']);
        $this->assertArrayHasKey('ftp_defaults', $cctv);
        $this->assertEquals('${FTP_HOST}', $cctv['ftp_defaults']['host']);
        $this->assertEquals('${FTP_PORT}', $cctv['ftp_defaults']['port']);
        $this->assertEquals('${FTP_PASSWORD}', $cctv['ftp_defaults']['password']);
        $this->assertArrayHasKey('background_image', $cctv);
        $this->assertEquals('default', $cctv['background_image']);
    }

    public function test_export_includes_cctv_device_with_ftp_overrides(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->cctv()->create();
        $ftpTargets = [
            ['host' => 'ftp.example.com', 'port' => 21, 'username' => 'user', 'password' => 'pass', 'remote_path' => '/cctv/'],
        ];
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
            'overrides_json' => [
                'ftp_targets' => $ftpTargets,
                'snapshot_interval_minutes' => 5,
            ],
        ]);

        $config = $this->exportAndReadConfig();

        $stationId = $station->station_code;
        $device = $config['stations'][$stationId]['devices'][0];

        $this->assertEquals($ftpTargets, $device['ftp_targets']);
        $this->assertEquals(5, $device['snapshot_interval_minutes']);
    }

    public function test_REQ_FTP_001_deploy_generates_ftp_targets_from_defaults(): void
    {
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster', 'test-cluster'],
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $config = $this->exportAndReadConfig();

        $stationId = $station->station_code;
        $device = $config['stations'][$stationId]['devices'][0];

        $this->assertArrayHasKey('ftp_targets', $device);
        $this->assertCount(2, $device['ftp_targets']);
        $this->assertEquals('devftp', $device['ftp_targets'][0]['username']);
        $this->assertEquals('/', $device['ftp_targets'][0]['remote_path']);
        $this->assertEquals('${FTP_HOST}', $device['ftp_targets'][0]['host']);
        $this->assertEquals('testftp', $device['ftp_targets'][1]['username']);
        $this->assertEquals('/', $device['ftp_targets'][1]['remote_path']);
    }

    public function test_REQ_FTP_002_deploy_device_override_takes_precedence(): void
    {
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster'],
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        $customFtp = [
            ['host' => 'custom.ftp.com', 'port' => 2121, 'username' => 'custom', 'password' => 'pass', 'remote_path' => '/custom'],
        ];
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
            'overrides_json' => ['ftp_targets' => $customFtp],
        ]);

        $config = $this->exportAndReadConfig();

        $stationId = $station->station_code;
        $device = $config['stations'][$stationId]['devices'][0];

        $this->assertEquals($customFtp, $device['ftp_targets']);
    }

    public function test_REQ_FTP_003_deploy_no_mqtt_targets_no_ftp_generated(): void
    {
        $station = Station::factory()->create([
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => 1,
                // No mqtt_targets
            ],
        ]);
        $template = DeviceTemplate::factory()->cctv()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
        ]);

        $config = $this->exportAndReadConfig();

        $stationId = $station->station_code;
        $device = $config['stations'][$stationId]['devices'][0];

        $this->assertArrayNotHasKey('ftp_targets', $device);
    }

    public function test_existing_templates_unaffected_by_passthrough(): void
    {
        Station::factory()->create();
        DeviceTemplate::factory()->create(); // WATER_PUMP_v1

        $config = $this->exportAndReadConfig();

        $pump = $config['device_templates']['WATER_PUMP_v1'];

        $this->assertEquals('WATER_PUMP', $pump['measurement']);
        $this->assertArrayHasKey('sensors', $pump);
        // Should NOT have CCTV-specific keys
        $this->assertArrayNotHasKey('snapshot_interval_minutes', $pump);
        $this->assertArrayNotHasKey('ftp_targets', $pump);
        $this->assertArrayNotHasKey('background_image', $pump);
    }

    public function test_export_includes_device_name(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->cctv()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-CCTV',
            'device_name' => 'Front Gate Camera',
        ]);

        $config = $this->exportAndReadConfig();

        $stationId = $station->station_code;
        $device = $config['stations'][$stationId]['devices'][0];

        $this->assertArrayHasKey('device_name', $device);
        $this->assertEquals('Front Gate Camera', $device['device_name']);
    }

    public function test_existing_template_disable_abort_now_exported(): void
    {
        Station::factory()->create();
        DeviceTemplate::factory()->waterGate()->create();

        $config = $this->exportAndReadConfig();

        $gate = $config['device_templates']['WATER_GATE_v1'];

        $this->assertArrayHasKey('disable_abort', $gate);
        $this->assertEquals(0, $gate['disable_abort']);
    }
}
