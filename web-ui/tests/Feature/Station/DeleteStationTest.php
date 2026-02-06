<?php

namespace Tests\Feature\Station;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteStationTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_STA_030_cascade_deletes_devices(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $this->assertDatabaseCount('devices', 1);

        $this->delete(route('stations.destroy', $station->id));

        $this->assertDatabaseCount('devices', 0);
        $this->assertDatabaseCount('stations', 0);
    }

    public function test_REQ_STA_030_redirect_after_delete(): void
    {
        $station = Station::factory()->create();

        $response = $this->delete(route('stations.destroy', $station->id));

        $response->assertRedirect(route('stations.index'));
        $response->assertSessionHas('success');
    }
}
