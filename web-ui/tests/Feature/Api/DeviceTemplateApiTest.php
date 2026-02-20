<?php

namespace Tests\Feature\Api;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeviceTemplateApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_REQ_API_TPL_001_index_returns_all_templates(): void
    {
        DeviceTemplate::factory()->create();
        DeviceTemplate::factory()->cctv()->create();

        $response = $this->getJson('/api/v1/templates');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'template_id',
                    'template_name',
                    'measurement',
                    'type',
                    'config_json',
                    'devices_count',
                    'created_at',
                    'updated_at',
                ],
            ],
        ]);
    }

    public function test_REQ_API_TPL_002_show_returns_template_by_template_id_string(): void
    {
        $template = DeviceTemplate::factory()->create();
        $station = Station::factory()->create();
        Device::factory()->count(3)->create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
        ]);

        $response = $this->getJson("/api/v1/templates/{$template->template_id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.template_id', $template->template_id);
        $response->assertJsonPath('data.devices_count', 3);
    }

    public function test_REQ_API_TPL_003_show_returns_404_for_nonexistent(): void
    {
        $response = $this->getJson('/api/v1/templates/NONEXISTENT_v99');

        $response->assertStatus(404);
    }

    public function test_REQ_API_TPL_004_no_store_update_delete_routes(): void
    {
        // POST (store) should not exist
        $response = $this->postJson('/api/v1/templates', []);
        $response->assertStatus(405);

        // PUT (update) should not exist
        $response = $this->putJson('/api/v1/templates/WATER_PUMP_v1', []);
        $response->assertStatus(405);

        // DELETE should not exist
        $response = $this->deleteJson('/api/v1/templates/WATER_PUMP_v1');
        $response->assertStatus(405);
    }
}
