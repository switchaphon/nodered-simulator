<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'template_id' => $this->template_id,
            'template_name' => $this->template_name,
            'measurement' => $this->measurement,
            'type' => $this->type,
            'config_json' => $this->config_json,
            'devices_count' => $this->whenCounted('devices'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
