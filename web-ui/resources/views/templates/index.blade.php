@extends('layouts.app')

@section('title', 'Device Templates - Node-RED Config Manager')

@section('content')
    <div class="space-y-6">
        <div class="space-y-2">
            <h1 class="font-mono"><span class="text-accent-green">$</span> ls device templates/</h1>
            <p class="text-muted-foreground">
                View and manage device templates for simulator
            </p>
        </div>

        <!-- Filter Bar -->
        <x-terminal-card title="filter.sh" status="executable">
            <form method="GET" action="{{ route('templates.index') }}" class="flex flex-col md:flex-row gap-3"
                id="template-filter-form">
                <div class="flex-1">
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-accent-green font-mono text-sm">$</span>
                        <input type="text" name="search" placeholder="grep -i 'template name or id'"
                            value="{{ request('search') }}"
                            class="w-full rounded-lg border border-terminal-border bg-background pl-8 pr-4 py-2.5 text-sm font-mono placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors"
                            data-testid="template-filter-search">
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-dropdown name="measurement" :selected="request('measurement', '')" :options="collect([['value' => '', 'label' => '--all-measurement']])->merge(
            $measurements->map(fn($m) => ['value' => $m, 'label' => $m])
        )->toArray()" placeholder="--all-measurement" :autoSubmit="true" minWidth="200px"
                        data-testid="template-filter-measurement" />
                    <x-dropdown name="type" :selected="request('type', '')" :options="collect([['value' => '', 'label' => '--all-type']])->merge(
            $types->map(fn($t) => ['value' => $t, 'label' => $t])
        )->toArray()"
                        placeholder="--all-type" :autoSubmit="true" minWidth="160px" data-testid="template-filter-type" />
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 transition-all">
                        <span class="mr-2">$</span> run
                    </button>
                    @if(request()->hasAny(['search', 'measurement', 'type']))
                        <a href="{{ route('templates.index') }}"
                            class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-muted hover:bg-muted/80 h-10 px-4 transition-all">
                            reset
                        </a>
                    @endif
                </div>
            </form>
        </x-terminal-card>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($templates as $template)
                <a href="{{ route('templates.show', $template->id) }}" class="group block">
                    <x-terminal-card :title="$template->template_name" status="template" :linkable="true"
                        class="hover:border-accent-orange transition-colors"
                        data-testid="template-card-{{ $template->template_id }}">
                        <div class="flex flex-col space-y-2">
                            <dl class="space-y-1 text-sm">
                                <div class="flex gap-2">
                                    <dt class="text-muted-foreground font-mono shrink-0">"template_id":</dt>
                                    <dd class="font-mono text-muted-foreground truncate">{{ $template->template_id }}</dd>
                                </div>
                                @if(isset($template->config_json['measurement']))
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"measurement":</dt>
                                        <dd class="font-mono truncate">
                                            <span
                                                class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium text-accent-orange">
                                                {{ $template->config_json['measurement'] }}
                                            </span>
                                        </dd>
                                    </div>
                                @endif
                                @if(isset($template->config_json['type']))
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"type":</dt>
                                        <dd class="font-mono text-muted-foreground truncate">{{ $template->config_json['type'] }}
                                        </dd>
                                    </div>
                                @else
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">&nbsp;</dt>
                                    </div>
                                @endif
                            </dl>
                            <div class="flex items-center justify-between pt-2 border-t border-terminal-border/30 text-sm">
                                <span class="text-muted-foreground font-mono">total:
                                    {{ count($template->config_json['sensors'] ?? []) }}
                                    {{ Str::plural('sensor', count($template->config_json['sensors'] ?? [])) }}
                                </span>
                                <span class="text-muted-foreground font-mono">used:
                                    {{ $template->devices->count() }}
                                    {{ Str::plural('device', $template->devices->count()) }}
                                </span>
                            </div>
                        </div>
                    </x-terminal-card>
                </a>
            @empty
                <div class="col-span-full">
                    <x-terminal-card title="empty" status="warning">
                        <div class="text-center py-4">
                            <h3 class="text-base font-semibold mb-2 font-mono">// no templates found</h3>
                            <p class="text-muted-foreground text-sm mb-4 font-mono">
                                @if(request()->hasAny(['measurement', 'type']))
                                    No results match your filters. Try adjusting your search.
                                @else
                                    Run the seeding command to import existing configurations.
                                @endif
                            </p>
                            @if(!request()->hasAny(['measurement', 'type']))
                                <code
                                    class="relative rounded bg-muted px-3 py-1.5 font-mono text-xs">php artisan seed:from-files</code>
                            @endif
                        </div>
                    </x-terminal-card>
                </div>
            @endforelse
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('template-filter-form');
            if (form) {
                form.addEventListener('submit', function () {
                    const inputs = form.querySelectorAll('input[type="hidden"]');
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
