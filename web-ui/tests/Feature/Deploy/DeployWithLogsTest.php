<?php

namespace Tests\Feature\Deploy;

use App\Models\Station;
use App\Services\KubernetesLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployWithLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deploy_includes_pod_log_retrieval_step(): void
    {
        Station::factory()->create();

        // Mock K8s service to return unavailable (no token in test env)
        $this->instance(KubernetesLogService::class, new KubernetesLogService());

        $response = $this->post(route('deploy.run'), ['reload_nodered' => false]);

        $response->assertStatus(200);
        $logs = implode("\n", $response->json('logs'));
        $this->assertStringContainsString('Step 3: Fetching pod logs', $logs);
    }

    public function test_deploy_succeeds_when_k8s_unavailable(): void
    {
        Station::factory()->create();

        $response = $this->post(route('deploy.run'), ['reload_nodered' => false]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));

        $logs = implode("\n", $response->json('logs'));
        // Should show warning, not error
        $this->assertStringContainsString('K8s API unavailable', $logs);
    }

    public function test_deploy_shows_filtered_logs_when_k8s_available(): void
    {
        Station::factory()->create();

        $mock = $this->createMock(KubernetesLogService::class);
        $mock->method('getPodLogs')->willReturn([
            'success' => true,
            'logs' => [
                '2026-02-20 10:00:00 [INFO] Device Templates loaded: 4 templates',
                '2026-02-20 10:00:01 [DEBUG] MQTT connected',
                '2026-02-20 10:00:02 [INFO] Reload trigger detected, forcing config reload...',
            ],
            'error' => null,
        ]);
        $mock->method('filterLogs')->willReturnCallback(function ($logs, $patterns) {
            return (new KubernetesLogService())->filterLogs($logs, $patterns);
        });

        $this->instance(KubernetesLogService::class, $mock);

        $response = $this->post(route('deploy.run'), ['reload_nodered' => false]);

        $response->assertStatus(200);
        $logs = implode("\n", $response->json('logs'));
        $this->assertStringContainsString('Node-RED logs:', $logs);
    }
}
