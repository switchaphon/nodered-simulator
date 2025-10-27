<?php

namespace App\Http\Controllers;

use App\Models\DeviceTemplate;
use Illuminate\Http\Request;

class DeviceTemplateController extends Controller
{
    /**
     * Display a listing of all device templates.
     */
    public function index()
    {
        $templates = DeviceTemplate::with('devices')->get();

        return view('templates.index', compact('templates'));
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
