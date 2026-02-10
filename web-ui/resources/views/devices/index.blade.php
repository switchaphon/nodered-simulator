@extends('layouts.app')

@section('title', 'Devices - Node-RED Config Manager')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div class="space-y-2">
                <h1 class="font-mono"><span class="text-accent-green">$</span> ls devices or machines/</h1>
                <p class="text-muted-foreground">
                    All devices or machines across your water management stations
                </p>
            </div>
        </div>

        <!-- Search and Filter Bar -->
        <x-terminal-card title="filter.sh" status="executable">
            <form method="GET" action="{{ route('devices.index') }}" class="flex flex-col md:flex-row gap-3"
                id="device-filter-form">
                <div class="flex-1">
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-accent-green font-mono text-sm">$</span>
                        <input type="text" name="search" placeholder="grep -i 'device name, commu_id, or station'"
                            value="{{ request('search') }}"
                            class="w-full rounded-lg border border-terminal-border bg-background pl-8 pr-4 py-2.5 text-sm font-mono placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors">
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-dropdown name="template" :selected="(string) request('template', '')" :options="collect([['value' => '', 'label' => '--all-templates']])->merge(
            $templates->map(fn($tmpl) => ['value' => (string) $tmpl->id, 'label' => $tmpl->template_name])
        )->toArray()" placeholder="--all-templates"
                        :autoSubmit="true" minWidth="160px" />
                    <x-dropdown name="status" :selected="request('status', '')" :options="[
            ['value' => '', 'label' => '--all-status'],
            ['value' => 'online', 'label' => '--online'],
            ['value' => 'offline', 'label' => '--offline'],
        ]" placeholder="--all-status" :autoSubmit="true" minWidth="140px" />
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 transition-all">
                        <span class="mr-2">$</span> run
                    </button>
                    @if(request()->hasAny(['search', 'template', 'status']))
                        <a href="{{ route('devices.index') }}"
                            class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-muted hover:bg-muted/80 h-10 px-4 transition-all">
                            reset
                        </a>
                    @endif
                </div>
            </form>
        </x-terminal-card>

        <!-- Device Cards Grid -->
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($devices as $device)
                <a href="{{ route('devices.show', $device->id) }}" class="group block">
                    <x-terminal-card :title="$device->device_name" :status="$device->is_offline ? 'offline' : 'online'"
                        :linkable="true" class="hover:border-accent-orange transition-colors"
                        data-testid="device-card-{{ $device->device_id }}">
                        <div class="flex flex-col space-y-2">
                            <dl class="space-y-1 text-sm">
                                <div class="flex gap-2">
                                    <dt class="text-muted-foreground font-mono shrink-0">"station":</dt>
                                    <dd class="text-muted-foreground truncate">{{ $device->station->station_name ?? 'Unknown' }}
                                    </dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="text-muted-foreground font-mono shrink-0">"name":</dt>
                                    <dd class="font-mono text-muted-foreground truncate">
                                        {{ $device->device_name }}
                                    </dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="text-muted-foreground font-mono shrink-0">"serial_no":</dt>
                                    <dd class="font-mono text-muted-foreground truncate">{{ $device->commu_id }}</dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="text-muted-foreground font-mono shrink-0">"uuid":</dt>
                                    <dd class="font-mono text-muted-foreground text-xs truncate">{{ $device->device_id }}</dd>
                                </div>
                                <div class="flex gap-2">
                                    <dt class="text-muted-foreground font-mono shrink-0">"template":</dt>
                                    <dd class="text-muted-foreground truncate">
                                        {{ $device->deviceTemplate->template_name ?? 'Unknown' }}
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
                        <div class="text-center py-4">
                            <h3 class="text-base font-semibold mb-2 font-mono">// no devices found</h3>
                            <p class="text-muted-foreground text-sm font-mono">
                                @if(request()->hasAny(['search', 'template', 'status']))
                                    No results match your filters. Try adjusting your search.
                                @else
                                    Create devices from a station's detail page.
                                @endif
                            </p>
                        </div>
                    </x-terminal-card>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($devices->hasPages())
            <x-terminal-card title="pagination" status="data">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-muted-foreground font-mono">
                        {{ $devices->firstItem() }}-{{ $devices->lastItem() }} of {{ $devices->total() }}
                    </div>
                    <div class="flex gap-2">
                        {{ $devices->links('vendor.pagination.terminal') }}
                    </div>
                </div>
            </x-terminal-card>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('device-filter-form');
            if (form) {
                form.addEventListener('submit', function () {
                    const inputs = form.querySelectorAll('input, select');
                    inputs.forEach(function (input) {
                        if (input.value === '' || input.value === null) {
                            input.removeAttribute('name');
                        }
                    });
                });
            }
        });
    </script>
@endsection
