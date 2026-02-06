<?php

namespace Tests\Feature\Device;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteDeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_DEV_030_redirect_to_parent_station(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->delete(route('devices.destroy', $device->id));

        $response->assertRedirect(route('stations.show', $station->id));
        $response->assertSessionHas('success');
        $this->assertDatabaseCount('devices', 0);
    }
}
