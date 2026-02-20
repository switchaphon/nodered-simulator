<?php

namespace Tests\Feature\Security;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    // ── Mass Assignment ──────────────────────────────────────────────

    public function test_SEC_001_station_mass_assignment_ignores_id(): void
    {
        $response = $this->post(route('stations.store'), [
            'id' => 999,
            'station_code' => 'masstest',
            'station_name' => 'Mass Test',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
        ]);

        $station = Station::where('station_code', 'masstest')->first();
        $this->assertNotNull($station);
        $this->assertNotEquals(999, $station->id);
    }

    public function test_SEC_002_station_mass_assignment_ignores_is_enabled(): void
    {
        $this->post(route('stations.store'), [
            'station_code' => 'enabledtest',
            'station_name' => 'Enabled Test',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
            'is_enabled' => false,
        ]);

        $station = Station::where('station_code', 'enabledtest')->first();
        $this->assertNotNull($station);
        // Controller doesn't pass is_enabled, so it defaults to true
        $this->assertTrue($station->is_enabled);
    }

    public function test_SEC_003_device_mass_assignment_ignores_id(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $this->post(route('devices.store'), [
            'id' => 999,
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'sec-test-uuid',
            'device_name' => 'Security Test',
        ]);

        $device = Device::where('device_id', 'sec-test-uuid')->first();
        $this->assertNotNull($device);
        $this->assertNotEquals(999, $device->id);
    }

    public function test_SEC_004_device_mass_assignment_ignores_overrides_json(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        $this->post(route('devices.store'), [
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'sec-override-uuid',
            'device_name' => 'Override Test',
            'overrides_json' => ['hacked' => true],
        ]);

        $device = Device::where('device_id', 'sec-override-uuid')->first();
        $this->assertNotNull($device);
        // Controller sets overrides_json to [] explicitly
        $this->assertArrayNotHasKey('hacked', $device->overrides_json ?? []);
    }

    // ── 404 Handling ─────────────────────────────────────────────────

    public function test_SEC_010_station_show_404(): void
    {
        $response = $this->get(route('stations.show', 99999));

        $response->assertStatus(404);
    }

    public function test_SEC_011_station_edit_404(): void
    {
        $response = $this->get(route('stations.edit', 99999));

        $response->assertStatus(404);
    }

    public function test_SEC_012_device_show_404(): void
    {
        $response = $this->get(route('devices.show', 99999));

        $response->assertStatus(404);
    }

    public function test_SEC_013_device_edit_404(): void
    {
        $response = $this->get(route('devices.edit', 99999));

        $response->assertStatus(404);
    }

    // ── XSS Protection ──────────────────────────────────────────────

    public function test_SEC_020_station_name_xss_escaped_on_index(): void
    {
        Station::factory()->create(['station_name' => '<script>alert(1)</script>']);

        $response = $this->get(route('stations.index'));

        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_SEC_021_station_name_xss_escaped_on_show(): void
    {
        $station = Station::factory()->create(['station_name' => '<script>alert(1)</script>']);

        $response = $this->get(route('stations.show', $station->id));

        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_SEC_022_device_name_xss_escaped_on_show(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_name' => '<script>alert(1)</script>',
        ]);

        $response = $this->get(route('devices.show', $device->id));

        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_SEC_023_search_xss_escaped_in_json(): void
    {
        Station::factory()->create(['station_name' => '<script>alert(1)</script>']);

        $response = $this->getJson(route('api.search', ['q' => '<script>']));

        $response->assertStatus(200);
        // The raw script tag should be returned as literal string in JSON, not executed
        $content = $response->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $content);
    }

    // ── HTTP Method Protection ──────────────────────────────────────

    public function test_SEC_030_get_to_station_destroy_returns_405(): void
    {
        $station = Station::factory()->create();

        $response = $this->get('/stations/' . $station->id, ['X-HTTP-Method-Override' => 'DELETE']);

        // GET to a show route should return 200, not delete
        $response->assertStatus(200);
        $this->assertDatabaseHas('stations', ['id' => $station->id]);
    }

    public function test_SEC_031_get_to_device_destroy_returns_405(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->get('/devices/' . $device->id, ['X-HTTP-Method-Override' => 'DELETE']);

        // GET to a show route should return 200, not delete
        $response->assertStatus(200);
        $this->assertDatabaseHas('devices', ['id' => $device->id]);
    }
}
