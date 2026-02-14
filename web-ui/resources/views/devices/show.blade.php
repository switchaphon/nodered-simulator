@extends('layouts.app')

@section('title', $device->device_name . ' - Devices')

@section('content')
    @php
        $templateSensors = $device->deviceTemplate->config_json['sensors'] ?? [];
        $overrideSensors = $device->overrides_json['override_sensors'] ?? [];
        $offlineSensors = $device->overrides_json['offline_sensors'] ?? [];
        $templateConfig = $device->deviceTemplate->config_json ?? [];
        $isCctv = ($templateConfig['measurement'] ?? '') === 'CCTV';
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="space-y-3">
            <a href="{{ route('stations.show', $device->station->id) }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                cd ../{{ $device->station->station_name }}
            </a>
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-1 min-w-0">
                    <h1 class="font-mono">{{ $device->device_name }}</h1>
                    <p class="text-sm text-muted-foreground font-mono truncate" title="{{ $device->device_id }} / {{ $device->serial }}">{{ $device->device_id }} <span class="text-terminal-border">/</span> {{ $device->serial }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('devices.edit', $device->id) }}" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted hover:border-accent-orange h-9 px-3">
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </a>
                    <form method="POST" action="{{ route('devices.destroy', $device->id) }}" onsubmit="return confirm('Are you sure you want to delete this device?');" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-destructive/10 hover:border-destructive hover:text-destructive h-9 px-3">
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Row 1: device.json + station cards --}}
        <div class="grid gap-4 md:grid-cols-2">
            {{-- device.json card --}}
            <x-terminal-card title="device.json" status="config">
                <h2 class="text-lg font-semibold mb-4">Device Configuration</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Template:</dt>
                        <dd>
                            <a href="{{ route('templates.show', $device->deviceTemplate->id) }}" class="text-accent-orange hover:underline font-mono">
                                {{ $device->deviceTemplate->template_name }}
                            </a>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Type:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium text-accent-orange font-mono">
                                {{ $device->deviceTemplate->config_json['type'] ?? 'N/A' }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Sensors:</dt>
                        <dd class="font-mono">{{ count($templateSensors) }}</dd>
                    </div>
                    @if($device->deviceTemplate->template_name === 'Water Gate v1' || str_contains(strtolower($device->deviceTemplate->measurement_type ?? ''), 'water_gate'))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Disable Abort:</dt>
                            <dd class="font-mono">{{ $device->overrides_json['disable_abort'] ?? $templateConfig['disable_abort'] ?? 0 }}</dd>
                        </div>
                    @endif
                    @if(($device->deviceTemplate->config_json['type'] ?? '') === 'WATER_LEVEL')
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Position:</dt>
                            <dd class="font-mono">{{ $device->overrides_json['position'] ?? 'inside' }}</dd>
                        </div>
                    @endif
                    @if(isset($device->overrides_json['bias_factor']))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Bias Factor:</dt>
                            <dd class="font-mono">{{ $device->overrides_json['bias_factor'] }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between items-center pt-2 border-t border-terminal-border/30">
                        <dt class="text-muted-foreground">Status:</dt>
                        <dd>
                            <form method="POST" action="{{ route('devices.toggle-offline', $device->id) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <label class="inline-flex items-center gap-2 cursor-pointer" title="{{ $device->is_offline ? 'Click to set online' : 'Click to set offline' }}">
                                    <input type="checkbox" 
                                        {{ $device->is_offline ? '' : 'checked' }} 
                                        onchange="this.form.submit()"
                                        class="sr-only peer"
                                    >
                                    <span class="text-xs font-mono font-medium {{ $device->is_offline ? 'text-destructive' : 'text-accent-green' }}">{{ $device->is_offline ? 'Offline' : 'Online' }}</span>
                                    <span class="relative w-8 h-4 bg-destructive/30 peer-checked:bg-accent-green/30 rounded-full transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-destructive peer-checked:after:bg-accent-green after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:after:translate-x-4"></span>
                                </label>
                            </form>
                        </dd>
                    </div>
                </dl>
            </x-terminal-card>

            {{-- station card --}}
            <x-terminal-card title="station/" status="directory">
                <h2 class="text-lg font-semibold mb-4">Station Information</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Station:</dt>
                        <dd>
                            <a href="{{ route('stations.show', $device->station->id) }}" class="text-accent-orange hover:underline font-mono">
                                {{ $device->station->station_name }}
                            </a>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Station ID:</dt>
                        <dd class="font-mono text-xs">{{ $device->station->station_id }}</dd>
                    </div>
                    @if($device->station->mqtt_targets)
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">MQTT Targets:</dt>
                            <dd class="font-mono text-xs">{{ count($device->station->mqtt_targets) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Devices in Station:</dt>
                        <dd class="font-mono">{{ $device->station->devices->count() }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Simulation Mode:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-medium font-mono {{ $device->station->simulation_mode === 'auto' ? 'bg-accent-green/10 text-accent-green' : 'bg-muted text-muted-foreground' }}">
                                {{ $device->station->simulation_mode ?? 'auto' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </x-terminal-card>
        </div>

        @if ($isCctv)
            @php
                $ftpDefaults = $templateConfig['ftp_defaults'] ?? null;
                $overrideFtpTargets = $device->overrides_json['ftp_targets'] ?? [];
                $overrideByUsername = collect($overrideFtpTargets)->keyBy('username')->toArray();
                $mqttTargets = $device->station->config_json['mqtt_targets'] ?? [];
                $hasAnyOverride = !empty($overrideFtpTargets);

                // Per-target merge: use override if exists for username, else generate from defaults
                $ftpTargets = [];
                if ($ftpDefaults && !empty($mqttTargets)) {
                    $ftpTargets = collect($mqttTargets)->map(function ($target) use ($ftpDefaults, $overrideByUsername) {
                        $username = str_replace('-cluster', '', $target) . 'ftp';
                        $remotePath = '/' . str_replace('-', '_', $target);

                        if (isset($overrideByUsername[$username])) {
                            return $overrideByUsername[$username];
                        }

                        return array_merge($ftpDefaults, [
                            'username' => $username,
                            'remote_path' => $remotePath,
                        ]);
                    })->toArray();
                } elseif (!empty($overrideFtpTargets)) {
                    $ftpTargets = $overrideFtpTargets;
                }
            @endphp

            {{-- CCTV + FTP Configuration Cards --}}
            <div class="grid gap-4 md:grid-cols-2">
                {{-- cctv_config.json --}}
                <div class="space-y-4">
                    <h2 class="font-mono"><span class="text-accent-green">$</span> cat cctv_config.json </h2>
                    <x-terminal-card title="cctv_config.json" status="data">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between items-center">
                                <dt class="text-muted-foreground font-mono">snapshot_interval_minutes:</dt>
                                <dd class="flex items-center gap-2">
                                    <span class="font-mono">{{ $device->overrides_json['snapshot_interval_minutes'] ?? $templateConfig['snapshot_interval_minutes'] ?? 1 }}</span>
                                    @if(isset($device->overrides_json['snapshot_interval_minutes']))
                                        <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">Overridden</span>
                                    @else
                                        <span class="inline-flex items-center rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground font-mono">Default</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex justify-between items-center">
                                <dt class="text-muted-foreground font-mono">background_image:</dt>
                                <dd class="flex items-center gap-2">
                                    <span class="font-mono">{{ $device->overrides_json['background_image'] ?? $templateConfig['background_image'] ?? 'default' }}</span>
                                    @if(isset($device->overrides_json['background_image']))
                                        <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">Overridden</span>
                                    @else
                                        <span class="inline-flex items-center rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground font-mono">Default</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </x-terminal-card>
                </div>

                {{-- ftp_config.json --}}
                @php
                    $ftpByUsername = collect($ftpTargets)->keyBy('username')->toArray();
                    // All chips from mqtt_targets (each is clickable, with or without config)
                    $chips = collect($mqttTargets)->map(function($target) use ($ftpByUsername, $overrideByUsername) {
                        $username = str_replace('-cluster', '', $target) . 'ftp';
                        $homeDir = str_replace('-', '_', $target);
                        $config = $ftpByUsername[$username] ?? null;
                        $isOverridden = isset($overrideByUsername[$username]);
                        return ['username' => $username, 'homeDir' => $homeDir, 'configured' => !is_null($config), 'config' => $config, 'isOverridden' => $isOverridden];
                    })->toArray();
                @endphp
                <div class="space-y-4">
                    <h2 class="font-mono"><span class="text-accent-green">$</span> cat ftp_config.json </h2>
                    <x-terminal-card title="ftp_config.json" status="data">
                        <div class="space-y-4 text-sm" x-data="{ selected: 0 }">
                            <div class="flex justify-between items-center">
                                <span class="text-muted-foreground font-mono">ftp_targets:</span>
                                @if($hasAnyOverride)
                                    <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">Overridden</span>
                                @else
                                    <span class="inline-flex items-center rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground font-mono">Default</span>
                                @endif
                            </div>

                            @if(!empty($chips))
                                <div class="flex flex-wrap gap-2">
                                    @foreach($chips as $i => $chip)
                                        <button type="button"
                                            x-on:click="selected = {{ $i }}"
                                            :class="selected === {{ $i }}
                                                ? 'bg-accent-orange/20 border-accent-orange text-accent-orange'
                                                : 'border-terminal-border text-muted-foreground hover:border-accent-orange hover:text-accent-orange'"
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full font-mono text-sm border transition-all cursor-pointer"
                                        >
                                            {{ $chip['username'] }} <span class="opacity-70">({{ $chip['homeDir'] }})</span>
                                        </button>
                                    @endforeach
                                </div>

                                @foreach($chips as $i => $chip)
                                    <div x-show="selected === {{ $i }}" x-cloak>
                                        @if($chip['configured'])
                                            <div class="rounded border border-terminal-border/50 p-4 bg-muted/10 space-y-1">
                                                <p class="text-xs text-muted-foreground font-mono mb-2">ftp_targets — {{ $chip['username'] }}
                                                    @if($chip['isOverridden'])
                                                        <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono ml-1">Overridden</span>
                                                    @else
                                                        <span class="inline-flex items-center rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground font-mono ml-1">Default</span>
                                                    @endif
                                                </p>
                                                <table class="w-full text-sm">
                                                    <tbody>
                                                        <tr><td class="text-muted-foreground font-mono pr-4 py-0.5 whitespace-nowrap">host:</td><td class="font-mono py-0.5 text-right">{{ resolve_env_vars($chip['config']['host'] ?? '') }}</td></tr>
                                                        <tr><td class="text-muted-foreground font-mono pr-4 py-0.5 whitespace-nowrap">port:</td><td class="font-mono py-0.5 text-right">{{ resolve_env_vars($chip['config']['port'] ?? 21) }}</td></tr>
                                                        <tr><td class="text-muted-foreground font-mono pr-4 py-0.5 whitespace-nowrap">username:</td><td class="font-mono py-0.5 text-right">{{ $chip['username'] }}</td></tr>
                                                        <tr><td class="text-muted-foreground font-mono pr-4 py-0.5 whitespace-nowrap">password:</td><td class="font-mono py-0.5 text-right">****</td></tr>
                                                        <tr><td class="text-muted-foreground font-mono pr-4 py-0.5 whitespace-nowrap">remote_path:</td><td class="font-mono py-0.5 text-right">{{ $chip['config']['remote_path'] ?? '/' }}</td></tr>
                                                        <tr><td class="text-muted-foreground font-mono pr-4 py-0.5 whitespace-nowrap">passive_mode:</td><td class="font-mono py-0.5 text-right">{{ ($chip['config']['passive_mode'] ?? true) ? 'true' : 'false' }}</td></tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <p class="text-muted-foreground text-sm">No FTP targets configured</p>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                <p class="text-muted-foreground text-sm">No FTP targets configured</p>
                            @endif
                        </div>
                    </x-terminal-card>
                </div>
            </div>
        </div>
    @else
        {{-- Row 2: sensors.json table --}}
        <div class="space-y-4">
            <h2 class="font-mono"><span class="text-accent-green">$</span> cat sensors.json <span class="text-muted-foreground"># {{ count($templateSensors) }} sensors</span></h2>
            <x-terminal-card title="sensors.json" status="data">
                <div class="overflow-x-auto -mx-4">
                    <table class="w-full text-sm">
                        <thead class="border-b border-terminal-border">
                            <tr>
                                <th class="px-3 py-3 text-left font-semibold text-foreground">Sensor Key</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-24">Source</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-24">Initial</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-20">Min</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-20">Max</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-32">Status</th>
                                <th class="px-3 py-3 text-right w-32"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-terminal-border/50">
                            @forelse ($templateSensors as $sensorKey => $sensor)
                                @php
                                    $override = $overrideSensors[$sensorKey] ?? null;
                                    $hasOverride = !is_null($override);
                                    $isOffline = in_array($sensorKey, $offlineSensors);
                                    $currentInitial = $hasOverride && isset($override['initial_value']) ? $override['initial_value'] : ($sensor['initial_value'] ?? 0);
                                    $currentMin = $hasOverride && isset($override['min']) ? $override['min'] : ($sensor['min'] ?? 0);
                                    $currentMax = $hasOverride && isset($override['max']) ? $override['max'] : ($sensor['max'] ?? 0);
                                @endphp
                                <tr
                                    x-data="{ editing: false, isOffline: {{ $isOffline ? 'true' : 'false' }} }"
                                    class="hover:bg-muted/30 transition-colors {{ $isOffline ? 'bg-destructive/5 opacity-60' : ($hasOverride ? 'bg-accent-orange/5' : '') }}"
                                >
                                    {{-- Display mode --}}
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono font-medium text-accent-orange text-xs">{{ $sensorKey }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3">
                                            @if($hasOverride)
                                                <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">Overridden</span>
                                            @else
                                                <span class="inline-flex items-center rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground font-mono">Default</span>
                                            @endif
                                        </td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono">{{ $currentInitial }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono">{{ $currentMin }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono">{{ $currentMax }}</td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3">
                                            <span class="text-xs font-mono font-medium {{ $isOffline ? 'text-destructive' : 'text-accent-green' }}">{{ $isOffline ? 'Offline' : 'Online' }}</span>
                                        </td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                @if($hasOverride)
                                                    <form method="POST" action="{{ route('devices.sensors.reset', [$device->id, $sensorKey]) }}" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-colors" title="Reset to default">reset</button>
                                                    </form>
                                                @endif
                                                <button
                                                    x-on:click="editing = true"
                                                    class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-accent-orange hover:bg-accent-orange/10 transition-colors"
                                                    title="Edit sensor override"
                                                >edit</button>
                                            </div>
                                        </td>
                                    </template>

                                    {{-- Edit mode --}}
                                    <template x-if="editing">
                                        <td class="px-3 py-3 font-mono font-medium text-accent-orange text-xs">
                                            {{ $sensorKey }}
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">editing</span>
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="text" inputmode="decimal" id="edit-initial-{{ $loop->index }}" value="{{ $currentInitial }}" class="w-16 rounded border border-terminal-border bg-background px-1.5 py-1 text-sm font-mono text-center focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="text" inputmode="decimal" id="edit-min-{{ $loop->index }}" value="{{ $currentMin }}" class="w-14 rounded border border-terminal-border bg-background px-1.5 py-1 text-sm font-mono text-center focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="text" inputmode="decimal" id="edit-max-{{ $loop->index }}" value="{{ $currentMax }}" class="w-14 rounded border border-terminal-border bg-background px-1.5 py-1 text-sm font-mono text-center focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <button type="button"
                                                x-on:click="isOffline = !isOffline"
                                                class="inline-flex items-center gap-2 cursor-pointer"
                                            >
                                                <span x-text="isOffline ? 'Offline' : 'Online'" x-bind:class="isOffline ? 'text-destructive' : 'text-accent-green'" class="text-xs font-mono font-medium"></span>
                                                <span class="relative w-8 h-4 rounded-full transition-colors" x-bind:class="isOffline ? 'bg-destructive/30' : 'bg-accent-green/30'">
                                                    <span class="absolute top-0.5 h-3 w-3 rounded-full transition-all" x-bind:class="isOffline ? 'left-0.5 bg-destructive' : 'left-4.5 bg-accent-green'" style="left: " x-bind:style="isOffline ? 'left: 2px' : 'left: 18px'"></span>
                                                </span>
                                            </button>
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button" x-on:click="editing = false; isOffline = {{ $isOffline ? 'true' : 'false' }}" class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-colors">cancel</button>
                                                <button type="button" x-on:click="
                                                    document.getElementById('hidden-initial-{{ $loop->index }}').value = document.getElementById('edit-initial-{{ $loop->index }}').value;
                                                    document.getElementById('hidden-min-{{ $loop->index }}').value = document.getElementById('edit-min-{{ $loop->index }}').value;
                                                    document.getElementById('hidden-max-{{ $loop->index }}').value = document.getElementById('edit-max-{{ $loop->index }}').value;
                                                    document.getElementById('hidden-offline-{{ $loop->index }}').value = isOffline ? '1' : '0';
                                                    document.getElementById('hidden-form-{{ $loop->index }}').submit();
                                                " class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-accent-orange hover:bg-accent-orange/10 transition-colors">save</button>
                                            </div>
                                        </td>
                                    </template>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="7" class="px-3 py-8 text-center text-muted-foreground text-sm">
                                        No sensors configured
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($errors->any())
                    <div class="mt-3 mx-4 text-xs text-destructive font-mono">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
            </x-terminal-card>
        </div>
    </div>

    {{-- Hidden forms for sensor edits (outside the table to avoid invalid HTML) --}}
    @foreach ($templateSensors as $sensorKey => $sensor)
        @php
            $override = $overrideSensors[$sensorKey] ?? null;
            $hasOverride = !is_null($override);
            $isOffline = in_array($sensorKey, $offlineSensors);
            $currentInitial = $hasOverride && isset($override['initial_value']) ? $override['initial_value'] : ($sensor['initial_value'] ?? 0);
            $currentMin = $hasOverride && isset($override['min']) ? $override['min'] : ($sensor['min'] ?? 0);
            $currentMax = $hasOverride && isset($override['max']) ? $override['max'] : ($sensor['max'] ?? 0);
        @endphp
        <form id="hidden-form-{{ $loop->index }}" method="POST" action="{{ route('devices.sensors.update', [$device->id, $sensorKey]) }}" class="hidden">
            @csrf
            @method('PUT')
            <input type="hidden" id="hidden-initial-{{ $loop->index }}" name="initial_value" value="{{ $currentInitial }}">
            <input type="hidden" id="hidden-min-{{ $loop->index }}" name="min" value="{{ $currentMin }}">
            <input type="hidden" id="hidden-max-{{ $loop->index }}" name="max" value="{{ $currentMax }}">
            <input type="hidden" id="hidden-offline-{{ $loop->index }}" name="is_offline" value="{{ $isOffline ? '1' : '0' }}">
        </form>
    @endforeach
    @endif
@endsection
