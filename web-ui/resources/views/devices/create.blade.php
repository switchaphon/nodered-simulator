@extends('layouts.app')

@section('title', 'Create Device - Node-RED Config Manager')

@section('content')
<div class="space-y-6">
    <div class="space-y-3">
        <a href="{{ $station ? route('stations.show', $station->id) : route('stations.index') }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            cd ..
        </a>
        <h1 class="font-mono"><span class="text-accent-green">$</span> touch device.json</h1>
        @if($station)
            <p class="text-sm text-muted-foreground">Adding device to <span class="font-mono text-accent-orange">{{ $station->station_name }}</span></p>
        @endif
    </div>

    <x-terminal-card title="new-device.json" status="editing" class="max-w-2xl">
        <form method="POST" action="{{ route('devices.store') }}" class="space-y-6">
            @csrf

            <!-- Station Selection -->
            <div class="space-y-2">
                <label for="station_id" class="text-sm font-medium leading-none font-mono">
                    station_id <span class="text-destructive">*</span>
                </label>
                @if($station)
                    <input type="hidden" name="station_id" value="{{ $station->id }}">
                    <div class="flex h-10 w-full items-center rounded-lg border border-terminal-border bg-muted px-3 py-2 text-sm font-mono text-muted-foreground">
                        {{ $station->station_name }} ({{ $station->station_id }})
                    </div>
                @else
                    <div class="relative">
                        <select
                            id="station_id"
                            name="station_id"
                            class="appearance-none flex h-10 w-full rounded-lg border border-terminal-border bg-background pl-3 pr-10 py-2 text-sm font-mono ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 cursor-pointer hover:border-muted-foreground/50 @error('station_id') border-destructive @enderror"
                            required
                        >
                            <option value="">Select a station...</option>
                            @foreach($stations as $s)
                                <option value="{{ $s->id }}" {{ old('station_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->station_name }} ({{ $s->station_id }})
                                </option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                            <svg class="h-4 w-4 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                @endif
                @error('station_id')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Device Template -->
            <div class="space-y-2">
                <label for="device_template_id" class="text-sm font-medium leading-none font-mono">
                    device_template_id <span class="text-destructive">*</span>
                </label>
                <div class="relative">
                    <select
                        id="device_template_id"
                        name="device_template_id"
                        class="appearance-none flex h-10 w-full rounded-lg border border-terminal-border bg-background pl-3 pr-10 py-2 text-sm font-mono ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 cursor-pointer hover:border-muted-foreground/50 @error('device_template_id') border-destructive @enderror"
                        required
                    >
                        <option value="">Select a template...</option>
                        @foreach($templates as $template)
                            <option value="{{ $template->id }}" {{ old('device_template_id') == $template->id ? 'selected' : '' }}>
                                {{ $template->template_name }} ({{ $template->template_id }})
                            </option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                        <svg class="h-4 w-4 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>
                @error('device_template_id')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Device Name -->
            <div class="space-y-2">
                <label for="device_name" class="text-sm font-medium leading-none font-mono">
                    device_name <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="device_name"
                    name="device_name"
                    value="{{ old('device_name') }}"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('device_name') border-destructive @enderror"
                    placeholder="e.g., Main Water Gate"
                    required
                >
                @error('device_name')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Device ID (UUID) -->
            <div class="space-y-2">
                <label for="device_id" class="text-sm font-medium leading-none font-mono">
                    device_id <span class="text-destructive">*</span>
                </label>
                <input
                    type="text"
                    id="device_id"
                    name="device_id"
                    value="{{ old('device_id', \Illuminate\Support\Str::uuid()) }}"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('device_id') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// UUID auto-generated</p>
                @error('device_id')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Communication ID (auto-generated) -->
            <div class="space-y-2">
                <label class="text-sm font-medium leading-none font-mono">
                    commu_id
                </label>
                <div class="flex h-10 w-full items-center rounded-lg border border-terminal-border bg-muted px-3 py-2 text-sm font-mono text-muted-foreground">
                    // auto-generated on save
                </div>
            </div>

            <!-- Offline Status -->
            <div class="flex items-center space-x-2">
                <input
                    type="checkbox"
                    id="is_offline"
                    name="is_offline"
                    value="1"
                    {{ old('is_offline') ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-terminal-border text-accent-orange focus:ring-2 focus:ring-accent-orange focus:ring-offset-2"
                >
                <label for="is_offline" class="text-sm font-medium leading-none font-mono">
                    is_offline: true
                </label>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center gap-3 pt-4 border-t border-terminal-border">
                <a
                    href="{{ $station ? route('stations.show', $station->id) : route('stations.index') }}"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted h-10 px-4 py-2"
                >
                    cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-4 py-2"
                >
                    <span class="text-white/70 mr-2">$</span> create
                </button>
            </div>
        </form>
    </x-terminal-card>
</div>
@endsection
