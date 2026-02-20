<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeviceResource;
use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use App\Services\CommuIdGenerator;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index()
    {
        return DeviceResource::collection(
            Device::with(['station', 'deviceTemplate'])->get()
        );
    }

    public function show(string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)
            ->with(['station', 'deviceTemplate'])
            ->firstOrFail();

        return new DeviceResource($device);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'station_id' => 'required|string',
            'template_id' => 'required|string',
            'device_id' => 'required|string|max:255|unique:devices,device_id',
            'device_name' => 'required|string|max:255',
            'is_offline' => 'nullable|boolean',
        ]);

        $station = Station::where('station_id', $validated['station_id'])->first();
        if (!$station) {
            return response()->json([
                'message' => 'The selected station_id is invalid.',
                'errors' => ['station_id' => ['Station not found.']],
            ], 422);
        }

        $template = DeviceTemplate::where('template_id', $validated['template_id'])->first();
        if (!$template) {
            return response()->json([
                'message' => 'The selected template_id is invalid.',
                'errors' => ['template_id' => ['Template not found.']],
            ], 422);
        }

        $generator = new CommuIdGenerator();
        $commuId = $generator->generate($station->id, $template->id);

        if (Device::where('commu_id', $commuId)->exists()) {
            return response()->json([
                'message' => 'CommuID collision.',
                'errors' => ['commu_id' => ["A device with serial number {$commuId} already exists."]],
            ], 422);
        }

        $device = Device::create([
            'station_id' => $station->id,
            'device_template_id' => $template->id,
            'device_id' => $validated['device_id'],
            'commu_id' => $commuId,
            'device_name' => $validated['device_name'],
            'measurement' => $template->config_json['measurement'] ?? null,
            'type' => $template->config_json['type'] ?? null,
            'is_offline' => $validated['is_offline'] ?? false,
            'overrides_json' => [],
        ]);

        $device->load(['station', 'deviceTemplate']);

        return (new DeviceResource($device))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)->firstOrFail();

        $validated = $request->validate([
            'device_name' => 'sometimes|string|max:255',
            'is_offline' => 'sometimes|boolean',
            'overrides_json' => 'sometimes|nullable|array',
        ]);

        $device->update($validated);
        $device->load(['station', 'deviceTemplate']);

        return new DeviceResource($device);
    }

    public function destroy(string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)->firstOrFail();
        $device->delete();

        return response()->noContent();
    }
}
