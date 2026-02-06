<?php

namespace Tests\Feature\Station;

use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditStationTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_STA_020_redirect_after_edit(): void
    {
        $station = Station::factory()->create([
            'station_id' => 'teststation',
        ]);

        $response = $this->put(route('stations.update', $station->id), [
            'station_id' => 'teststation',
            'station_name' => 'Updated Station Name',
            'area' => 20000,
            'runoff' => 0.4,
            'rain_to_rise_delay' => 20,
            'passive_drainage_rate' => 0.1,
        ]);

        $response->assertRedirect(route('stations.show', $station->id));
        $response->assertSessionHas('success');
    }
}
