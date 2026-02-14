@extends('layouts.app')

@section('title', 'Edit ' . $device->device_name . ' - Devices')

@section('content')
@php
    $stationPrefix = strtoupper($device->station->station_id);
    $generator = new \App\Services\CommuIdGenerator();
    $measurementKey = $generator->getMeasurementKey($device->deviceTemplate);
    $serial = $device->serial;
    $runningNumber = str_replace([$stationPrefix . '-', '-' . $measurementKey], '', $serial);
    $templateConfig = $device->deviceTemplate->config_json ?? [];
    $isCctv = ($templateConfig['measurement'] ?? '') === 'CCTV';
@endphp

<div class="space-y-6">
    {{-- Header (same style as show page) --}}
    <div class="space-y-3">
        <div class="inline-flex items-center text-sm text-muted-foreground font-mono">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            cd ../<a href="{{ route('stations.show', $device->station->id) }}" class="hover:text-accent-orange transition-colors">{{ $device->station->station_name }}</a><span class="text-terminal-border">/</span><a href="{{ route('devices.show', $device->id) }}" class="hover:text-accent-orange transition-colors">{{ $device->device_name }}</a>
        </div>
        <div class="space-y-1 min-w-0">
            <h1 class="font-mono">{{ $device->device_name }}</h1>
            <p class="text-sm text-muted-foreground font-mono truncate" title="{{ $device->device_id }} / {{ $serial }}">{{ $device->device_id }} <span class="text-terminal-border">/</span> {{ $serial }}</p>
        </div>
    </div>

    <x-terminal-card title="{{ $serial }}" status="editing" class="max-w-2xl">
        <form method="POST" action="{{ route('devices.update', $device->id) }}" class="space-y-6"
              x-data="{
                  editSerial: false,
                  running: '{{ old('_running_number', $runningNumber) }}',
                  prefix: '{{ $stationPrefix }}',
                  suffix: '{{ $measurementKey }}',
                  get commuId() { return this.prefix + '-' + this.running + '-' + this.suffix; }
              }"
        >
            @csrf
            @method('PUT')

            {{-- Hidden fields (not user-editable) --}}
            <input type="hidden" name="station_id" value="{{ $device->station_id }}">
            <input type="hidden" name="commu_id" :value="commuId">

            <!-- Device Template -->
            <div class="space-y-2">
                <label for="device_template_id" class="text-sm font-medium leading-none font-mono">
                    device_template_id <span class="text-destructive">*</span>
                </label>
                <x-dropdown
                    name="device_template_id"
                    :selected="(string) old('device_template_id', $device->device_template_id)"
                    :options="$templates->map(fn($template) => [
                        'value' => (string) $template->id,
                        'label' => $template->template_name . ' (' . $template->template_id . ')'
                    ])->values()->toArray()"
                    placeholder="Select a template..."
                />
                <p class="text-xs text-muted-foreground font-mono">// only templates matching your device's measurement/type</p>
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
                    value="{{ old('device_name', $device->device_name) }}"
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
                    value="{{ old('device_id', $device->device_id) }}"
                    class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 @error('device_id') border-destructive @enderror"
                    required
                >
                <p class="text-xs text-muted-foreground font-mono">// UUID — must be unique across all devices</p>
                @error('device_id')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            <!-- Serial Number (commu_id) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium leading-none font-mono">
                        serial_no
                    </label>
                    <button type="button" x-on:click="editSerial = !editSerial"
                        class="text-xs font-mono px-2 py-0.5 rounded transition-colors"
                        :class="editSerial ? 'bg-accent-orange/10 text-accent-orange' : 'text-muted-foreground hover:text-accent-orange hover:bg-accent-orange/10'"
                    >
                        <span x-text="editSerial ? 'lock' : 'unlock'"></span>
                    </button>
                </div>

                {{-- Read-only display --}}
                <div x-show="!editSerial" class="flex h-10 w-full items-center rounded-lg border border-terminal-border bg-muted/30 px-3 py-2 text-sm font-mono text-muted-foreground">
                    <span x-text="commuId"></span>
                </div>

                {{-- Editable: prefix-[input]-suffix --}}
                <div x-show="editSerial" x-cloak class="flex items-center gap-0">
                    <span class="flex h-10 items-center rounded-l-lg border border-r-0 border-terminal-border bg-muted/50 px-3 py-2 text-sm font-mono text-muted-foreground">{{ $stationPrefix }}-</span>
                    <input
                        type="text"
                        x-model="running"
                        class="flex h-10 w-20 border-y border-terminal-border bg-background px-2 py-2 text-sm font-mono text-center ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2"
                        placeholder="001"
                        maxlength="3"
                    >
                    <span class="flex h-10 items-center rounded-r-lg border border-l-0 border-terminal-border bg-muted/50 px-3 py-2 text-sm font-mono text-muted-foreground">-{{ $measurementKey }}</span>
                </div>

                <p class="text-xs text-muted-foreground font-mono">// format: STATION_ID-RUNNING_NO-MEASUREMENT_KEY</p>
                @error('commu_id')
                    <p class="text-sm text-destructive font-mono">{{ $message }}</p>
                @enderror
            </div>

            @if(($device->deviceTemplate->config_json['type'] ?? '') === 'WATER_LEVEL')
            <!-- Position (Water Level only) -->
            <div class="flex items-center space-x-2">
                <input
                    type="checkbox"
                    id="position"
                    name="position"
                    value="outside"
                    {{ old('position', $device->overrides_json['position'] ?? 'inside') === 'outside' ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-terminal-border text-accent-orange focus:ring-2 focus:ring-accent-orange focus:ring-offset-2"
                >
                <label for="position" class="text-sm font-medium leading-none font-mono">
                    position: outside
                </label>
                <span class="text-xs text-muted-foreground font-mono">// default: inside</span>
            </div>
            @endif

            @if ($isCctv)
            @php
                $mqttTargets = $device->station->config_json['mqtt_targets'] ?? [];
                $existingFtpTargets = $device->overrides_json['ftp_targets'] ?? [];
                $ftpByUsername = collect($existingFtpTargets)->keyBy('username')->toArray();

                // Single-select: first override match, or first chip if none
                $defaultIndex = 0;
                foreach ($mqttTargets as $idx => $t) {
                    if (isset($ftpByUsername[str_replace('-cluster', '', $t) . 'ftp'])) {
                        $defaultIndex = $idx;
                        break;
                    }
                }

                $ftpDefaults = $templateConfig['ftp_defaults'] ?? [];
                $chipTargets = collect($mqttTargets)->map(function($target, $index) use ($ftpByUsername, $defaultIndex, $ftpDefaults) {
                    $username = str_replace('-cluster', '', $target) . 'ftp';
                    $homeDir = str_replace('-', '_', $target);
                    $existing = $ftpByUsername[$username] ?? null;
                    return [
                        'key' => $target,
                        'username' => $username,
                        'homeDir' => $homeDir,
                        'selected' => $index === $defaultIndex,
                        'host' => resolve_env_vars($existing['host'] ?? ($ftpDefaults['host'] ?? '')),
                        'port' => resolve_env_vars($existing['port'] ?? ($ftpDefaults['port'] ?? 21)),
                        'password' => resolve_env_vars($existing['password'] ?? ($ftpDefaults['password'] ?? '')),
                        'passiveMode' => $existing['passive_mode'] ?? ($ftpDefaults['passive_mode'] ?? true),
                    ];
                })->values()->toArray();
            @endphp
            <!-- CCTV Config Overrides -->
            <div class="space-y-4 pt-4 border-t border-terminal-border/30">
                <h3 class="text-sm font-medium font-mono text-muted-foreground">// cctv_config overrides</h3>
                <div class="space-y-2">
                    <label for="snapshot_interval_minutes" class="text-sm font-medium leading-none font-mono">
                        snapshot_interval_minutes
                    </label>
                    <input
                        type="number"
                        id="snapshot_interval_minutes"
                        name="snapshot_interval_minutes"
                        value="{{ old('snapshot_interval_minutes', $device->overrides_json['snapshot_interval_minutes'] ?? $templateConfig['snapshot_interval_minutes'] ?? 1) }}"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2"
                        min="1"
                    >
                </div>
            </div>

            <!-- FTP Config Overrides (chip toggle per mqtt_target) -->
            <div class="space-y-4 pt-4 border-t border-terminal-border/30"
                 x-data="{ targets: {{ Js::from($chipTargets) }} }">
                <h3 class="text-sm font-medium font-mono text-muted-foreground">// ftp_config overrides</h3>

                @if(!empty($mqttTargets))
                    <div class="flex flex-wrap gap-2">
                        @foreach($mqttTargets as $i => $target)
                            @php
                                $username = str_replace('-cluster', '', $target) . 'ftp';
                                $homeDir = str_replace('-', '_', $target);
                            @endphp
                            <button type="button"
                                x-on:click="if (targets.length > 1) { targets.forEach(t => t.selected = false); targets[{{ $i }}].selected = true; }"
                                :class="targets[{{ $i }}].selected
                                    ? 'bg-accent-orange/20 border-accent-orange text-accent-orange'
                                    : 'border-terminal-border text-muted-foreground hover:border-accent-orange hover:text-accent-orange'"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-full font-mono text-sm border transition-all cursor-pointer"
                            >
                                {{ $username }} <span class="ml-1 opacity-70">({{ $homeDir }})</span>
                            </button>
                        @endforeach
                        <span class="text-xs text-muted-foreground font-mono self-center">// click to toggle</span>
                    </div>

                    @foreach($mqttTargets as $i => $target)
                        @php
                            $username = str_replace('-cluster', '', $target) . 'ftp';
                        @endphp
                        <div x-show="targets[{{ $i }}].selected" x-cloak
                             class="rounded border border-terminal-border/50 p-4 bg-muted/10 space-y-3">
                            <p class="text-xs text-muted-foreground font-mono">ftp_targets[{{ $i }}] — {{ $username }}</p>

                            <input type="hidden" :name="'ftp_targets[{{ $i }}][username]'" value="{{ $username }}" :disabled="!targets[{{ $i }}].selected">
                            <input type="hidden" :name="'ftp_targets[{{ $i }}][remote_path]'" value="/{{ $homeDir }}" :disabled="!targets[{{ $i }}].selected">
                            <input type="hidden" :name="'ftp_targets[{{ $i }}][passive_mode]'" :value="targets[{{ $i }}].passiveMode ? '1' : '0'" :disabled="!targets[{{ $i }}].selected">

                            <div class="grid gap-3 md:grid-cols-2">
                                <div class="space-y-1">
                                    <label class="text-xs font-mono text-muted-foreground">host</label>
                                    <input type="text"
                                        :name="'ftp_targets[{{ $i }}][host]'"
                                        x-model="targets[{{ $i }}].host"
                                        :disabled="!targets[{{ $i }}].selected"
                                        class="flex h-9 w-full rounded-lg border border-terminal-border bg-background px-3 py-1.5 text-sm font-mono focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2"
                                    >
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-mono text-muted-foreground">port</label>
                                    <input type="number"
                                        :name="'ftp_targets[{{ $i }}][port]'"
                                        x-model="targets[{{ $i }}].port"
                                        :disabled="!targets[{{ $i }}].selected"
                                        class="flex h-9 w-full rounded-lg border border-terminal-border bg-background px-3 py-1.5 text-sm font-mono focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2"
                                        min="1"
                                    >
                                </div>
                            </div>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div class="space-y-1">
                                    <label class="text-xs font-mono text-muted-foreground">username</label>
                                    <input type="text"
                                        value="{{ $username }}"
                                        disabled
                                        class="flex h-9 w-full rounded-lg border border-terminal-border bg-muted/30 px-3 py-1.5 text-sm font-mono text-muted-foreground cursor-not-allowed"
                                    >
                                </div>
                                <div class="space-y-1">
                                    <label class="text-xs font-mono text-muted-foreground">password</label>
                                    <input type="password"
                                        :name="'ftp_targets[{{ $i }}][password]'"
                                        x-model="targets[{{ $i }}].password"
                                        :disabled="!targets[{{ $i }}].selected"
                                        class="flex h-9 w-full rounded-lg border border-terminal-border bg-background px-3 py-1.5 text-sm font-mono focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2"
                                    >
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
            @endif

            <!-- Offline Status -->
            <div class="flex items-center space-x-2">
                <input
                    type="checkbox"
                    id="is_offline"
                    name="is_offline"
                    value="1"
                    {{ old('is_offline', $device->is_offline) ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-terminal-border text-accent-orange focus:ring-2 focus:ring-accent-orange focus:ring-offset-2"
                >
                <label for="is_offline" class="text-sm font-medium leading-none font-mono">
                    is_offline: true
                </label>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center gap-3 pt-4 border-t border-terminal-border">
                <a
                    href="{{ route('devices.show', $device->id) }}"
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
