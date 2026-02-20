<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_REQ_API_AUTH_001_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/v1/stations');

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_REQ_API_AUTH_002_invalid_token_returns_401(): void
    {
        $response = $this->getJson('/api/v1/stations', [
            'Authorization' => 'Bearer invalid-token-here',
        ]);

        $response->assertStatus(401);
    }

    public function test_REQ_API_AUTH_003_valid_token_accesses_protected_route(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/v1/stations');

        $response->assertStatus(200);
    }

    public function test_REQ_API_AUTH_004_web_routes_unaffected(): void
    {
        // Web routes should still work without any auth
        $response = $this->get('/stations');

        $response->assertStatus(200);
    }

    public function test_REQ_API_AUTH_005_api_returns_json_404_not_html(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/v1/stations/nonexistent-uuid');

        $response->assertStatus(404);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonStructure(['message']);
    }

    public function test_REQ_API_AUTH_006_api_returns_json_without_accept_header(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // Use raw call without Accept: application/json to test ForceJsonResponse middleware
        $response = $this->call('GET', '/api/v1/stations/nonexistent-uuid');

        $response->assertStatus(404);
        $response->assertJsonStructure(['message']);
        // Content should be JSON, not HTML
        $this->assertStringNotContainsString('<!DOCTYPE', $response->getContent());
    }
}
