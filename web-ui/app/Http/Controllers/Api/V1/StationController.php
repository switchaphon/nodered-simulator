<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StationResource;
use App\Models\Station;
use Illuminate\Http\Request;

class StationController extends Controller
{
    public function index()
    {
        return StationResource::collection(
            Station::withCount('devices')->get()
        );
    }

    public function show(string $stationId)
    {
        $query = Station::where('station_id', $stationId)->withCount('devices');

        if (request()->query('include') === 'devices') {
            $query->with('devices.deviceTemplate');
        }

        $station = $query->firstOrFail();

        return new StationResource($station);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'station_id' => 'required|uuid|unique:stations,station_id',
            'station_code' => 'required|string|max:255|alpha_num:ascii|lowercase|unique:stations,station_code',
            'station_name' => 'required|string|max:255',
            'area' => 'required|numeric|min:0',
            'runoff' => 'required|numeric|min:0|max:1',
            'rain_to_rise_delay' => 'required|numeric|min:0',
            'passive_drainage_rate' => 'required|numeric|min:0',
            'simulate_mode' => 'nullable|boolean',
            'is_enabled' => 'sometimes|boolean',
            'mqtt_targets' => 'nullable|array',
            'mqtt_targets.*' => 'string',
        ]);

        $configJson = [
            'area' => (float) $validated['area'],
            'runoff' => (float) $validated['runoff'],
            'rain_to_rise_delay' => (int) $validated['rain_to_rise_delay'],
            'passive_drainage_rate' => (float) $validated['passive_drainage_rate'],
            'simulate_mode' => $request->boolean('simulate_mode') ? '1' : '0',
            'mqtt_targets' => $validated['mqtt_targets'] ?? [],
        ];

        $createData = [
            'station_id' => $validated['station_id'],
            'station_code' => $validated['station_code'],
            'station_name' => $validated['station_name'],
            'config_json' => $configJson,
        ];

        $createData['is_enabled'] = $validated['is_enabled'] ?? true;

        $station = Station::create($createData);

        return (new StationResource($station->loadCount('devices')))
            ->response()->setStatusCode(201);
    }

    public function update(Request $request, string $stationId)
    {
        $station = Station::where('station_id', $stationId)->firstOrFail();

        $validated = $request->validate([
            'station_name' => 'sometimes|string|max:255',
            'area' => 'sometimes|numeric|min:0',
            'runoff' => 'sometimes|numeric|min:0|max:1',
            'rain_to_rise_delay' => 'sometimes|numeric|min:0',
            'passive_drainage_rate' => 'sometimes|numeric|min:0',
            'simulate_mode' => 'nullable|boolean',
            'is_enabled' => 'sometimes|boolean',
            'mqtt_targets' => 'nullable|array',
            'mqtt_targets.*' => 'string',
        ]);

        $currentConfig = $station->config_json;
        $configJson = [
            'area' => (float) ($validated['area'] ?? $currentConfig['area']),
            'runoff' => (float) ($validated['runoff'] ?? $currentConfig['runoff']),
            'rain_to_rise_delay' => (int) ($validated['rain_to_rise_delay'] ?? $currentConfig['rain_to_rise_delay']),
            'passive_drainage_rate' => (float) ($validated['passive_drainage_rate'] ?? $currentConfig['passive_drainage_rate']),
            'simulate_mode' => $request->has('simulate_mode')
                ? ($request->boolean('simulate_mode') ? '1' : '0')
                : ($currentConfig['simulate_mode'] ?? '0'),
            'mqtt_targets' => $validated['mqtt_targets'] ?? $currentConfig['mqtt_targets'] ?? [],
        ];

        $updateData = ['config_json' => $configJson];

        if (array_key_exists('station_name', $validated)) {
            $updateData['station_name'] = $validated['station_name'];
        }
        if (array_key_exists('is_enabled', $validated)) {
            $updateData['is_enabled'] = $validated['is_enabled'];
        }

        $station->update($updateData);

        return new StationResource($station->loadCount('devices'));
    }

    public function destroy(string $stationId)
    {
        $station = Station::where('station_id', $stationId)->firstOrFail();

        $station->devices()->delete();
        $station->delete();

        return response()->noContent();
    }
}
