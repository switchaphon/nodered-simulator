<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeviceTemplateResource;
use App\Models\DeviceTemplate;

class DeviceTemplateController extends Controller
{
    public function index()
    {
        return DeviceTemplateResource::collection(
            DeviceTemplate::withCount('devices')->get()
        );
    }

    public function show(string $templateId)
    {
        $template = DeviceTemplate::where('template_id', $templateId)
            ->withCount('devices')
            ->firstOrFail();

        return new DeviceTemplateResource($template);
    }
}
