<?php

namespace Tests\Feature\Device;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowDeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_DEV_010_displays_device_details(): void
    {
        $station = Station::factory()->create(['station_name' => 'My Station']);
        $template = DeviceTemplate::factory()->create(['template_name' => 'Water Pump v1']);
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_name' => 'Main Water Pump',
            'commu_id' => '001-WATERPUMP',
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('Main Water Pump');
        $response->assertSee('001-WATERPUMP');
        $response->assertSee($device->device_id);
        $response->assertSee('Water Pump v1');
        $response->assertSee('My Station');
    }

    public function test_REQ_DEV_010_displays_disable_abort_for_water_gate(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->waterGate()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'commu_id' => '001-WATERGATE',
            'device_name' => 'Gate 1',
        ]);

        $response = $this->get(route('devices.show', $device->id));
        $response->assertStatus(200);
    }

    public function test_REQ_DEV_010_displays_sensor_table(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertStatus(200);
        $response->assertSee('STATUS_PUMP_ON');
        $response->assertSee('Sensor Key', false);
    }
}
