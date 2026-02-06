@extends('layouts.app')

@section('title', 'Devices - Node-RED Config Manager')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="space-y-2">
            <h1 class="font-mono"><span class="text-accent-green">$</span> ls devices/</h1>
            <p class="text-muted-foreground">
                All devices across your water management stations
            </p>
        </div>
    </div>

    <!-- Search and Filter Bar -->
    <x-terminal-card title="filter.sh" status="executable">
        <form method="GET" action="{{ route('devices.index') }}" class="flex flex-col md:flex-row gap-3" id="device-filter-form">
            <div class="flex-1">
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-accent-green font-mono text-sm">$</span>
                    <input
                        type="text"
                        name="search"
                        placeholder="grep -i 'device name, commu_id, or station'"
                        value="{{ request('search') }}"
                        class="w-full rounded-lg border border-terminal-border bg-background pl-8 pr-4 py-2.5 text-sm font-mono placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors"
                    >
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <select name="template" class="rounded-lg border border-terminal-border bg-background px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors">
                    <option value="">--all-templates</option>
                    @foreach($templates as $tmpl)
                        <option value="{{ $tmpl->id }}" {{ request('template') == $tmpl->id ? 'selected' : '' }}>{{ $tmpl->template_name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-terminal-border bg-background px-4 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors">
                    <option value="">--all-status</option>
                    <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>--online</option>
                    <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>--offline</option>
                </select>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 transition-all">
                    <span class="mr-2">$</span> run
                </button>
                @if(request()->hasAny(['search', 'template', 'status']))
                    <a href="{{ route('devices.index') }}" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-muted hover:bg-muted/80 h-10 px-4 transition-all">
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
                <x-terminal-card :title="$device->commu_id" :status="$device->is_offline ? 'offline' : 'online'">
                    <div class="space-y-3">
                        <h3 class="text-base font-semibold leading-tight group-hover:text-accent-orange transition-colors">
                            {{ $device->device_name }}
                        </h3>

                        <div class="flex flex-col gap-2.5 pt-3 border-t border-terminal-border">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium text-accent-orange font-mono">
                                    {{ $device->deviceTemplate->template_name ?? 'Unknown' }}
                                </span>
                                @if($device->is_offline)
                                    <span class="inline-flex items-center rounded bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive font-mono">
                                        offline
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded bg-accent-green/10 px-2 py-0.5 text-xs font-medium text-accent-green font-mono">
                                        online
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between text-sm">
                                <span class="text-muted-foreground font-mono">
                                    {{ $device->station->station_name ?? 'Unknown' }}
                                </span>
                                <span class="text-muted-foreground font-mono text-xs">
                                    {{ $device->updated_at->diffForHumans() }}
                                </span>
                            </div>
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
        <div class="flex items-center justify-between">
            <div class="text-sm text-muted-foreground font-mono">
                {{ $devices->firstItem() }}-{{ $devices->lastItem() }} of {{ $devices->total() }}
            </div>
            <div class="flex gap-2">
                {{ $devices->links('pagination::simple-tailwind') }}
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('device-filter-form');
    if (form) {
        form.addEventListener('submit', function() {
            const inputs = form.querySelectorAll('input, select');
            inputs.forEach(function(input) {
                if (input.value === '' || input.value === null) {
                    input.removeAttribute('name');
                }
            });
        });
    }
});
</script>
@endsection
