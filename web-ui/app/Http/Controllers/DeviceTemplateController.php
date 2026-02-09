<?php

namespace App\Http\Controllers;

use App\Models\DeviceTemplate;
use Illuminate\Http\Request;

class DeviceTemplateController extends Controller
{
    /**
     * Display a listing of all device templates.
     */
    public function index(Request $request)
    {
        $allTemplates = DeviceTemplate::with('devices')->get();

        // Extract unique measurements and types from config_json
        $measurements = $allTemplates->pluck('config_json.measurement')->filter()->unique()->sort()->values();
        $types = $allTemplates->pluck('config_json.type')->filter()->unique()->sort()->values();

        // Apply filters
        $templates = $allTemplates;

        if ($measurement = $request->input('measurement')) {
            $templates = $templates->filter(fn($t) => ($t->config_json['measurement'] ?? null) === $measurement);
        }

        if ($type = $request->input('type')) {
            $templates = $templates->filter(fn($t) => ($t->config_json['type'] ?? null) === $type);
        }

        if ($search = $request->input('search')) {
            $searchLower = strtolower($search);
            $templates = $templates->filter(
                fn($t) =>
                str_contains(strtolower($t->template_name), $searchLower) ||
                str_contains(strtolower($t->template_id), $searchLower)
            );
        }

        return view('templates.index', compact('templates', 'measurements', 'types'));
    }

    /**
     * Display the specified device template with its sensors.
     */
    public function show($id)
    {
        $template = DeviceTemplate::with('devices')->findOrFail($id);

        return view('templates.show', compact('template'));
    }
}
