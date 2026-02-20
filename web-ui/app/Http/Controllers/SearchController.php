<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\Device;
use App\Models\DeviceTemplate;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Global search across all entities.
     */
    public function search(Request $request)
    {
        $query = $request->input('q', '');

        if (strlen($query) < 2) {
            return response()->json([
                'stations' => [],
                'devices' => [],
                'templates' => [],
            ]);
        }

        // Search stations
        $stations = Station::where('station_name', 'LIKE', "%{$query}%")
            ->orWhere('station_code', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get(['id', 'station_code', 'station_name', 'updated_at']);

        // Search devices
        $devices = Device::with('station:id,station_name')
            ->where(function ($q) use ($query) {
                $q->where('device_name', 'LIKE', "%{$query}%")
                  ->orWhere('device_id', 'LIKE', "%{$query}%")
                  ->orWhere('commu_id', 'LIKE', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'device_id', 'device_name', 'commu_id', 'station_id', 'updated_at']);

        // Search device templates
        $templates = DeviceTemplate::where('template_name', 'LIKE', "%{$query}%")
            ->orWhere('template_id', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get(['id', 'template_id', 'template_name', 'updated_at']);

        return response()->json([
            'stations' => $stations->map(function ($station) {
                return [
                    'id' => $station->id,
                    'station_code' => $station->station_code,
                    'station_name' => $station->station_name,
                    'url' => route('stations.show', $station->id),
                    'updated_at' => $station->updated_at->diffForHumans(),
                ];
            }),
            'devices' => $devices->map(function ($device) {
                return [
                    'id' => $device->id,
                    'device_id' => $device->device_id,
                    'device_name' => $device->device_name,
                    'commu_id' => $device->commu_id,
                    'station_name' => $device->station->station_name ?? 'Unknown',
                    'url' => route('devices.show', $device->id),
                    'updated_at' => $device->updated_at->diffForHumans(),
                ];
            }),
            'templates' => $templates->map(function ($template) {
                return [
                    'id' => $template->id,
                    'template_id' => $template->template_id,
                    'template_name' => $template->template_name,
                    'url' => route('templates.show', $template->id),
                    'updated_at' => $template->updated_at->diffForHumans(),
                ];
            }),
        ]);
    }
}
