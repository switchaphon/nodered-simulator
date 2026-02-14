<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceTemplate;
use App\Models\Station;
use App\Services\CommuIdGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    /**
     * Display a listing of all devices.
     */
    public function index(Request $request)
    {
        $query = Device::with(['station', 'deviceTemplate']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('device_name', 'LIKE', "%{$search}%")
                    ->orWhere('commu_id', 'LIKE', "%{$search}%")
                    ->orWhereHas('station', function ($sq) use ($search) {
                        $sq->where('station_name', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($templateId = $request->input('template')) {
            $query->where('device_template_id', $templateId);
        }

        if ($request->input('status') === 'online') {
            $query->where('is_offline', false);
        } elseif ($request->input('status') === 'offline') {
            $query->where('is_offline', true);
        }

        $devices = $query->orderBy('updated_at', 'desc')->paginate($request->input('per_page', 12));
        $templates = DeviceTemplate::all();

        return view('devices.index', compact('devices', 'templates'));
    }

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
            'device_name' => 'required|string|max:255',
            'is_offline' => 'boolean',
        ]);

        // Auto-generate commu_id from station + template
        $generator = new CommuIdGenerator();
        $commuId = $generator->generate($validated['station_id'], $validated['device_template_id']);

        // Validate commu_id uniqueness
        $existingDevice = Device::where('commu_id', $commuId)->first();
        if ($existingDevice) {
            return back()->withErrors(['commu_id' => 'A device with this serial number already exists.'])->withInput();
        }

        $device = Device::create([
            'station_id' => $validated['station_id'],
            'device_template_id' => $validated['device_template_id'],
            'device_id' => $validated['device_id'],
            'commu_id' => $commuId,
            'device_name' => $validated['device_name'],
            'is_offline' => $validated['is_offline'] ?? false,
            'overrides_json' => [],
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

        // Get current device's template measurement and type from config_json
        $currentMeasurement = $device->deviceTemplate->config_json['measurement'] ?? null;
        $currentType = $device->deviceTemplate->config_json['type'] ?? null;

        // Filter templates to only show those matching the current measurement and type
        $templates = DeviceTemplate::all()->filter(function ($template) use ($currentMeasurement, $currentType) {
            $templateMeasurement = $template->config_json['measurement'] ?? null;
            $templateType = $template->config_json['type'] ?? null;

            // Must match measurement
            if ($templateMeasurement !== $currentMeasurement) {
                return false;
            }

            // Must match type (including both being null)
            if ($templateType !== $currentType) {
                return false;
            }

            return true;
        });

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
            'commu_id' => 'required|string|max:255|unique:devices,commu_id,' . $device->id,
            'device_name' => 'required|string|max:255',
            'is_offline' => 'boolean',
            'snapshot_interval_minutes' => 'nullable|integer|min:1',
            'ftp_targets' => 'nullable|array',
            'ftp_targets.*.host' => 'nullable|string|max:255',
            'ftp_targets.*.port' => 'nullable|integer|min:1',
            'ftp_targets.*.username' => 'nullable|string|max:255',
            'ftp_targets.*.password' => 'nullable|string|max:255',
            'ftp_targets.*.passive_mode' => 'nullable',
        ]);

        $overrides = $device->overrides_json ?? [];

        // Handle position for water level devices
        if ($request->has('position')) {
            $overrides['position'] = $request->input('position');
        } else {
            unset($overrides['position']);
        }

        // Handle CCTV config overrides
        if ($request->filled('snapshot_interval_minutes')) {
            $overrides['snapshot_interval_minutes'] = (int) $request->input('snapshot_interval_minutes');
        } else {
            unset($overrides['snapshot_interval_minutes']);
        }

        // Handle FTP targets from chip toggle — merge by username
        if ($request->has('ftp_targets')) {
            $existingByUsername = collect($overrides['ftp_targets'] ?? [])
                ->keyBy('username');

            foreach ($request->input('ftp_targets', []) as $target) {
                if (!empty($target['host'])) {
                    $username = $target['username'] ?? '';
                    $existingByUsername[$username] = [
                        'host' => $target['host'],
                        'port' => (int) ($target['port'] ?: 21),
                        'username' => $username,
                        'password' => $target['password'] ?? '',
                        'remote_path' => $target['remote_path'] ?? '/',
                        'passive_mode' => !empty($target['passive_mode']),
                    ];
                }
            }

            $merged = $existingByUsername->values()->toArray();
            if (!empty($merged)) {
                $overrides['ftp_targets'] = $merged;
            } else {
                unset($overrides['ftp_targets']);
            }
        } else {
            unset($overrides['ftp_targets']);
        }

        $device->update([
            'station_id' => $validated['station_id'],
            'device_template_id' => $validated['device_template_id'],
            'device_id' => $validated['device_id'],
            'commu_id' => $validated['commu_id'],
            'device_name' => $validated['device_name'],
            'is_offline' => $validated['is_offline'] ?? false,
            'overrides_json' => $overrides,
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

    /**
     * Update a sensor override for a device.
     * REQ-SEN-011: Save override into overrides_json.override_sensors.{KEY}
     */
    public function updateSensor(Request $request, $device, $sensorKey)
    {
        $device = Device::findOrFail($device);

        $validated = $request->validate([
            'initial_value' => 'required|numeric',
            'min' => 'required|numeric|lte:initial_value',
            'max' => 'required|numeric|gte:initial_value',
            'is_offline' => 'nullable|in:0,1',
        ]);

        $overrides = $device->overrides_json ?? [];
        $overrides['override_sensors'] = $overrides['override_sensors'] ?? [];
        $overrides['override_sensors'][$sensorKey] = [
            'initial_value' => $validated['initial_value'],
            'min' => $validated['min'],
            'max' => $validated['max'],
        ];

        // Handle offline status if provided
        if (isset($validated['is_offline'])) {
            $offlineSensors = $overrides['offline_sensors'] ?? [];
            $isCurrentlyOffline = in_array($sensorKey, $offlineSensors);
            $shouldBeOffline = $validated['is_offline'] === '1';

            if ($shouldBeOffline && !$isCurrentlyOffline) {
                $offlineSensors[] = $sensorKey;
            } elseif (!$shouldBeOffline && $isCurrentlyOffline) {
                $offlineSensors = array_values(array_diff($offlineSensors, [$sensorKey]));
            }
            $overrides['offline_sensors'] = $offlineSensors;
        }

        $device->update(['overrides_json' => $overrides]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', "Sensor {$sensorKey} override saved.");
    }

    /**
     * Reset a sensor override back to template defaults.
     * REQ-SEN-012: Remove override entry from overrides_json
     */
    public function resetSensor($device, $sensorKey)
    {
        $device = Device::findOrFail($device);

        $overrides = $device->overrides_json ?? [];
        if (isset($overrides['override_sensors'][$sensorKey])) {
            unset($overrides['override_sensors'][$sensorKey]);
        }

        $device->update(['overrides_json' => $overrides]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', "Sensor {$sensorKey} reset to default value as template.");
    }

    /**
     * Toggle a device's offline status.
     */
    public function toggleDeviceOffline($device)
    {
        $device = Device::findOrFail($device);

        $device->update(['is_offline' => !$device->is_offline]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Device status toggled to ' . ($device->is_offline ? 'online' : 'offline') . '.');
    }

    /**
     * Toggle a sensor's offline status.
     * REQ-SEN-020/021: Add/remove from overrides_json.offline_sensors
     */
    public function toggleSensorOffline($device, $sensorKey)
    {
        $device = Device::findOrFail($device);

        $overrides = $device->overrides_json ?? [];
        $offlineSensors = $overrides['offline_sensors'] ?? [];

        if (in_array($sensorKey, $offlineSensors)) {
            $offlineSensors = array_values(array_diff($offlineSensors, [$sensorKey]));
        } else {
            $offlineSensors[] = $sensorKey;
        }

        $overrides['offline_sensors'] = $offlineSensors;
        $device->update(['overrides_json' => $overrides]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', "Sensor {$sensorKey} offline status toggled.");
    }

    /**
     * Add a situation row to a sensor.
     * REQ-SEN-032: Add entry to overrides_json.override_sensors.{KEY}.situation
     */
    public function addSituation(Request $request, $device, $sensorKey)
    {
        $device = Device::findOrFail($device);

        $validated = $request->validate([
            'from' => 'required|date_format:H:i',
            'to' => 'required|date_format:H:i|after:from',
            'case' => 'required|string',
            'rate_per_hour' => 'nullable|numeric',
        ]);

        $overrides = $device->overrides_json ?? [];
        $overrides['override_sensors'] = $overrides['override_sensors'] ?? [];
        $overrides['override_sensors'][$sensorKey] = $overrides['override_sensors'][$sensorKey] ?? [];
        $overrides['override_sensors'][$sensorKey]['situation'] = $overrides['override_sensors'][$sensorKey]['situation'] ?? [];

        $overrides['override_sensors'][$sensorKey]['situation'][] = [
            'from' => $validated['from'],
            'to' => $validated['to'],
            'case' => $validated['case'],
            'rate_per_hour' => $validated['rate_per_hour'] ?? 0,
        ];

        $device->update(['overrides_json' => $overrides]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Situation added.');
    }

    /**
     * Update a situation row for a sensor.
     */
    public function updateSituation(Request $request, $device, $sensorKey, $index)
    {
        $device = Device::findOrFail($device);

        $validated = $request->validate([
            'from' => 'required|date_format:H:i',
            'to' => 'required|date_format:H:i|after:from',
            'case' => 'required|string',
            'rate_per_hour' => 'nullable|numeric',
        ]);

        $overrides = $device->overrides_json ?? [];
        if (isset($overrides['override_sensors'][$sensorKey]['situation'][$index])) {
            $overrides['override_sensors'][$sensorKey]['situation'][$index] = [
                'from' => $validated['from'],
                'to' => $validated['to'],
                'case' => $validated['case'],
                'rate_per_hour' => $validated['rate_per_hour'] ?? 0,
            ];
        }

        $device->update(['overrides_json' => $overrides]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Situation updated.');
    }

    /**
     * Delete a situation row from a sensor.
     * REQ-SEN-034: Remove entry from situation array
     */
    public function deleteSituation($device, $sensorKey, $index)
    {
        $device = Device::findOrFail($device);

        $overrides = $device->overrides_json ?? [];
        if (isset($overrides['override_sensors'][$sensorKey]['situation'][$index])) {
            array_splice($overrides['override_sensors'][$sensorKey]['situation'], $index, 1);
        }

        $device->update(['overrides_json' => $overrides]);

        return redirect()
            ->route('devices.show', $device->id)
            ->with('success', 'Situation deleted.');
    }
}
