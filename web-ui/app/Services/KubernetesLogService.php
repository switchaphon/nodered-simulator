<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class KubernetesLogService
{
    private ?string $token = null;
    private ?string $caCert = null;
    private ?string $namespace = null;
    private string $apiBase = 'https://kubernetes.default.svc';

    public function __construct()
    {
        $tokenPath  = '/var/run/secrets/kubernetes.io/serviceaccount/token';
        $caCertPath = '/var/run/secrets/kubernetes.io/serviceaccount/ca.crt';
        $nsPath     = '/var/run/secrets/kubernetes.io/serviceaccount/namespace';

        if (file_exists($tokenPath)) {
            $this->token     = trim(file_get_contents($tokenPath));
            $this->caCert    = $caCertPath;
            $this->namespace = file_exists($nsPath)
                ? trim(file_get_contents($nsPath))
                : env('K8S_NAMESPACE', 'default');
        }
    }

    /**
     * Resolve actual pod name from app label (Deployment pods have random suffixes).
     */
    public function resolvePodName(string $appLabel): ?string
    {
        if (!$this->token) {
            return null;
        }

        try {
            $ns  = $this->namespace ?? env('K8S_NAMESPACE', 'default');
            $url = "{$this->apiBase}/api/v1/namespaces/{$ns}/pods"
                 . "?labelSelector=app={$appLabel}&limit=1";

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_HTTPHEADER     => ["Authorization: Bearer {$this->token}"],
                CURLOPT_CAINFO         => $this->caCert,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError || $httpCode !== 200) {
                return null;
            }

            $data = json_decode($response, true);
            return $data['items'][0]['metadata']['name'] ?? null;

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Fetch recent logs from a pod (resolves actual pod name from app label).
     *
     * @return array{success: bool, logs: array|null, error: string|null}
     */
    public function getPodLogs(string $appLabel, int $tailLines = 20, int $sinceSeconds = 10): array
    {
        if (!$this->token) {
            return ['success' => false, 'logs' => null, 'error' => 'K8s API unavailable'];
        }

        try {
            $podName = $this->resolvePodName($appLabel);
            if (!$podName) {
                throw new \RuntimeException("No running pod found for app={$appLabel}");
            }

            $ns  = $this->namespace ?? env('K8S_NAMESPACE', 'default');
            $url = "{$this->apiBase}/api/v1/namespaces/{$ns}/pods/{$podName}/log"
                 . "?tailLines={$tailLines}&sinceSeconds={$sinceSeconds}";

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_HTTPHEADER     => ["Authorization: Bearer {$this->token}"],
                CURLOPT_CAINFO         => $this->caCert,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                throw new \RuntimeException("cURL error: {$curlError}");
            }
            if ($httpCode !== 200) {
                throw new \RuntimeException("K8s API returned HTTP {$httpCode}: {$response}");
            }

            $lines = array_values(
                array_filter(explode("\n", $response), fn($line) => !empty(trim($line)))
            );

            return ['success' => true, 'logs' => $lines, 'error' => null];

        } catch (\Exception $e) {
            Log::error("K8s log fetch failed for {$appLabel}: " . $e->getMessage());
            return ['success' => false, 'logs' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Filter log lines by regex patterns.
     */
    public function filterLogs(array $logs, array $patterns): array
    {
        $filtered = [];
        foreach ($logs as $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line)) {
                    $filtered[] = $line;
                    break;
                }
            }
        }
        return $filtered;
    }
}
