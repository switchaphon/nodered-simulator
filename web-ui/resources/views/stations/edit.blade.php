@extends('layouts.app')

@section('title', 'Edit ' . $station->station_name . ' - Stations')

@section('content')
<div class="space-y-6">
    <div class="space-y-3">
        <a href="{{ route('stations.show', $station->id) }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground transition-colors">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to station
        </a>
        <h1>Edit Station</h1>
        <p class="text-sm text-muted-foreground font-mono">{{ $station->station_id }}</p>
    </div>

    <div class="card p-6 max-w-2xl">
        <form method="POST" action="{{ route('stations.update', $station->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Station ID -->
            <div class="space-y-2">
                <label for="station_id" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Station ID <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="station_id"
                    name="station_id"
                    value="{{ old('station_id', $station->station_id) }}"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('station_id') border-destructive @enderror"
                    placeholder="e.g., teststation001"
                    required
                >
                <p class="text-xs text-muted-foreground">Lowercase alphanumeric ID (unique identifier)</p>
                @error('station_id')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Station Name -->
            <div class="space-y-2">
                <label for="station_name" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Station Name <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="station_name"
                    name="station_name"
                    value="{{ old('station_name', $station->station_name) }}"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('station_name') border-destructive @enderror"
                    placeholder="e.g., Test Water Station"
                    required
                >
                @error('station_name')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Area -->
            <div class="space-y-2">
                <label for="area" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Area (m²) <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="area"
                    name="area"
                    value="{{ old('area', $station->config_json['area'] ?? 10000) }}"
                    step="0.01"
                    min="0"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('area') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground">Basin area in square meters</p>
                @error('area')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Runoff Coefficient -->
            <div class="space-y-2">
                <label for="runoff" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Runoff Coefficient <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="runoff"
                    name="runoff"
                    value="{{ old('runoff', $station->config_json['runoff'] ?? 0.3) }}"
                    step="0.01"
                    min="0"
                    max="1"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('runoff') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground">Value between 0 and 1 (e.g., 0.3 for 30%)</p>
                @error('runoff')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Rain to Rise Delay -->
            <div class="space-y-2">
                <label for="rain_to_rise_delay" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Rain to Rise Delay (minutes) <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="rain_to_rise_delay"
                    name="rain_to_rise_delay"
                    value="{{ old('rain_to_rise_delay', $station->config_json['rain_to_rise_delay'] ?? 15) }}"
                    step="1"
                    min="0"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('rain_to_rise_delay') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground">Delay before rainfall affects water level</p>
                @error('rain_to_rise_delay')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Passive Drainage Rate -->
            <div class="space-y-2">
                <label for="passive_drainage_rate" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Passive Drainage Rate (m³/s) <span class="text-destructive">*</span>
                </label>
                <input
                    type="number"
                    id="passive_drainage_rate"
                    name="passive_drainage_rate"
                    value="{{ old('passive_drainage_rate', $station->config_json['passive_drainage_rate'] ?? 0.05) }}"
                    step="0.01"
                    min="0"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('passive_drainage_rate') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground">Natural drainage rate in cubic meters per second</p>
                @error('passive_drainage_rate')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- MQTT Targets -->
            <div class="space-y-2">
                <label for="mqtt_targets" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    MQTT Targets
                </label>
                <input
                    type="text"
                    id="mqtt_targets"
                    name="mqtt_targets"
                    value="{{ old('mqtt_targets', is_array($station->config_json['mqtt_targets'] ?? null) ? implode(', ', $station->config_json['mqtt_targets']) : '') }}"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('mqtt_targets') border-destructive @enderror"
                    placeholder="e.g., dev-cluster, test-cluster"
                >
                <p class="text-xs text-muted-foreground">Comma-separated list of MQTT broker targets</p>
                @error('mqtt_targets')
                    <p class="text-sm text-destructive">{{ $message }}</p>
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
                    class="h-4 w-4 rounded border-input text-primary focus:ring-2 focus:ring-ring focus:ring-offset-2"
                >
                <label for="simulate_mode" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Enable Simulate Mode (realistic physics-based simulation)
                </label>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center gap-3 pt-4">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-4 py-2"
                >
                    Update Station
                </button>
                <a
                    href="{{ route('stations.show', $station->id) }}"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                >
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
