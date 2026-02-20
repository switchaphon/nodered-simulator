@extends('layouts.app')

@section('title', 'Stations - Node-RED Config Manager')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div class="space-y-2">
                <h1 class="font-mono"><span class="text-accent-green">$</span> ls stations/</h1>
                <p class="text-muted-foreground">
                    Manage your water management stations and their devices
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('stations.create') }}"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-all bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 py-2">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    new station
                </a>
            </div>
        </div>

        <!-- Search and Filter Bar -->
        <x-terminal-card title="filter.sh" status="executable">
            <form method="GET" action="{{ route('stations.index') }}" class="flex flex-col md:flex-row gap-3"
                id="search-form">
                <div class="flex-1">
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-accent-green font-mono text-sm">$</span>
                        <input type="text" name="search" placeholder="grep -i 'station name or ID'"
                            value="{{ request('search') }}"
                            class="w-full rounded-lg border border-terminal-border bg-background pl-8 pr-4 py-2.5 text-sm font-mono placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors">
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-dropdown name="status" :selected="request('status', '')" :options="[
            ['value' => '', 'label' => '--all-status'],
            ['value' => '1', 'label' => '--enabled'],
            ['value' => '0', 'label' => '--disabled'],
        ]" placeholder="--all-status" :autoSubmit="true" minWidth="140px" />
                    <x-dropdown name="simulate_mode" :selected="request('simulate_mode', '')" :options="[
            ['value' => '', 'label' => '--all-mode'],
            ['value' => '1', 'label' => '--dynamic'],
            ['value' => '0', 'label' => '--static'],
        ]" placeholder="--all-mode" :autoSubmit="true" minWidth="140px" />
                    <x-dropdown name="mqtt_target" :selected="request('mqtt_target', '')" :options="array_merge(
            [['value' => '', 'label' => '--all-target-cluster']],
            array_map(fn($c) => ['value' => $c, 'label' => $c], config('mqtt_clusters', []))
        )" placeholder="--all-target-cluster" :autoSubmit="true"
                        minWidth="180px" />
                    <x-dropdown name="per_page" :selected="(string) request('per_page', 10)" :options="[
            ['value' => '10', 'label' => '-n 10 stations'],
            ['value' => '25', 'label' => '-n 25 stations'],
            ['value' => '50', 'label' => '-n 50 stations'],
            ['value' => '100', 'label' => '-n 100 stations'],
        ]"   placeholder="-n 10 stations" :autoSubmit="true" minWidth="150px" />
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 transition-all">
                        <span class="mr-2">$</span> search
                    </button>
                    @if(request()->hasAny(['search', 'status', 'simulate_mode', 'mqtt_target']))
                        <a href="{{ route('stations.index') }}"
                            class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-muted hover:bg-muted/80 h-10 px-4 transition-all">
                            reset
                        </a>
                    @endif
                </div>
            </form>
        </x-terminal-card>

        <!-- Table View -->
        <x-terminal-card title="stations.json" status="data">
            <div class="overflow-x-auto -mx-4 px-1">
                <table class="w-full border-separate border-spacing-y-1">
                    <thead>
                        <tr class="border-b border-terminal-border">
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                                <a href="{{ route('stations.index', array_merge(request()->all(), ['sort_by' => 'station_code', 'sort_order' => request('sort_by') === 'station_code' && request('sort_order') === 'asc' ? 'desc' : 'asc'])) }}"
                                    class="flex items-center gap-1 hover:text-accent-orange transition-colors">
                                    station_code
                                    @if(request('sort_by') === 'station_code')
                                        <span
                                            class="text-accent-orange">{{ request('sort_order') === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </th>
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                                <a href="{{ route('stations.index', array_merge(request()->all(), ['sort_by' => 'station_name', 'sort_order' => request('sort_by') === 'station_name' && request('sort_order') === 'asc' ? 'desc' : 'asc'])) }}"
                                    class="flex items-center gap-1 hover:text-accent-orange transition-colors">
                                    station_name
                                    @if(request('sort_by') === 'station_name')
                                        <span
                                            class="text-accent-orange">{{ request('sort_order') === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </th>
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                                mqtt_targets
                            </th>
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">devices
                            </th>
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">mode</th>
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">status</th>
                            <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                                <a href="{{ route('stations.index', array_merge(request()->all(), ['sort_by' => 'updated_at', 'sort_order' => request('sort_by') === 'updated_at' && request('sort_order') === 'asc' ? 'desc' : 'asc'])) }}"
                                    class="flex items-center gap-1 hover:text-accent-orange transition-colors">
                                    updated_at
                                    @if(request('sort_by') === 'updated_at' || !request('sort_by'))
                                        <span
                                            class="text-accent-orange">{{ request('sort_order') === 'asc' ? '↑' : '↓' }}</span>
                                    @endif
                                </a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stations as $station)
                            <tr class="rounded-lg hover:ring-2 hover:ring-accent-orange hover:text-accent-orange transition-all cursor-pointer group bg-terminal-card"
                                data-testid="station-row-{{ $station->id }}"
                                onclick="window.location='{{ route('stations.show', $station->id) }}'"
                                onkeydown="if(event.key==='Enter') window.location='{{ route('stations.show', $station->id) }}'"
                                tabindex="0" role="link">
                                <td class="px-4 py-3 rounded-l-lg">
                                    <code class="text-sm font-mono text-accent-orange">{{ $station->station_code }}</code>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium font-mono">{{ $station->station_name }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @php
                                            $mqttTargets = $station->config_json['mqtt_targets'] ?? [];
                                            $displayTargets = array_slice($mqttTargets, 0, 2);
                                            $hasMore = count($mqttTargets) > 2;
                                        @endphp
                                        @forelse($displayTargets as $target)
                                            <x-chip variant="neutral" size="xs">{{ $target }}</x-chip>
                                        @empty
                                            <span class="text-xs text-muted-foreground font-mono">-</span>
                                        @endforelse
                                        @if($hasMore)
                                            <x-chip variant="muted" size="xs">+{{ count($mqttTargets) - 2 }}</x-chip>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground font-mono">
                                    {{ $station->devices->count() }} {{ Str::plural('device', $station->devices->count()) }}
                                </td>
                                <td class="px-4 py-3" onclick="event.stopPropagation()">
                                    @if($station->config_json['simulate_mode'] ?? true)
                                        <span
                                            class="inline-flex items-center rounded px-2.5 py-0.5 text-xs font-medium font-mono bg-accent-orange/10 text-accent-orange">
                                            Dynamic
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center rounded px-2.5 py-0.5 text-xs font-medium font-mono bg-muted text-muted-foreground">
                                            Static
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($station->is_enabled)
                                        <span class="inline-flex items-center rounded px-2.5 py-0.5 text-xs font-medium font-mono bg-accent-green/10 text-accent-green">
                                            Enabled
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded px-2.5 py-0.5 text-xs font-medium font-mono bg-destructive/10 text-destructive">
                                            Disabled
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-muted-foreground font-mono rounded-r-lg">
                                    {{ $station->updated_at->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center">
                                    <div class="space-y-2">
                                        <h3 class="text-base font-semibold font-mono">// no stations found</h3>
                                        <p class="text-muted-foreground text-sm font-mono">
                                            @if(request()->hasAny(['search', 'simulate_mode']))
                                                No results match your search criteria. Try adjusting your filters.
                                            @else
                                                Run the seeding command to import existing configurations.
                                            @endif
                                        </p>
                                        @if(!request()->hasAny(['search', 'simulate_mode']))
                                            <code
                                                class="relative rounded bg-muted px-3 py-1.5 font-mono text-xs">php artisan seed:from-files</code>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($stations->hasPages())
                <div class="border-t border-terminal-border px-4 py-4 mt-4">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-muted-foreground font-mono">
                            {{ $stations->firstItem() }}-{{ $stations->lastItem() }} of {{ $stations->total() }}
                        </div>
                        <div class="flex gap-2">
                            {{ $stations->links('vendor.pagination.terminal') }}
                        </div>
                    </div>
                </div>
            @endif
        </x-terminal-card>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchForm = document.getElementById('search-form');
            if (searchForm) {
                searchForm.addEventListener('submit', function (e) {
                    const inputs = searchForm.querySelectorAll('input, select');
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
