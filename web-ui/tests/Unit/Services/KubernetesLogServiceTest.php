<?php

namespace Tests\Unit\Services;

use App\Services\KubernetesLogService;
use Tests\TestCase;

class KubernetesLogServiceTest extends TestCase
{
    public function test_get_pod_logs_returns_unavailable_when_no_token(): void
    {
        $service = new KubernetesLogService();

        $result = $service->getPodLogs('nodered-0-app');

        $this->assertFalse($result['success']);
        $this->assertNull($result['logs']);
        $this->assertEquals('K8s API unavailable', $result['error']);
    }

    public function test_filter_logs_matches_patterns(): void
    {
        $service = new KubernetesLogService();

        $logs = [
            '2026-02-20 10:00:00 [INFO] Device Templates loaded: 4 templates',
            '2026-02-20 10:00:01 [INFO] Stations Configuration loaded',
            '2026-02-20 10:00:02 [DEBUG] MQTT connected',
            '2026-02-20 10:00:03 [INFO] Random other log line',
        ];

        $filtered = $service->filterLogs($logs, [
            '/Device Templates loaded/',
            '/Stations Configuration/',
        ]);

        $this->assertCount(2, $filtered);
        $this->assertStringContainsString('Device Templates loaded', $filtered[0]);
        $this->assertStringContainsString('Stations Configuration', $filtered[1]);
    }

    public function test_filter_logs_returns_empty_when_no_match(): void
    {
        $service = new KubernetesLogService();

        $logs = [
            '2026-02-20 10:00:00 [INFO] Random log line',
            '2026-02-20 10:00:01 [DEBUG] Another log line',
        ];

        $filtered = $service->filterLogs($logs, [
            '/Device Templates loaded/',
        ]);

        $this->assertCount(0, $filtered);
    }

    public function test_filter_logs_handles_empty_input(): void
    {
        $service = new KubernetesLogService();

        $filtered = $service->filterLogs([], ['/some pattern/']);

        $this->assertCount(0, $filtered);
    }

    public function test_resolve_pod_name_returns_null_when_no_token(): void
    {
        $service = new KubernetesLogService();

        $result = $service->resolvePodName('nodered-0-app');

        $this->assertNull($result);
    }
}
