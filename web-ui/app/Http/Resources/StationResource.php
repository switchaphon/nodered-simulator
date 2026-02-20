<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'station_id' => $this->station_id,
            'station_code' => $this->station_code,
            'station_name' => $this->station_name,
            'is_enabled' => $this->is_enabled,
            'area' => $this->config_json['area'] ?? null,
            'runoff' => $this->config_json['runoff'] ?? null,
            'rain_to_rise_delay' => $this->config_json['rain_to_rise_delay'] ?? null,
            'passive_drainage_rate' => $this->config_json['passive_drainage_rate'] ?? null,
            'simulate_mode' => $this->config_json['simulate_mode'] ?? '0',
            'mqtt_targets' => $this->config_json['mqtt_targets'] ?? [],
            'devices_count' => $this->whenCounted('devices'),
            'devices' => DeviceResource::collection($this->whenLoaded('devices')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
