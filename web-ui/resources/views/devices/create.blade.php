@extends('layouts.app')

@section('title', 'Create Device - Node-RED Config Manager')

@section('content')
<div class="space-y-6">
    <div class="space-y-3">
        <a href="{{ $station ? route('stations.show', $station->id) : route('stations.index') }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground transition-colors">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back
        </a>
        <h1>Create New Device</h1>
        @if($station)
            <p class="text-sm text-muted-foreground">Adding device to <span class="font-mono">{{ $station->station_name }}</span></p>
        @endif
    </div>

    <div class="card p-6 max-w-2xl">
        <form method="POST" action="{{ route('devices.store') }}" class="space-y-6">
            @csrf

            <!-- Station Selection -->
            <div class="space-y-2">
                <label for="station_id" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Station <span class="text-destructive">*</span>
                </label>
                <select
                    id="station_id"
                    name="station_id"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('station_id') border-destructive @enderror"
                    required
                >
                    <option value="">Select a station...</option>
                    @foreach($stations as $s)
                        <option value="{{ $s->id }}" {{ old('station_id', $station?->id) == $s->id ? 'selected' : '' }}>
                            {{ $s->station_name }} ({{ $s->station_id }})
                        </option>
                    @endforeach
                </select>
                @error('station_id')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Device Template -->
            <div class="space-y-2">
                <label for="device_template_id" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Device Template <span class="text-destructive">*</span>
                </label>
                <select
                    id="device_template_id"
                    name="device_template_id"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 @error('device_template_id') border-destructive @enderror"
                    required
                >
                    <option value="">Select a template...</option>
                    @foreach($templates as $template)
                        <option value="{{ $template->id }}" {{ old('device_template_id') == $template->id ? 'selected' : '' }}>
                            {{ $template->template_name }} ({{ $template->template_id }})
                        </option>
                    @endforeach
                </select>
                @error('device_template_id')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Device Name -->
            <div class="space-y-2">
                <label for="device_name" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Device Name <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="device_name"
                    name="device_name"
                    value="{{ old('device_name') }}"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 @error('device_name') border-destructive @enderror"
                    placeholder="e.g., Main Water Gate"
                    required
                >
                @error('device_name')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Device ID (UUID) -->
            <div class="space-y-2">
                <label for="device_id" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Device ID (UUID) <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="device_id"
                    name="device_id"
                    value="{{ old('device_id', \Illuminate\Support\Str::uuid()) }}"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 @error('device_id') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground">Unique identifier (auto-generated UUID)</p>
                @error('device_id')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Communication ID -->
            <div class="space-y-2">
                <label for="commu_id" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Communication ID <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="commu_id"
                    name="commu_id"
                    value="{{ old('commu_id') }}"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 @error('commu_id') border-destructive @enderror"
                    placeholder="e.g., 001-WATERGATE"
                    required
                >
                <p class="text-xs text-muted-foreground">Device communication identifier (format: XXX-DEVICETYPE)</p>
                @error('commu_id')
                    <p class="text-sm text-destructive">{{ $message }}</p>
                @enderror
            </div>

            <!-- Offline Status -->
            <div class="flex items-center space-x-2">
                <input
                    type="checkbox"
                    id="is_offline"
                    name="is_offline"
                    value="1"
                    {{ old('is_offline') ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-input text-primary focus:ring-2 focus:ring-ring focus:ring-offset-2"
                >
                <label for="is_offline" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70">
                    Mark device as offline
                </label>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center gap-3 pt-4">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-4 py-2"
                >
                    Create Device
                </button>
                <a
                    href="{{ $station ? route('stations.show', $station->id) : route('stations.index') }}"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                >
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
