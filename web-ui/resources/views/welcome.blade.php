@extends('layouts.app')

@section('title', 'Node-RED Simulator - Configuration Manager')

@section('content')
<div class="space-y-8">
    <!-- Terminal Hero -->
    <x-terminal-card title="welcome.sh" status="executable">
        <div class="space-y-4">
            <p class="text-muted-foreground">
                <span class="text-accent-green">$</span> echo "Node-RED Simulator"
            </p>
            <p class="text-foreground font-medium">
                Node-RED Simulator
            </p>
            <p class="text-muted-foreground">
                <span class="text-accent-green">$</span> cat --version
            </p>
            <p class="text-foreground">
                v4.14 (Kubernetes Deployment Fixes)
            </p>
        </div>
    </x-terminal-card>

    <!-- Quick Links -->
    <div class="grid gap-4 md:grid-cols-2">
        <a href="{{ route('stations.index') }}" class="group">
            <x-terminal-card title="stations/" status="directory">
                <div class="space-y-2">
                    <p class="text-muted-foreground text-sm">
                        <span class="text-accent-green">$</span> ls -la stations/
                    </p>
                    <p class="text-foreground group-hover:text-accent-orange transition-colors">
                        Manage water management stations and their devices
                    </p>
                    <p class="text-xs text-muted-foreground mt-4">
                        drwxr-xr-x  stations  devices  mqtt_targets
                    </p>
                </div>
            </x-terminal-card>
        </a>

        <a href="{{ route('templates.index') }}" class="group">
            <x-terminal-card title="templates/" status="directory">
                <div class="space-y-2">
                    <p class="text-muted-foreground text-sm">
                        <span class="text-accent-green">$</span> ls -la templates/
                    </p>
                    <p class="text-foreground group-hover:text-accent-orange transition-colors">
                        View and manage device templates
                    </p>
                    <p class="text-xs text-muted-foreground mt-4">
                        drwxr-xr-x  water_pump  water_gate  trash_screen
                    </p>
                </div>
            </x-terminal-card>
        </a>
    </div>
</div>
@endsection
