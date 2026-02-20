<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;

class CommuIdGenerator
{
    /**
     * Generate a commu_id (= serial number per REQ-CID-007).
     * Format: STATIONID-NNN-MEASUREMENTKEY
     */
    public function generate(int $stationId, int $templateId): string
    {
        $station = Station::findOrFail($stationId);
        $template = DeviceTemplate::findOrFail($templateId);
        $measurementKey = $this->getMeasurementKey($template);
        $stationPrefix = strtoupper($station->station_code);
        $nextNumber = $this->getNextRunningNumber($stationId, $measurementKey, $stationPrefix);

        return sprintf('%s-%03d-%s', $stationPrefix, $nextNumber, $measurementKey);
    }

    /**
     * Derive the measurement key from a template.
     * REQ-CID-003: If measurement=MEASUREMENT_DEVICE, use type field instead.
     * Remove underscores, uppercase.
     */
    public function getMeasurementKey(DeviceTemplate $template): string
    {
        $config = $template->config_json;
        $measurement = $config['measurement'] ?? '';

        if ($measurement === 'MEASUREMENT_DEVICE') {
            $key = $config['type'] ?? $measurement;
        } else {
            $key = $measurement;
        }

        return strtoupper(str_replace('_', '', $key));
    }

    /**
     * Calculate the next running number for a measurement key within a station.
     * REQ-CID-002: Scoped per station, per measurement key. Based on highest existing.
     */
    public function getNextRunningNumber(int $stationId, string $measurementKey, string $stationPrefix): int
    {
        $pattern = $stationPrefix . '-%-' . $measurementKey;

        $maxNumber = Device::where('station_id', $stationId)
            ->where('commu_id', 'LIKE', $pattern)
            ->get()
            ->map(function ($device) use ($stationPrefix) {
                $withoutPrefix = substr($device->commu_id, strlen($stationPrefix) + 1);
                $parts = explode('-', $withoutPrefix, 2);
                return (int) $parts[0];
            })
            ->max();

        return ($maxNumber ?? 0) + 1;
    }
}
