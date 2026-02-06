<?php

namespace Tests\Feature\Device;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditDeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_DEV_020_redirect_to_parent_station(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->put(route('devices.update', $device->id), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => $device->device_id,
            'commu_id' => $device->commu_id,
            'device_name' => 'Updated Device Name',
        ]);

        $response->assertStatus(302);
    }
}
