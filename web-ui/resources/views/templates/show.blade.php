@extends('layouts.app')

@section('title', $template->template_name . ' - Templates')

@section('content')
<div class="space-y-8">
    <div class="space-y-3">
        <a href="{{ route('templates.index') }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground transition-colors">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to templates
        </a>
        <div class="space-y-1">
            <h1>{{ $template->template_name }}</h1>
            <p class="text-sm text-muted-foreground font-mono">{{ $template->template_id }}</p>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="card p-5">
            <h2 class="text-lg font-semibold mb-4">Template Information</h2>
            <dl class="space-y-2 text-sm">
                @if(isset($template->config_json['measurement']))
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Measurement Type:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-600/20">
                                {{ $template->config_json['measurement'] }}
                            </span>
                        </dd>
                    </div>
                @endif
                @if(isset($template->config_json['type']))
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Type:</dt>
                        <dd class="font-mono">{{ $template->config_json['type'] ?? 'N/A' }}</dd>
                    </div>
                @endif
                @if(isset($template->config_json['version']))
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Version:</dt>
                        <dd class="font-mono">v{{ $template->config_json['version'] }}</dd>
                    </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Sensors:</dt>
                    <dd class="font-mono">{{ count($template->config_json['sensors'] ?? []) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Devices Using:</dt>
                    <dd class="font-mono">{{ $template->devices->count() }}</dd>
                </div>
            </dl>
        </div>

        <div class="card p-5">
            <h2 class="text-lg font-semibold mb-4">Devices Using This Template</h2>
            @if($template->devices->count() > 0)
                <ul class="space-y-2">
                    @foreach($template->devices->take(5) as $device)
                        <li>
                            <a href="{{ route('devices.show', $device->id) }}" class="text-sm text-primary hover:underline">
                                {{ $device->device_name }}
                            </a>
                            <span class="text-xs text-muted-foreground">
                                ({{ $device->station->station_name }})
                            </span>
                        </li>
                    @endforeach
                    @if($template->devices->count() > 5)
                        <li class="text-sm text-muted-foreground">
                            ... and {{ $template->devices->count() - 5 }} more
                        </li>
                    @endif
                </ul>
            @else
                <p class="text-sm text-muted-foreground">No devices using this template yet</p>
            @endif
        </div>
    </div>

    <div class="space-y-4">
        <h2>Sensors ({{ count($template->config_json['sensors'] ?? []) }})</h2>
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/30">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Sensor Key</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Initial Value</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Min</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Max</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @php
                        $sensors = $template->config_json['sensors'] ?? [];
                    @endphp
                    @forelse ($sensors as $sensorKey => $sensor)
                        <tr class="hover:bg-muted/30 transition-colors">
                            <td class="px-4 py-3 font-mono font-medium">{{ $sensorKey }}</td>
                            <td class="px-4 py-3 font-mono">{{ $sensor['initial_value'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 font-mono">{{ $sensor['min'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 font-mono">{{ $sensor['max'] ?? 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-muted-foreground text-sm">
                                No sensors configured in this template
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
