<?php

namespace Tests\Feature\Api;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeviceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    private function createStationAndTemplate(): array
    {
        $station = Station::factory()->create();
        $template = DeviceTemplate::factory()->create();

        return [$station, $template];
    }

    public function test_REQ_API_DEV_001_index_returns_all_devices(): void
    {
        [$station, $template] = $this->createStationAndTemplate();
        Device::factory()->count(3)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->getJson('/api/v1/devices');

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'device_id',
                    'station_id',
                    'station_code',
                    'template_id',
                    'commu_id',
                    'device_name',
                    'is_offline',
                    'overrides_json',
                ],
            ],
        ]);
        // station_id should be UUID string, not null
        $this->assertNotNull($response->json('data.0.station_id'));
        $this->assertNotNull($response->json('data.0.station_code'));
        $this->assertNotNull($response->json('data.0.template_id'));
    }

    public function test_REQ_API_DEV_002_show_by_device_id_string(): void
    {
        [$station, $template] = $this->createStationAndTemplate();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->getJson("/api/v1/devices/{$device->device_id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.device_id', $device->device_id);
        $this->assertNotNull($response->json('data.station_id'));
        $this->assertNotNull($response->json('data.template_id'));
    }

    public function test_REQ_API_DEV_003_show_404_nonexistent(): void
    {
        $response = $this->getJson('/api/v1/devices/nonexistent-device-uuid');

        $response->assertStatus(404);
    }

    public function test_REQ_API_DEV_004_store_creates_with_auto_commu_id(): void
    {
        [$station, $template] = $this->createStationAndTemplate();

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => $station->station_id,
            'template_id' => $template->template_id,
            'device_id' => 'new-device-uuid-001',
            'device_name' => 'New Pump',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.device_name', 'New Pump');
        // commu_id should be auto-generated
        $this->assertNotNull($response->json('data.commu_id'));
        $this->assertNotEmpty($response->json('data.commu_id'));
    }

    public function test_REQ_API_DEV_005_store_resolves_station_id_uuid(): void
    {
        [$station, $template] = $this->createStationAndTemplate();

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => $station->station_id,  // UUID string
            'template_id' => $template->template_id,
            'device_id' => 'uuid-resolve-test',
            'device_name' => 'Resolve Test',
        ]);

        $response->assertStatus(201);
        // Response should include the station's UUID string
        $response->assertJsonPath('data.station_id', $station->station_id);
        $response->assertJsonPath('data.station_code', $station->station_code);
    }

    public function test_REQ_API_DEV_006_store_resolves_template_id_string(): void
    {
        [$station, $template] = $this->createStationAndTemplate();

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => $station->station_id,
            'template_id' => $template->template_id,  // string like "WATER_PUMP_v1"
            'device_id' => 'template-resolve-test',
            'device_name' => 'Template Test',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.template_id', $template->template_id);
    }

    public function test_REQ_API_DEV_007_store_422_nonexistent_station_id(): void
    {
        $template = DeviceTemplate::factory()->create();

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => '00000000-0000-0000-0000-000000000000',
            'template_id' => $template->template_id,
            'device_id' => 'bad-station-test',
            'device_name' => 'Bad Station',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('station_id');
    }

    public function test_REQ_API_DEV_008_store_422_nonexistent_template_id(): void
    {
        $station = Station::factory()->create();

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => $station->station_id,
            'template_id' => 'NONEXISTENT_v99',
            'device_id' => 'bad-template-test',
            'device_name' => 'Bad Template',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('template_id');
    }

    public function test_REQ_API_DEV_009_store_422_duplicate_device_id(): void
    {
        [$station, $template] = $this->createStationAndTemplate();
        Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => 'duplicate-uuid',
        ]);

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => $station->station_id,
            'template_id' => $template->template_id,
            'device_id' => 'duplicate-uuid',
            'device_name' => 'Duplicate',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('device_id');
    }

    public function test_REQ_API_DEV_010_update_modifies_allowed_fields(): void
    {
        [$station, $template] = $this->createStationAndTemplate();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->putJson("/api/v1/devices/{$device->device_id}", [
            'device_name' => 'Renamed Device',
            'is_offline' => true,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.device_name', 'Renamed Device');
        $response->assertJsonPath('data.is_offline', true);
    }

    public function test_REQ_API_DEV_011_update_ignores_immutable_fields(): void
    {
        [$station, $template] = $this->createStationAndTemplate();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);
        $originalCommuId = $device->commu_id;

        $response = $this->putJson("/api/v1/devices/{$device->device_id}", [
            'device_name' => 'Updated',
            'commu_id' => 'HACKED-COMMU-ID',
        ]);

        $response->assertStatus(200);
        // commu_id should NOT be changed
        $device->refresh();
        $this->assertEquals($originalCommuId, $device->commu_id);
    }

    public function test_REQ_API_DEV_012_destroy_deletes_device(): void
    {
        [$station, $template] = $this->createStationAndTemplate();
        $device = Device::factory()->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->deleteJson("/api/v1/devices/{$device->device_id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('devices', ['id' => $device->id]);
    }

    public function test_REQ_API_DEV_013_destroy_404_nonexistent(): void
    {
        $response = $this->deleteJson('/api/v1/devices/nonexistent-uuid');

        $response->assertStatus(404);
    }

    public function test_REQ_API_DEV_014_store_commu_id_not_accepted_in_input(): void
    {
        [$station, $template] = $this->createStationAndTemplate();

        $response = $this->postJson('/api/v1/devices', [
            'station_id' => $station->station_id,
            'template_id' => $template->template_id,
            'device_id' => 'commu-test-uuid',
            'device_name' => 'CommuId Override Test',
            'commu_id' => 'HACKED-COMMU-ID',  // should be ignored
        ]);

        $response->assertStatus(201);
        // commu_id should be auto-generated, not the hacked value
        $this->assertNotEquals('HACKED-COMMU-ID', $response->json('data.commu_id'));
    }
}
