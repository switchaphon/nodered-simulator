<?php

namespace Tests\Feature\Api;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    private function validStationData(array $overrides = []): array
    {
        return array_merge([
            'station_id' => (string) Str::uuid(),
            'station_code' => 'teststation001',
            'station_name' => 'Test Station',
            'area' => 10000,
            'runoff' => 0.3,
            'rain_to_rise_delay' => 15,
            'passive_drainage_rate' => 0.05,
            'simulate_mode' => true,
            'mqtt_targets' => ['dev-cluster'],
        ], $overrides);
    }

    public function test_REQ_API_STA_001_index_returns_all_stations(): void
    {
        Station::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/stations');

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
    }

    public function test_REQ_API_STA_002_show_by_station_id_uuid(): void
    {
        $station = Station::factory()->create();

        $response = $this->getJson("/api/v1/stations/{$station->station_id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.station_id', $station->station_id);
        $response->assertJsonPath('data.station_code', $station->station_code);
    }

    public function test_REQ_API_STA_003_show_404_nonexistent(): void
    {
        $response = $this->getJson('/api/v1/stations/' . Str::uuid());

        $response->assertStatus(404);
    }

    public function test_REQ_API_STA_004_store_creates_with_valid_data(): void
    {
        $data = $this->validStationData();

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(201);
        $response->assertJsonPath('data.station_id', $data['station_id']);
        $response->assertJsonPath('data.station_code', $data['station_code']);
        $response->assertJsonPath('data.station_name', $data['station_name']);
        $this->assertDatabaseHas('stations', [
            'station_id' => $data['station_id'],
            'station_code' => $data['station_code'],
        ]);
    }

    public function test_REQ_API_STA_005_store_422_missing_station_id(): void
    {
        $data = $this->validStationData();
        unset($data['station_id']);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_id');
    }

    public function test_REQ_API_STA_006_store_422_duplicate_station_id(): void
    {
        $existing = Station::factory()->create();
        $data = $this->validStationData([
            'station_id' => $existing->station_id,
            'station_code' => 'uniquecode',
        ]);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_id');
    }

    public function test_REQ_API_STA_007_store_422_invalid_uuid_format(): void
    {
        $data = $this->validStationData(['station_id' => 'not-a-uuid']);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_id');
    }

    public function test_REQ_API_STA_008_store_422_duplicate_station_code(): void
    {
        $existing = Station::factory()->create(['station_code' => 'teststation001']);
        $data = $this->validStationData(['station_code' => 'teststation001']);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_code');
    }

    public function test_REQ_API_STA_009_store_422_station_code_with_hyphens(): void
    {
        $data = $this->validStationData(['station_code' => 'test-station']);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_code');
    }

    public function test_REQ_API_STA_010_store_422_station_code_uppercase(): void
    {
        $data = $this->validStationData(['station_code' => 'STATION001']);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_code');
    }

    public function test_REQ_API_STA_011_store_accepts_mqtt_targets_as_array(): void
    {
        $data = $this->validStationData([
            'mqtt_targets' => ['dev-cluster', 'test-cluster'],
        ]);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(201);
        $response->assertJsonPath('data.mqtt_targets', ['dev-cluster', 'test-cluster']);
    }

    public function test_REQ_API_STA_012_store_converts_simulate_mode_bool_to_string(): void
    {
        $data = $this->validStationData(['simulate_mode' => true]);

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(201);
        $response->assertJsonPath('data.simulate_mode', '1');
    }

    public function test_REQ_API_STA_013_update_modifies_fields(): void
    {
        $station = Station::factory()->create();

        $response = $this->putJson("/api/v1/stations/{$station->station_id}", [
            'station_name' => 'Updated Name',
            'area' => 99999,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.station_name', 'Updated Name');
        $response->assertJsonPath('data.area', 99999);
    }

    public function test_REQ_API_STA_014_update_404_nonexistent(): void
    {
        $response = $this->putJson('/api/v1/stations/' . Str::uuid(), [
            'station_name' => 'Ghost',
        ]);

        $response->assertStatus(404);
    }

    public function test_REQ_API_STA_015_destroy_deletes_station_and_devices(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->count(2)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->deleteJson("/api/v1/stations/{$station->station_id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('stations', ['id' => $station->id]);
        $this->assertEquals(0, Device::where('station_id', $station->id)->count());
    }

    public function test_REQ_API_STA_016_destroy_404_nonexistent(): void
    {
        $response = $this->deleteJson('/api/v1/stations/' . Str::uuid());

        $response->assertStatus(404);
    }

    public function test_REQ_API_STA_017_show_includes_devices_when_requested(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->count(2)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->getJson("/api/v1/stations/{$station->station_id}?include=devices");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data.devices');
    }

    public function test_REQ_API_STA_018_index_returns_devices_count(): void
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();
        Device::factory()->count(3)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->getJson('/api/v1/stations');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.devices_count', 3);
    }

    public function test_REQ_API_STA_019_store_defaults_is_enabled_to_true(): void
    {
        $data = $this->validStationData();
        // Don't send is_enabled — should default to true

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(201);
        $response->assertJsonPath('data.is_enabled', true);
    }

    public function test_REQ_API_STA_020_update_can_set_is_enabled_false(): void
    {
        $station = Station::factory()->create(['is_enabled' => true]);

        $response = $this->putJson("/api/v1/stations/{$station->station_id}", [
            'is_enabled' => false,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_enabled', false);
    }

    public function test_REQ_API_STA_021_response_includes_both_station_id_and_station_code(): void
    {
        $data = $this->validStationData();

        $response = $this->postJson('/api/v1/stations', $data);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'station_id',
                'station_code',
                'station_name',
                'is_enabled',
                'area',
                'runoff',
                'rain_to_rise_delay',
                'passive_drainage_rate',
                'simulate_mode',
                'mqtt_targets',
                'created_at',
                'updated_at',
            ],
        ]);
    }
}
