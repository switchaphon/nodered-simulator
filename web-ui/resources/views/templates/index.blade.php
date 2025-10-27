@extends('layouts.app')

@section('title', 'Device Templates - Node-RED Config Manager')

@section('content')
<div class="space-y-6">
    <div class="space-y-2">
        <h1>Device Templates</h1>
        <p class="text-muted-foreground">
            View and manage device templates for your stations
        </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($templates as $template)
            <a href="{{ route('templates.show', $template->id) }}" class="group block">
                <div class="card card-hover h-full p-5">
                    <div class="flex flex-col space-y-3">
                        <div class="space-y-1">
                            <h3 class="text-base font-semibold leading-tight group-hover:text-primary transition-colors">
                                {{ $template->template_name }}
                            </h3>
                            <p class="text-sm text-muted-foreground font-mono">{{ $template->template_id }}</p>
                        </div>

                        <div class="flex flex-col gap-2.5 pt-3 border-t border-border">
                            @if(isset($template->config_json['measurement']))
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center rounded bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary">
                                        {{ $template->config_json['measurement'] }}
                                    </span>
                                    @if(isset($template->config_json['version']))
                                        <span class="text-xs text-muted-foreground">v{{ $template->config_json['version'] }}</span>
                                    @endif
                                </div>
                            @endif

                            <div class="flex items-center justify-between text-sm">
                                <span class="text-muted-foreground">
                                    {{ count($template->config_json['sensors'] ?? []) }} {{ Str::plural('sensor', count($template->config_json['sensors'] ?? [])) }}
                                </span>
                                <span class="text-muted-foreground">
                                    {{ $template->devices->count() }} {{ Str::plural('device', $template->devices->count()) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <div class="col-span-full">
                <div class="card p-8 text-center">
                    <h3 class="text-base font-semibold mb-2">No templates found</h3>
                    <p class="text-muted-foreground text-sm mb-4">Run the seeding command to import existing configurations.</p>
                    <code class="relative rounded bg-muted px-3 py-1.5 font-mono text-xs">php artisan seed:from-files</code>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
