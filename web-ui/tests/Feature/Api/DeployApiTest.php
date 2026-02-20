<?php

namespace Tests\Feature\Api;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeployApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_API_DEP_001_deploy_exports_and_returns_json(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Station::factory()->create();

        $response = $this->postJson('/api/v1/deploy', ['reload_nodered' => false]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'message', 'logs']);
    }

    public function test_REQ_API_DEP_002_export_returns_stats(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Station::factory()->create();

        $response = $this->postJson('/api/v1/deploy/export');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'stats' => ['templates', 'stations'],
        ]);
    }

    public function test_REQ_API_DEP_003_deploy_unauthenticated_returns_401(): void
    {
        $response = $this->postJson('/api/v1/deploy', ['reload_nodered' => false]);

        $response->assertStatus(401);
    }

    public function test_REQ_API_DEP_004_deploy_skips_reload_when_flag_false(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Station::factory()->create();

        $response = $this->postJson('/api/v1/deploy', ['reload_nodered' => false]);

        $response->assertStatus(200);
        $logs = implode("\n", $response->json('logs'));
        $this->assertStringContainsString('Skipped', $logs);
    }
}
