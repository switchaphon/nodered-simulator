<?php

namespace App\Http\Controllers;

use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StationController extends Controller
{
    /**
     * Display a listing of all stations.
     */
    public function index(Request $request)
    {
        $query = Station::with('devices');

        // Search functionality
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('station_name', 'LIKE', "%{$search}%")
                    ->orWhere('station_id', 'LIKE', "%{$search}%");
            });
        }

        // Filter by enabled status
        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('is_enabled', $request->input('status'));
        }

        // Filter by simulate_mode (stored as string "1" or "0" in config_json)
        if ($request->has('simulate_mode') && $request->input('simulate_mode') !== '') {
            $simulateModeValue = $request->input('simulate_mode'); // "1" or "0"
            $query->whereRaw("json_extract(config_json, '$.simulate_mode') = ?", [$simulateModeValue]);
        }

        // Filter by mqtt_target
        if ($mqttTarget = $request->input('mqtt_target')) {
            $query->whereJsonContains('config_json->mqtt_targets', $mqttTarget);
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'updated_at');
        $sortOrder = $request->input('sort_order', 'desc');

        // Validate sort fields
        $allowedSortFields = ['station_id', 'station_name', 'created_at', 'updated_at'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'updated_at';
        }

        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->input('per_page', 10);
        $stations = $query->paginate($perPage)->withQueryString();

        return view('stations.index', compact('stations'));
    }

    /**
     * Show the form for creating a new station.
     */
    public function create()
    {
        return view('stations.create');
    }

    /**
     * Store a newly created station in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'station_id' => 'required|string|max:255|unique:stations,station_id|lowercase',
            'station_name' => 'required|string|max:255',
            'area' => 'required|numeric|min:0',
            'runoff' => 'required|numeric|min:0|max:1',
            'rain_to_rise_delay' => 'required|numeric|min:0',
            'passive_drainage_rate' => 'required|numeric|min:0',
            'simulate_mode' => 'nullable',
            'mqtt_targets' => 'nullable|string',
        ]);

        // Convert station_id to lowercase
        $validated['station_id'] = strtolower($validated['station_id']);

        // Parse MQTT targets from comma-separated string
        $mqttTargets = [];
        if (!empty($validated['mqtt_targets'])) {
            $mqttTargets = array_map('trim', explode(',', $validated['mqtt_targets']));
        }

        // Build config_json (simulate_mode stored as string "1" or "0")
        $configJson = [
            'area' => (float) $validated['area'],
            'runoff' => (float) $validated['runoff'],
            'rain_to_rise_delay' => (int) $validated['rain_to_rise_delay'],
            'passive_drainage_rate' => (float) $validated['passive_drainage_rate'],
            'simulate_mode' => $request->has('simulate_mode') ? '1' : '0',
            'mqtt_targets' => $mqttTargets,
        ];

        $station = Station::create([
            'station_id' => $validated['station_id'],
            'station_name' => $validated['station_name'],
            'config_json' => $configJson,
        ]);

        return redirect()
            ->route('stations.show', $station->id)
            ->with('success', 'Station created successfully.');
    }

    /**
     * Display the specified station with its devices.
     */
    public function show($id)
    {
        $station = Station::with(['devices.deviceTemplate'])->findOrFail($id);

        return view('stations.show', compact('station'));
    }

    /**
     * Show the form for editing the specified station.
     */
    public function edit($id)
    {
        $station = Station::findOrFail($id);

        return view('stations.edit', compact('station'));
    }

    /**
     * Update the specified station in storage.
     */
    public function update(Request $request, $id)
    {
        $station = Station::findOrFail($id);

        $validated = $request->validate([
            'station_id' => 'required|string|max:255|lowercase|unique:stations,station_id,' . $station->id,
            'station_name' => 'required|string|max:255',
            'area' => 'required|numeric|min:0',
            'runoff' => 'required|numeric|min:0|max:1',
            'rain_to_rise_delay' => 'required|numeric|min:0',
            'passive_drainage_rate' => 'required|numeric|min:0',
            'simulate_mode' => 'nullable',
            'mqtt_targets' => 'nullable|string',
        ]);

        // Convert station_id to lowercase
        $validated['station_id'] = strtolower($validated['station_id']);

        // Parse MQTT targets from comma-separated string
        $mqttTargets = [];
        if (!empty($validated['mqtt_targets'])) {
            $mqttTargets = array_map('trim', explode(',', $validated['mqtt_targets']));
        }

        // Build config_json (simulate_mode stored as string "1" or "0")
        $configJson = [
            'area' => (float) $validated['area'],
            'runoff' => (float) $validated['runoff'],
            'rain_to_rise_delay' => (int) $validated['rain_to_rise_delay'],
            'passive_drainage_rate' => (float) $validated['passive_drainage_rate'],
            'simulate_mode' => $request->has('simulate_mode') ? '1' : '0',
            'mqtt_targets' => $mqttTargets,
        ];

        $station->update([
            'station_id' => $validated['station_id'],
            'station_name' => $validated['station_name'],
            'config_json' => $configJson,
        ]);

        return redirect()
            ->route('stations.show', $station->id)
            ->with('success', 'Station updated successfully.');
    }

    /**
     * Toggle the enabled/disabled status of a station.
     */
    public function toggleEnabled($id)
    {
        $station = Station::findOrFail($id);

        $station->update(['is_enabled' => !$station->is_enabled]);

        $status = $station->is_enabled ? 'enabled' : 'disabled';

        return redirect()
            ->route('stations.show', $station->id)
            ->with('success', "Station {$status} successfully.");
    }

    /**
     * Remove the specified station from storage.
     */
    public function destroy($id)
    {
        $station = Station::findOrFail($id);

        // Delete all devices associated with this station
        $station->devices()->delete();

        // Delete the station
        $station->delete();

        return redirect()
            ->route('stations.index')
            ->with('success', 'Station deleted successfully.');
    }
}
