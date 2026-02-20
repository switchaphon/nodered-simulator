<?php

namespace Tests\Feature\Station;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowStationTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_STA_010_displays_station_details(): void
    {
        $station = Station::factory()->create([
            'station_code' => 'station001',
            'station_name' => 'Test Water Station',
            'config_json' => [
                'area' => 15000,
                'runoff' => 0.35,
                'rain_to_rise_delay' => 20,
                'passive_drainage_rate' => 0.08,
                'simulate_mode' => 1,
                'mqtt_targets' => ['dev-cluster'],
            ],
        ]);

        $response = $this->get(route('stations.show', $station->id));

        $response->assertStatus(200);
        $response->assertSee('station001');
        $response->assertSee('Test Water Station');
        $response->assertSee('15,000');
    }

    public function test_REQ_STA_010_displays_device_list(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_name' => 'My Water Pump',
            'commu_id' => '001-WATERPUMP',
        ]);

        $response = $this->get(route('stations.show', $station->id));

        $response->assertStatus(200);
        $response->assertSee('My Water Pump');
        $response->assertSee('001-WATERPUMP');
    }

    public function test_REQ_STA_010_displays_action_buttons(): void
    {
        $station = Station::factory()->create();

        $response = $this->get(route('stations.show', $station->id));

        $response->assertStatus(200);
        $response->assertSee('Edit');
        $response->assertSee('Delete');
        $response->assertSee('Add Device');
    }

    public function test_REQ_STA_011_add_device_links_to_station(): void
    {
        $station = Station::factory()->create();

        $response = $this->get(route('stations.show', $station->id));

        $response->assertStatus(200);
        $response->assertSee(route('devices.create', ['station_id' => $station->id]), false);
    }
}
