@extends('layouts.app')

@section('title', $template->template_name . ' - Templates')

@section('content')
<div class="space-y-8">
    <div class="space-y-3">
        <a href="{{ route('templates.index') }}" class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            cd ../templates
        </a>
        <div class="space-y-1">
            <h1 class="font-mono">{{ $template->template_name }}</h1>
            <p class="text-sm text-muted-foreground font-mono">{{ $template->template_id }}</p>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <x-terminal-card title="template.json" status="config">
            <h2 class="text-lg font-semibold mb-4">Template Information</h2>
            <dl class="space-y-2 text-sm">
                @if(isset($template->config_json['measurement']))
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Measurement Type:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-1 text-xs font-medium text-accent-orange font-mono">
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
        </x-terminal-card>

        <x-terminal-card title="devices/" status="directory">
            <h2 class="text-lg font-semibold mb-4">Devices Using This Template</h2>
            @if($template->devices->count() > 0)
                <ul class="space-y-2">
                    @foreach($template->devices->take(5) as $device)
                        <li>
                            <a href="{{ route('devices.show', $device->id) }}" class="text-sm text-accent-orange hover:underline font-mono">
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
        </x-terminal-card>
    </div>

    @php
        $isCctv = ($template->config_json['measurement'] ?? '') === 'CCTV';
    @endphp

    @if ($isCctv)
        <div class="space-y-4">
            <h2 class="font-mono"><span class="text-accent-green">$</span> cat cctv_defaults.json <span class="text-muted-foreground"># CCTV defaults</span></h2>
            <x-terminal-card title="cctv_defaults.json" status="data">
                @php
                    $ftpDefaults = $template->config_json['ftp_targets'] ?? [];
                @endphp
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground font-mono">"snapshot_interval_minutes":</dt>
                        <dd class="font-mono">{{ $template->config_json['snapshot_interval_minutes'] ?? 'N/A' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground font-mono">"background_image":</dt>
                        <dd class="font-mono">"{{ $template->config_json['background_image'] ?? 'N/A' }}"</dd>
                    </div>
                    <div class="pt-2 border-t border-terminal-border/30">
                        <dt class="text-muted-foreground font-mono mb-2">"ftp_targets":</dt>
                        @if(empty($ftpDefaults))
                            <p class="text-muted-foreground text-sm pl-4">No FTP targets configured</p>
                        @else
                            <div class="space-y-3 pl-4">
                                @foreach($ftpDefaults as $index => $target)
                                    <div class="rounded border border-terminal-border/50 p-3 bg-muted/20">
                                        <p class="text-xs text-muted-foreground font-mono mb-2">target[{{ $index }}]</p>
                                        <dl class="space-y-1 text-sm">
                                            <div class="flex justify-between">
                                                <dt class="text-muted-foreground font-mono">"host":</dt>
                                                <dd class="font-mono">"{{ $target['host'] ?? '' }}"</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-muted-foreground font-mono">"port":</dt>
                                                <dd class="font-mono">{{ $target['port'] ?? 21 }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-muted-foreground font-mono">"username":</dt>
                                                <dd class="font-mono">"{{ $target['username'] ?? '' }}"</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-muted-foreground font-mono">"remote_path":</dt>
                                                <dd class="font-mono">"{{ $target['remote_path'] ?? '/' }}"</dd>
                                            </div>
                                        </dl>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </dl>
            </x-terminal-card>
        </div>
    @else
        <div class="space-y-4">
            <h2 class="font-mono"><span class="text-accent-green">$</span> cat sensors.json <span class="text-muted-foreground"># {{ count($template->config_json['sensors'] ?? []) }} sensors</span></h2>
            <x-terminal-card title="sensors.json" status="data">
                <div class="overflow-x-auto -mx-4">
                    <table class="w-full text-sm">
                        <thead class="border-b border-terminal-border">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-foreground">Sensor Key</th>
                                <th class="px-4 py-3 text-left font-semibold text-foreground">Initial Value</th>
                                <th class="px-4 py-3 text-left font-semibold text-foreground">Min</th>
                                <th class="px-4 py-3 text-left font-semibold text-foreground">Max</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-terminal-border/50">
                            @php
                                $sensors = $template->config_json['sensors'] ?? [];
                            @endphp
                            @forelse ($sensors as $sensorKey => $sensor)
                                <tr class="hover:bg-muted/30 transition-colors">
                                    <td class="px-4 py-3 font-mono font-medium text-accent-orange">{{ $sensorKey }}</td>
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
            </x-terminal-card>
        </div>
    @endif
</div>
@endsection
