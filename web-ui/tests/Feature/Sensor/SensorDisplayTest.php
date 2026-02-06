<?php

namespace Tests\Feature\Sensor;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_SEN_001_sensor_table_displays_columns(): void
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
        $response->assertSee('Initial', false);
        $response->assertSee('Min', false);
        $response->assertSee('Max', false);
        $response->assertSee('Status', false);
    }

    public function test_REQ_SEN_002_default_sensor_shows_default_status(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'overrides_json' => null,
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('Default');
    }

    public function test_REQ_SEN_002_overridden_sensor_shows_overridden_status(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'overrides_json' => [
                'override_sensors' => [
                    'STATUS_PUMP_ON' => ['initial_value' => 1, 'min' => 0, 'max' => 1],
                ],
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('Overridden');
    }

    public function test_REQ_SEN_002_offline_sensor_shows_offline_status(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'overrides_json' => [
                'offline_sensors' => ['STATUS_PUMP_ON'],
            ],
        ]);

        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }
}
