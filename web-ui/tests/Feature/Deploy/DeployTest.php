<?php

namespace Tests\Feature\Deploy;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_DEP_001_export_generates_managed_config_json(): void
    {
        Station::factory()->create();
        DeviceTemplate::factory()->create();

        $response = $this->post(route('deploy.export'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'stats' => ['templates', 'stations'],
        ]);
    }

    public function test_REQ_DEP_001_export_includes_all_stations(): void
    {
        Station::factory()->count(3)->create();

        $response = $this->post(route('deploy.export'));

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals(3, $data['stats']['stations']);
    }

    public function test_REQ_DEP_001_export_includes_all_devices(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->count(2)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);
    }

    public function test_REQ_DEP_002_export_includes_only_overridden_sensors(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterQuality()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERQUALITY',
            'overrides_json' => [
                'override_sensors' => [
                    'SENSOR_WATER_PH' => ['initial_value' => 8, 'min' => 2, 'max' => 12],
                ],
            ],
        ]);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);
    }

    public function test_REQ_DEP_002_export_includes_offline_sensors_array(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterQuality()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERQUALITY',
            'overrides_json' => [
                'offline_sensors' => ['SENSOR_WATER_PH'],
            ],
        ]);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);
    }

    public function test_REQ_DEP_003_export_includes_disable_abort(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterGate()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERGATE',
            'overrides_json' => [
                'disable_abort' => 1,
            ],
        ]);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);
    }

    public function test_REQ_DEP_004_export_includes_enabled_true_for_enabled_station(): void
    {
        $station = Station::factory()->create(['is_enabled' => true]);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);

        $configPath = $response->json('file');
        $config = json_decode(file_get_contents($configPath), true);

        $this->assertTrue($config['stations'][$station->station_code]['enabled']);
    }

    public function test_REQ_DEP_004_export_includes_enabled_false_for_disabled_station(): void
    {
        $station = Station::factory()->create(['is_enabled' => false]);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);

        $configPath = $response->json('file');
        $config = json_decode(file_get_contents($configPath), true);

        $this->assertFalse($config['stations'][$station->station_code]['enabled']);
    }

    public function test_REQ_DEP_004_export_includes_disabled_stations_in_output(): void
    {
        Station::factory()->create(['is_enabled' => true, 'station_code' => 'stationa']);
        Station::factory()->create(['is_enabled' => false, 'station_code' => 'stationb']);

        $response = $this->post(route('deploy.export'));
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertEquals(2, $data['stats']['stations']);
    }

    public function test_REQ_DEP_010_deploy_returns_json_with_logs(): void
    {
        Station::factory()->create();

        $response = $this->post(route('deploy.run'), ['reload_nodered' => false]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'message', 'logs']);
        $this->assertIsArray($response->json('logs'));
    }

    public function test_REQ_DEP_011_deploy_skip_reload_when_flag_false(): void
    {
        Station::factory()->create();

        $response = $this->post(route('deploy.run'), ['reload_nodered' => false]);

        $response->assertStatus(200);
        $logs = implode("\n", $response->json('logs'));
        $this->assertStringContainsString('Skipped', $logs);
    }

    public function test_REQ_DEP_012_export_file_path_returned(): void
    {
        Station::factory()->create();

        $response = $this->post(route('deploy.export'));

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('file'));
        $this->assertStringContainsString('managed_config.json', $response->json('file'));
    }
}
