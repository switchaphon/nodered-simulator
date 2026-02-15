<?php

namespace Tests\Feature\Search;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_SRCH_001_returns_json(): void
    {
        $response = $this->getJson(route('api.search', ['q' => 'test']));

        $response->assertStatus(200);
        $response->assertJsonStructure(['stations', 'devices', 'templates']);
    }

    public function test_REQ_SRCH_002_returns_matching_stations(): void
    {
        Station::factory()->create(['station_name' => 'Alpha Pumping Station']);
        Station::factory()->create(['station_name' => 'Beta Gate Station']);

        $response = $this->getJson(route('api.search', ['q' => 'Alpha']));

        $response->assertStatus(200);
        $stations = $response->json('stations');
        $this->assertCount(1, $stations);
        $this->assertEquals('Alpha Pumping Station', $stations[0]['station_name']);
    }

    public function test_REQ_SRCH_003_returns_matching_devices(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_name' => 'Main Water Pump',
        ]);

        $response = $this->getJson(route('api.search', ['q' => 'Main Water']));

        $response->assertStatus(200);
        $devices = $response->json('devices');
        $this->assertCount(1, $devices);
        $this->assertEquals('Main Water Pump', $devices[0]['device_name']);
    }

    public function test_REQ_SRCH_004_returns_matching_templates(): void
    {
        DeviceTemplate::factory()->create(['template_name' => 'Water Pump v2']);

        $response = $this->getJson(route('api.search', ['q' => 'Pump v2']));

        $response->assertStatus(200);
        $templates = $response->json('templates');
        $this->assertCount(1, $templates);
        $this->assertEquals('Water Pump v2', $templates[0]['template_name']);
    }

    public function test_REQ_SRCH_005_short_query_returns_empty(): void
    {
        Station::factory()->create();

        $response = $this->getJson(route('api.search', ['q' => 'a']));

        $response->assertStatus(200);
        $this->assertEmpty($response->json('stations'));
        $this->assertEmpty($response->json('devices'));
        $this->assertEmpty($response->json('templates'));
    }

    public function test_REQ_SRCH_006_no_match_returns_empty(): void
    {
        Station::factory()->create(['station_name' => 'Alpha Station']);

        $response = $this->getJson(route('api.search', ['q' => 'zzzzz']));

        $response->assertStatus(200);
        $this->assertEmpty($response->json('stations'));
    }

    public function test_REQ_SRCH_007_limits_to_5_per_category(): void
    {
        for ($i = 0; $i < 7; $i++) {
            Station::factory()->create(['station_name' => "Searchable Station {$i}"]);
        }

        $response = $this->getJson(route('api.search', ['q' => 'Searchable']));

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('stations'));
    }

    public function test_REQ_SRCH_008_includes_url_in_response(): void
    {
        Station::factory()->create(['station_name' => 'URL Test Station']);

        $response = $this->getJson(route('api.search', ['q' => 'URL Test']));

        $response->assertStatus(200);
        $stations = $response->json('stations');
        $this->assertArrayHasKey('url', $stations[0]);
        $this->assertStringContainsString('/stations/', $stations[0]['url']);
    }
}
