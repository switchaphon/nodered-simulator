<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'device_id' => $this->device_id,
            'station_id' => $this->whenLoaded('station', fn () => $this->station->station_id, null),
            'station_code' => $this->whenLoaded('station', fn () => $this->station->station_code, null),
            'template_id' => $this->whenLoaded('deviceTemplate', fn () => $this->deviceTemplate->template_id, null),
            'commu_id' => $this->commu_id,
            'device_name' => $this->device_name,
            'measurement' => $this->measurement,
            'type' => $this->type,
            'is_offline' => $this->is_offline,
            'overrides_json' => $this->overrides_json,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
