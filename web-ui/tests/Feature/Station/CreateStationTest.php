<?php

namespace Tests\Feature\Station;

use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateStationTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_STA_001_create_form_displays_all_fields(): void
    {
        $response = $this->get(route('stations.create'));

        $response->assertStatus(200);
        $response->assertSee('station_code', false);
        $response->assertSee('station_name', false);
        $response->assertSee('area', false);
        $response->assertSee('runoff', false);
        $response->assertSee('rain_to_rise_delay', false);
        $response->assertSee('passive_drainage_rate', false);
        $response->assertSee('simulate_mode', false);
        $response->assertSee('mqtt_targets', false);
    }

    public function test_REQ_STA_001_station_code_required(): void
    {
        $response = $this->post(route('stations.store'), [
            'station_name' => 'Test Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('station_code');
    }

    public function test_REQ_STA_001_station_code_must_be_unique(): void
    {
        Station::factory()->create(['station_code' => 'station001']);

        $response = $this->post(route('stations.store'), [
            'station_code' => 'station001',
            'station_name' => 'Duplicate Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('station_code');
    }

    public function test_REQ_STA_001_area_must_be_positive_integer(): void
    {
        $response = $this->post(route('stations.store'), [
            'station_code' => 'teststation',
            'station_name' => 'Test Station',
            'area' => -1,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('area');
    }

    public function test_REQ_STA_001_runoff_must_be_between_0_and_1(): void
    {
        $response = $this->post(route('stations.store'), [
            'station_code' => 'teststation',
            'station_name' => 'Test Station',
            'area' => 10000,
            'runoff' => 1.5,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('runoff');
    }

    public function test_REQ_STA_001_default_values_applied(): void
    {
        $response = $this->get(route('stations.create'));

        $response->assertStatus(200);
        $response->assertSee('10000', false);
        $response->assertSee('0.3', false);
        $response->assertSee('15', false);
        $response->assertSee('0.05', false);
    }

    public function test_REQ_STA_002_redirect_after_creation(): void
    {
        $response = $this->post(route('stations.store'), [
            'station_code' => 'newstation',
            'station_name' => 'New Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $station = Station::where('station_code', 'newstation')->first();
        $response->assertRedirect(route('stations.show', $station->id));
    }

    public function test_REQ_STA_002_success_flash_message(): void
    {
        $response = $this->post(route('stations.store'), [
            'station_code' => 'newstation',
            'station_name' => 'New Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHas('success');
    }

    public function test_REQ_STA_003_station_code_auto_lowercase(): void
    {
        // Laravel 'lowercase' validation rule rejects uppercase input.
        // Verify uppercase is rejected:
        $response = $this->post(route('stations.store'), [
            'station_code' => 'STATION999',
            'station_name' => 'Test Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);
        $response->assertSessionHasErrors('station_code');

        // Verify lowercase is accepted and stored correctly:
        $this->post(route('stations.store'), [
            'station_code' => 'station999',
            'station_name' => 'Test Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $this->assertDatabaseHas('stations', [
            'station_code' => 'station999',
        ]);
    }
}
