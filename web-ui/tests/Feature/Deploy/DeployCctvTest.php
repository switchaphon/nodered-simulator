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
        $this->assertArrayHasKey('ftp_targets', $cctv);
        $this->assertEquals([], $cctv['ftp_targets']);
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

        $stationId = $station->station_id;
        $device = $config['stations'][$stationId]['devices'][0];

        $this->assertEquals($ftpTargets, $device['ftp_targets']);
        $this->assertEquals(5, $device['snapshot_interval_minutes']);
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
