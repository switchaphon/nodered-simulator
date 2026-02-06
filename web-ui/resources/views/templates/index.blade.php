@extends('layouts.app')

@section('title', 'Device Templates - Node-RED Config Manager')

@section('content')
<div class="space-y-6">
    <div class="space-y-2">
        <h1 class="font-mono"><span class="text-accent-green">$</span> ls templates/</h1>
        <p class="text-muted-foreground">
            View and manage device templates for your stations
        </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($templates as $template)
            <a href="{{ route('templates.show', $template->id) }}" class="group block">
                <x-terminal-card :title="$template->template_id" status="template">
                    <div class="space-y-3">
                        <h3 class="text-base font-semibold leading-tight group-hover:text-accent-orange transition-colors">
                            {{ $template->template_name }}
                        </h3>

                        <div class="flex flex-col gap-2.5 pt-3 border-t border-terminal-border">
                            @if(isset($template->config_json['measurement']))
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium text-accent-orange font-mono">
                                        {{ $template->config_json['measurement'] }}
                                    </span>
                                    @if(isset($template->config_json['version']))
                                        <span class="text-xs text-muted-foreground">v{{ $template->config_json['version'] }}</span>
                                    @endif
                                </div>
                            @endif

                            <div class="flex items-center justify-between text-sm">
                                <span class="text-muted-foreground font-mono">
                                    {{ count($template->config_json['sensors'] ?? []) }} {{ Str::plural('sensor', count($template->config_json['sensors'] ?? [])) }}
                                </span>
                                <span class="text-muted-foreground font-mono">
                                    {{ $template->devices->count() }} {{ Str::plural('device', $template->devices->count()) }}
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
                        <h3 class="text-base font-semibold mb-2">No templates found</h3>
                        <p class="text-muted-foreground text-sm mb-4">Run the seeding command to import existing configurations.</p>
                        <code class="relative rounded bg-muted px-3 py-1.5 font-mono text-xs">php artisan seed:from-files</code>
                    </div>
                </x-terminal-card>
            </div>
        @endforelse
    </div>
</div>
@endsection
