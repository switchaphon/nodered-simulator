<?php

namespace Tests\Feature\Station;

use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexStationTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_STA_IDX_001_index_returns_200(): void
    {
        $response = $this->get(route('stations.index'));

        $response->assertStatus(200);
    }

    public function test_REQ_STA_IDX_002_displays_stations(): void
    {
        Station::factory()->create(['station_name' => 'Alpha Station']);
        Station::factory()->create(['station_name' => 'Beta Station']);

        $response = $this->get(route('stations.index'));

        $response->assertSee('Alpha Station');
        $response->assertSee('Beta Station');
    }

    public function test_REQ_STA_IDX_003_empty_state(): void
    {
        $response = $this->get(route('stations.index'));

        $response->assertStatus(200);
        // With no stations, no station-specific data should appear
        $response->assertViewHas('stations', function ($stations) {
            return $stations->count() === 0;
        });
    }

    public function test_REQ_STA_IDX_010_search_by_station_name(): void
    {
        Station::factory()->create(['station_name' => 'Alpha Station', 'station_code' => 'alpha']);
        Station::factory()->create(['station_name' => 'Beta Station', 'station_code' => 'beta']);

        $response = $this->get(route('stations.index', ['search' => 'Alpha']));

        $response->assertSee('Alpha Station');
        $response->assertDontSee('Beta Station');
    }

    public function test_REQ_STA_IDX_011_search_by_station_code(): void
    {
        Station::factory()->create(['station_code' => 'station001', 'station_name' => 'First']);
        Station::factory()->create(['station_code' => 'station002', 'station_name' => 'Second']);

        $response = $this->get(route('stations.index', ['search' => 'station001']));

        $response->assertSee('First');
        $response->assertDontSee('Second');
    }

    public function test_REQ_STA_IDX_020_filter_enabled(): void
    {
        Station::factory()->create(['station_name' => 'Enabled One', 'is_enabled' => true]);
        Station::factory()->create(['station_name' => 'Disabled One', 'is_enabled' => false]);

        $response = $this->get(route('stations.index', ['status' => '1']));

        $response->assertSee('Enabled One');
        $response->assertDontSee('Disabled One');
    }

    public function test_REQ_STA_IDX_021_filter_disabled(): void
    {
        Station::factory()->create(['station_name' => 'Enabled One', 'is_enabled' => true]);
        Station::factory()->create(['station_name' => 'Disabled One', 'is_enabled' => false]);

        $response = $this->get(route('stations.index', ['status' => '0']));

        $response->assertDontSee('Enabled One');
        $response->assertSee('Disabled One');
    }

    public function test_REQ_STA_IDX_030_filter_simulate_mode(): void
    {
        Station::factory()->create([
            'station_name' => 'Dynamic Station',
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => '1', 'mqtt_targets' => [],
            ],
        ]);
        Station::factory()->create([
            'station_name' => 'Static Station',
            'config_json' => [
                'area' => 10000, 'runoff' => 0.3, 'rain_to_rise_delay' => 15,
                'passive_drainage_rate' => 0.05, 'simulate_mode' => '0', 'mqtt_targets' => [],
            ],
        ]);

        $response = $this->get(route('stations.index', ['simulate_mode' => '1']));

        $response->assertSee('Dynamic Station');
        $response->assertDontSee('Static Station');
    }

    public function test_REQ_STA_IDX_040_sort_by_station_code_asc(): void
    {
        Station::factory()->create(['station_code' => 'zzzstation', 'station_name' => 'Zulu']);
        Station::factory()->create(['station_code' => 'aaastation', 'station_name' => 'Alpha']);

        $response = $this->get(route('stations.index', ['sort_by' => 'station_code', 'sort_order' => 'asc']));

        $response->assertStatus(200);
        // Alpha (aaa) should come before Zulu (zzz)
        $response->assertSeeInOrder(['Alpha', 'Zulu']);
    }

    public function test_REQ_STA_IDX_041_invalid_sort_falls_back_to_default(): void
    {
        Station::factory()->create(['station_name' => 'Test Station']);

        $response = $this->get(route('stations.index', ['sort_by' => 'hacked']));

        // Should not error — falls back to updated_at
        $response->assertStatus(200);
        $response->assertSee('Test Station');
    }

    public function test_REQ_STA_IDX_050_pagination_default_10(): void
    {
        Station::factory()->count(15)->create();

        $response = $this->get(route('stations.index'));

        $response->assertStatus(200);
        // Default pagination = 10 items per page
        $response->assertViewHas('stations', function ($stations) {
            return $stations->count() === 10;
        });
    }

    public function test_REQ_STA_IDX_051_per_page_param(): void
    {
        Station::factory()->count(10)->create();

        $response = $this->get(route('stations.index', ['per_page' => 5]));

        $response->assertStatus(200);
        $response->assertViewHas('stations', function ($stations) {
            return $stations->count() === 5;
        });
    }
}
