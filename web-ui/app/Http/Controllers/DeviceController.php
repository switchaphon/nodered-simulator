<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    /**
     * Show the form for creating a new device.
     */
    public function create(Request $request)
    {
        $stationId = $request->query('station_id');
        $station = $stationId ? Station::findOrFail($stationId) : null;
        $stations = Station::all();
        $templates = DeviceTemplate::all();

        return view('devices.create', compact('stations', 'templates', 'station'));
    }

    /**
     * Store a newly created device in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'station_id' => 'required|exists:stations,id',
            'device_template_id' => 'required|exists:device_templates,id',
            'device_id' => 'required|string|max:255|unique:devices,device_id',
            'commu_id' => 'required|string|max:255',
            'device_name' => 'required|string|max:255',
            'is_offline' => 'boolean',
        ]);

        $device = Device::create([
            'station_id' => $validated['station_id'],
            'device_template_id' => $validated['device_template_id'],
            'device_id' => $validated['device_id'],
            'commu_id' => $validated['commu_id'],
            'device_name' => $validated['device_name'],
            'is_offline' => $validated['is_offline'] ?? false,
            'overrides_json' => [], // Start with empty overrides
        ]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Device created successfully.');
    }

    /**
     * Display the specified device with its template and sensors.
     */
    public function show($id)
    {
        $device = Device::with(['deviceTemplate', 'station'])->findOrFail($id);

        return view('devices.show', compact('device'));
    }

    /**
     * Show the form for editing the specified device.
     */
    public function edit($id)
    {
        $device = Device::with(['deviceTemplate', 'station'])->findOrFail($id);
        $stations = Station::all();
        $templates = DeviceTemplate::all();

        return view('devices.edit', compact('device', 'stations', 'templates'));
    }

    /**
     * Update the specified device in storage.
     */
    public function update(Request $request, $id)
    {
        $device = Device::findOrFail($id);

        $validated = $request->validate([
            'station_id' => 'required|exists:stations,id',
            'device_template_id' => 'required|exists:device_templates,id',
            'device_id' => 'required|string|max:255|unique:devices,device_id,' . $device->id,
            'commu_id' => 'required|string|max:255',
            'device_name' => 'required|string|max:255',
            'is_offline' => 'boolean',
        ]);

        $device->update([
            'station_id' => $validated['station_id'],
            'device_template_id' => $validated['device_template_id'],
            'device_id' => $validated['device_id'],
            'commu_id' => $validated['commu_id'],
            'device_name' => $validated['device_name'],
            'is_offline' => $validated['is_offline'] ?? false,
        ]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Device updated successfully.');
    }

    /**
     * Remove the specified device from storage.
     */
    public function destroy($id)
    {
        $device = Device::findOrFail($id);
        $stationId = $device->station_id;

        $device->delete();

        return redirect()
            ->route('stations.show', $stationId)
            ->with('success', 'Device deleted successfully.');
    }
}
