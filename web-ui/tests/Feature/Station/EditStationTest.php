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
            'station_code' => 'teststation',
        ]);

        $response = $this->put(route('stations.update', $station->id), [
            'station_code' => 'teststation',
            'station_name' => 'Updated Station Name',
            'area' => 20000,
            'runoff' => 0.4,
            'rain_to_rise_delay' => 20,
            'passive_drainage_rate' => 0.1,
        ]);

        $response->assertRedirect(route('stations.show', $station->id));
        $response->assertSessionHas('success');
    }

    public function test_REQ_STA_021_updated_values_persist_in_database(): void
    {
        $station = Station::factory()->create(['station_code' => 'editme']);

        $this->put(route('stations.update', $station->id), [
            'station_code' => 'editme',
            'station_name' => 'New Name',
            'area' => 25000,
            'runoff' => 0.5,
            'rain_to_rise_delay' => 30,
            'passive_drainage_rate' => 0.12,
        ]);

        $station->refresh();
        $this->assertEquals('New Name', $station->station_name);
        $this->assertEquals(25000, $station->config_json['area']);
        $this->assertEquals(0.5, $station->config_json['runoff']);
        $this->assertEquals(30, $station->config_json['rain_to_rise_delay']);
        $this->assertEquals(0.12, $station->config_json['passive_drainage_rate']);
    }

    public function test_REQ_STA_022_mqtt_targets_csv_parsing_on_update(): void
    {
        $station = Station::factory()->create(['station_code' => 'csvtest']);

        $this->put(route('stations.update', $station->id), [
            'station_code' => 'csvtest',
            'station_name' => 'CSV Test',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
            'mqtt_targets' => 'dev-cluster, test-cluster',
        ]);

        $station->refresh();
        $this->assertEquals(['dev-cluster', 'test-cluster'], $station->config_json['mqtt_targets']);
    }

    public function test_REQ_STA_023_simulate_mode_toggle_on_update(): void
    {
        $station = Station::factory()->create(['station_code' => 'simtest']);

        // With simulate_mode present → "1"
        $this->put(route('stations.update', $station->id), [
            'station_code' => 'simtest',
            'station_name' => 'Sim Test',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
            'simulate_mode' => '1',
        ]);

        $station->refresh();
        $this->assertEquals('1', $station->config_json['simulate_mode']);

        // Without simulate_mode → "0"
        $this->put(route('stations.update', $station->id), [
            'station_code' => 'simtest',
            'station_name' => 'Sim Test',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $station->refresh();
        $this->assertEquals('0', $station->config_json['simulate_mode']);
    }

    public function test_REQ_STA_024_station_code_required_on_update(): void
    {
        $station = Station::factory()->create();

        $response = $this->put(route('stations.update', $station->id), [
            'station_name' => 'Missing ID',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('station_code');
    }

    public function test_REQ_STA_025_station_code_unique_except_self(): void
    {
        $station1 = Station::factory()->create(['station_code' => 'stationa']);
        $station2 = Station::factory()->create(['station_code' => 'stationb']);

        // Changing station2's ID to station_a's ID → error
        $response = $this->put(route('stations.update', $station2->id), [
            'station_code' => 'stationa',
            'station_name' => 'Conflict',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('station_code');
    }

    public function test_REQ_STA_026_area_must_be_positive_on_update(): void
    {
        $station = Station::factory()->create(['station_code' => 'areatest']);

        $response = $this->put(route('stations.update', $station->id), [
            'station_code' => 'areatest',
            'station_name' => 'Area Test',
            'area' => -1,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('area');
    }

    public function test_REQ_STA_027_runoff_range_on_update(): void
    {
        $station = Station::factory()->create(['station_code' => 'runofftest']);

        // runoff=1.5 → error (max is 1)
        $response = $this->put(route('stations.update', $station->id), [
            'station_code' => 'runofftest',
            'station_name' => 'Runoff Test',
            'area' => 10000,
            'runoff' => 1.5,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertSessionHasErrors('runoff');

        // runoff=0.5 → OK
        $response = $this->put(route('stations.update', $station->id), [
            'station_code' => 'runofftest',
            'station_name' => 'Runoff Test',
            'area' => 10000,
            'runoff' => 0.5,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertRedirect();
    }

    public function test_REQ_STA_028_station_code_can_remain_unchanged(): void
    {
        $station = Station::factory()->create(['station_code' => 'keepme']);

        $response = $this->put(route('stations.update', $station->id), [
            'station_code' => 'keepme',
            'station_name' => 'Same ID',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $response->assertRedirect(route('stations.show', $station->id));
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_REQ_STA_029_empty_mqtt_targets_clears_array(): void
    {
        $station = Station::factory()->create([
            'station_code' => 'cleartest',
            'config_json' => [
                'area' => 10000,
                'runoff' => 0.3,
                'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05,
                'simulate_mode' => '1',
                'mqtt_targets' => ['dev-cluster'],
            ],
        ]);

        $this->put(route('stations.update', $station->id), [
            'station_code' => 'cleartest',
            'station_name' => 'Clear Test',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
            'mqtt_targets' => '',
        ]);

        $station->refresh();
        $this->assertEquals([], $station->config_json['mqtt_targets']);
    }

    public function test_REQ_STA_030_edit_form_displays_current_values(): void
    {
        $station = Station::factory()->create([
            'station_code' => 'formtest',
            'station_name' => 'Form Test Station',
            'config_json' => [
                'area' => 12345,
                'runoff' => 0.45,
                'rain_to_rise_delay' => 25,
                'passive_drainage_rate' => 0.08,
                'simulate_mode' => '1',
                'mqtt_targets' => ['dev-cluster'],
            ],
        ]);

        $response = $this->get(route('stations.edit', $station->id));

        $response->assertStatus(200);
        $response->assertSee('formtest');
        $response->assertSee('Form Test Station');
        $response->assertSee('12345');
    }
}
