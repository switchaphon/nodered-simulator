<?php

namespace Tests\Feature\Station;

use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToggleStationTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_enabled_station_becomes_disabled(): void
    {
        $station = Station::factory()->create(['is_enabled' => true]);

        $response = $this->patch(route('stations.toggle-enabled', $station->id));

        $response->assertRedirect(route('stations.show', $station->id));
        $this->assertDatabaseHas('stations', [
            'id' => $station->id,
            'is_enabled' => false,
        ]);
    }

    public function test_toggle_disabled_station_becomes_enabled(): void
    {
        $station = Station::factory()->create(['is_enabled' => false]);

        $response = $this->patch(route('stations.toggle-enabled', $station->id));

        $response->assertRedirect(route('stations.show', $station->id));
        $this->assertDatabaseHas('stations', [
            'id' => $station->id,
            'is_enabled' => true,
        ]);
    }

    public function test_toggle_returns_flash_message(): void
    {
        $station = Station::factory()->create(['is_enabled' => true]);

        $response = $this->patch(route('stations.toggle-enabled', $station->id));

        $response->assertSessionHas('success');
    }

    public function test_toggle_nonexistent_station_returns_404(): void
    {
        $response = $this->patch(route('stations.toggle-enabled', 9999));

        $response->assertStatus(404);
    }

    public function test_show_page_displays_enabled_badge(): void
    {
        $station = Station::factory()->create(['is_enabled' => true]);

        $response = $this->get(route('stations.show', $station->id));

        $response->assertStatus(200);
        $response->assertSee('Enabled');
    }

    public function test_show_page_displays_disabled_badge(): void
    {
        $station = Station::factory()->create(['is_enabled' => false]);

        $response = $this->get(route('stations.show', $station->id));

        $response->assertStatus(200);
        $response->assertSee('Disabled');
    }

    public function test_index_page_displays_enabled_badge(): void
    {
        Station::factory()->create(['is_enabled' => true]);

        $response = $this->get(route('stations.index'));

        $response->assertStatus(200);
        $response->assertSee('Enabled');
    }

    public function test_index_page_displays_disabled_badge(): void
    {
        Station::factory()->create(['is_enabled' => false]);

        $response = $this->get(route('stations.index'));

        $response->assertStatus(200);
        $response->assertSee('Disabled');
    }
}
