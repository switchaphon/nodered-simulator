@extends('layouts.app')

@section('title', 'Edit ' . $station->station_name . ' - Stations')

@section('content')
<div class="space-y-6">
    <div class="space-y-3">
        <a href="{{ route('stations.show', $station->id) }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            cd ../{{ $station->station_name }}
        </a>
        <h1 class="font-mono"><span class="text-accent-green">$</span> vim config.json</h1>
        <p class="text-sm text-muted-foreground font-mono">{{ $station->station_id }}</p>
    </div>

    <x-terminal-card title="{{ $station->station_id }}/config.json" status="editing" class="max-w-2xl">
        <form method="POST" action="{{ route('stations.update', $station->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Station ID -->
            <div class="space-y-2">
                <label for="station_id" class="text-sm font-medium leading-none font-mono">
                    station_id <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="station_id"
                    name="station_id"
                    value="{{ old('station_id', $station->station_id) }}"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('station_id') border-destructive @enderror"
                    placeholder="e.g., teststation001"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// lowercase alphanumeric only</p>
                @error('station_id')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Station Name -->
            <div class="space-y-2">
                <label for="station_name" class="text-sm font-medium leading-none font-mono">
                    station_name <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="station_name"
                    name="station_name"
                    value="{{ old('station_name', $station->station_name) }}"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('station_name') border-destructive @enderror"
                    placeholder="e.g., Test Water Station"
                    required
                >
                @error('station_name')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Area -->
            <div class="space-y-2">
                <label for="area" class="text-sm font-medium leading-none font-mono">
                    area <span class="text-muted-foreground">(m²)</span> <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="area"
                    name="area"
                    value="{{ old('area', $station->config_json['area'] ?? 10000) }}"
                    step="0.01"
                    min="0"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('area') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// basin area in m²</p>
                @error('area')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Runoff Coefficient -->
            <div class="space-y-2">
                <label for="runoff" class="text-sm font-medium leading-none font-mono">
                    runoff <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="runoff"
                    name="runoff"
                    value="{{ old('runoff', $station->config_json['runoff'] ?? 0.3) }}"
                    step="0.01"
                    min="0"
                    max="1"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('runoff') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// coefficient 0.0-1.0</p>
                @error('runoff')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Rain to Rise Delay -->
            <div class="space-y-2">
                <label for="rain_to_rise_delay" class="text-sm font-medium leading-none font-mono">
                    rain_to_rise_delay <span class="text-muted-foreground">(min)</span> <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="rain_to_rise_delay"
                    name="rain_to_rise_delay"
                    value="{{ old('rain_to_rise_delay', $station->config_json['rain_to_rise_delay'] ?? 15) }}"
                    step="1"
                    min="0"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('rain_to_rise_delay') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// delay before rainfall affects water level</p>
                @error('rain_to_rise_delay')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Passive Drainage Rate -->
            <div class="space-y-2">
                <label for="passive_drainage_rate" class="text-sm font-medium leading-none font-mono">
                    passive_drainage_rate <span class="text-muted-foreground">(m³/s)</span> <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="passive_drainage_rate"
                    name="passive_drainage_rate"
                    value="{{ old('passive_drainage_rate', $station->config_json['passive_drainage_rate'] ?? 0.05) }}"
                    step="0.01"
                    min="0"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('passive_drainage_rate') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// natural drainage rate</p>
                @error('passive_drainage_rate')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- MQTT Targets -->
            <div class="space-y-2">
                <label for="mqtt_targets" class="text-sm font-medium leading-none font-mono">
                    mqtt_targets
                </label>
                <input
                    type="text"
                    id="mqtt_targets"
                    name="mqtt_targets"
                    value="{{ old('mqtt_targets', is_array($station->config_json['mqtt_targets'] ?? null) ? implode(', ', $station->config_json['mqtt_targets']) : '') }}"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('mqtt_targets') border-destructive @enderror"
                    placeholder="e.g., dev-cluster, test-cluster"
                >
                <p class="text-xs text-muted-foreground font-mono">// comma-separated list</p>
                @error('mqtt_targets')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Simulate Mode -->
            <div class="flex items-center space-x-2">
                <input
                    type="checkbox"
                    id="simulate_mode"
                    name="simulate_mode"
                    value="1"
                    {{ old('simulate_mode', $station->config_json['simulate_mode'] ?? true) ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-terminal-border text-accent-orange focus:ring-2 focus:ring-accent-orange focus:ring-offset-2"
                >
                <label for="simulate_mode" class="text-sm font-medium leading-none font-mono">
                    simulate_mode: true <span class="text-muted-foreground">// physics-based simulation</span>
                </label>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center gap-3 pt-4 border-t border-terminal-border">
                <a
                    href="{{ route('stations.show', $station->id) }}"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted h-10 px-4 py-2"
                >
                    cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-4 py-2"
                >
                    <span class="text-white/70 mr-2">$</span> save
                </button>
            </div>
        </form>
    </x-terminal-card>
</div>
@endsection
