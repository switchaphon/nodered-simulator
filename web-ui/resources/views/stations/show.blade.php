@extends('layouts.app')

@section('title', $station->station_name . ' - Stations')

@section('content')
    <div class="space-y-8">
        <div class="space-y-3">
            <a href="{{ route('stations.index') }}"
                class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                cd ../stations
            </a>
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <h1 class="font-mono {{ $station->is_enabled ? 'text-accent-green' : 'text-destructive' }}">{{ $station->station_name }}</h1>
                    <p class="text-sm text-muted-foreground font-mono">{{ $station->station_code }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('stations.toggle-enabled', $station->id) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <div class="flex gap-1 p-0.5 bg-muted rounded-lg w-fit h-9">
                            @if($station->is_enabled)
                                <span class="inline-flex items-center px-3 rounded-md text-sm font-medium font-mono bg-background text-accent-green shadow-sm border border-terminal-border">Enabled</span>
                                <button type="submit" class="inline-flex items-center px-3 rounded-md text-sm font-medium font-mono transition-colors cursor-pointer text-muted-foreground hover:text-foreground">Disabled</button>
                            @else
                                <button type="submit" class="inline-flex items-center px-3 rounded-md text-sm font-medium font-mono transition-colors cursor-pointer text-muted-foreground hover:text-foreground">Enabled</button>
                                <span class="inline-flex items-center px-3 rounded-md text-sm font-medium font-mono bg-background text-destructive shadow-sm border border-terminal-border">Disabled</span>
                            @endif
                        </div>
                    </form>
                    <a href="{{ route('stations.edit', $station->id) }}"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted hover:border-accent-orange h-9 px-3">
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit
                    </a>
                    <div class="flex-1"></div>
                    <form method="POST" action="{{ route('stations.destroy', $station->id) }}"
                        onsubmit="return confirm('Are you sure you want to delete this station? This will also delete all associated devices.');"
                        class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-destructive/10 hover:border-destructive hover:text-destructive h-9 px-3">
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <x-terminal-card title="config.json" status="config">
                <h2 class="text-lg font-semibold mb-4">Station Configuration</h2>
                <dl class="space-y-2.5 text-sm">
                    @if(isset($station->config_json['area']))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Area:</dt>
                            <dd class="font-mono">{{ number_format($station->config_json['area']) }} m²</dd>
                        </div>
                    @endif
                    @if(isset($station->config_json['runoff']))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Runoff Coefficient:</dt>
                            <dd class="font-mono">{{ $station->config_json['runoff'] }}</dd>
                        </div>
                    @endif
                    @if(isset($station->config_json['rain_to_rise_delay']))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Rain to Rise Delay:</dt>
                            <dd class="font-mono">{{ $station->config_json['rain_to_rise_delay'] }} min</dd>
                        </div>
                    @endif
                    @if(isset($station->config_json['passive_drainage_rate']))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Passive Drainage Rate:</dt>
                            <dd class="font-mono">{{ $station->config_json['passive_drainage_rate'] }} m³/s</dd>
                        </div>
                    @endif
                    @if(isset($station->config_json['simulate_mode']))
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Simulate Mode:</dt>
                            <dd>
                                <span
                                    class="inline-flex items-center rounded px-2 py-1 text-xs font-medium font-mono {{ $station->config_json['simulate_mode'] ? 'bg-accent-green/10 text-accent-green' : 'bg-muted text-muted-foreground' }}">
                                    {{ $station->config_json['simulate_mode'] ? 'Dynamic mode' : 'Static mode' }}
                                </span>
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-terminal-card>

            <x-terminal-card title="mqtt_targets.json" status="config">
                <h2 class="text-lg font-semibold mb-4">MQTT Targets</h2>
                @if(isset($station->config_json['mqtt_targets']) && is_array($station->config_json['mqtt_targets']) && count($station->config_json['mqtt_targets']) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($station->config_json['mqtt_targets'] as $target)
                            <x-chip variant="primary" size="sm">{{ $target }}</x-chip>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-muted-foreground">No MQTT targets configured</p>
                @endif
            </x-terminal-card>
        </div>

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-mono"><span class="text-accent-green">$</span> ls devices/ <span
                        class="text-muted-foreground"># {{ $station->devices->count() }} devices</span></h2>
                <a href="{{ route('devices.create', ['station_id' => $station->id]) }}"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors bg-accent-orange text-white hover:bg-accent-orange/90 h-9 px-3">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Device
                </a>
            </div>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($station->devices as $device)
                    <a href="{{ route('devices.show', $device->id) }}" class="group block">
                        <x-terminal-card :title="$device->device_name" :status="$device->is_offline ? 'offline' : 'online'"
                            :linkable="true" class="hover:border-accent-orange transition-colors"
                            data-testid="device-card-{{ $device->device_id }}">
                            <div class="flex flex-col space-y-2">
                                <dl class="space-y-1 text-sm">
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"name":</dt>
                                        <dd class="font-mono text-muted-foreground truncate">
                                            {{ $device->device_name }}
                                        </dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"commu_id":</dt>
                                        <dd class="font-mono text-muted-foreground truncate">{{ $device->commu_id }}</dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"uuid":</dt>
                                        <dd class="font-mono text-muted-foreground text-xs truncate">{{ $device->device_id }}
                                        </dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"template":</dt>
                                        <dd class="text-muted-foreground truncate">{{ $device->deviceTemplate->template_name }}
                                        </dd>
                                    </div>
                                </dl>
                                <div class="flex items-center justify-between pt-2 border-t border-terminal-border/30">
                                    <span class="text-muted-foreground font-mono text-xs">
                                        {{ $device->updated_at->diffForHumans() }}
                                    </span>
                                    @if(isset($device->deviceTemplate->config_json['measurement']))
                                        <span
                                            class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium font-mono text-accent-orange">
                                            {{ $device->deviceTemplate->config_json['measurement'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </x-terminal-card>
                    </a>
                @empty
                    <div class="col-span-full">
                        <x-terminal-card title="empty" status="warning">
                            <p class="text-muted-foreground text-sm text-center py-4">No devices configured for this station</p>
                        </x-terminal-card>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
