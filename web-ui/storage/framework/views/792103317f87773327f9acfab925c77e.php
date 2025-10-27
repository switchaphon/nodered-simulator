<?php $__env->startSection('title', $station->station_name . ' - Stations'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-8">
    <div class="space-y-3">
        <a href="<?php echo e(route('stations.index')); ?>" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground transition-colors">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to stations
        </a>
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
                <h1><?php echo e($station->station_name); ?></h1>
                <p class="text-sm text-muted-foreground font-mono"><?php echo e($station->station_id); ?></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?php echo e(route('stations.edit', $station->id)); ?>" class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit
                </a>
                <form method="POST" action="<?php echo e(route('stations.destroy', $station->id)); ?>" onsubmit="return confirm('Are you sure you want to delete this station? This will also delete all associated devices.');" class="inline">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button type="submit" class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-destructive hover:text-destructive-foreground h-9 px-3">
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="card p-5">
            <h2 class="text-lg font-semibold mb-4">Station Configuration</h2>
            <dl class="space-y-2.5 text-sm">
                <?php if(isset($station->config_json['area'])): ?>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Area:</dt>
                        <dd class="font-mono"><?php echo e(number_format($station->config_json['area'])); ?> m²</dd>
                    </div>
                <?php endif; ?>
                <?php if(isset($station->config_json['runoff'])): ?>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Runoff Coefficient:</dt>
                        <dd class="font-mono"><?php echo e($station->config_json['runoff']); ?></dd>
                    </div>
                <?php endif; ?>
                <?php if(isset($station->config_json['rain_to_rise_delay'])): ?>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Rain to Rise Delay:</dt>
                        <dd class="font-mono"><?php echo e($station->config_json['rain_to_rise_delay']); ?> min</dd>
                    </div>
                <?php endif; ?>
                <?php if(isset($station->config_json['passive_drainage_rate'])): ?>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Passive Drainage Rate:</dt>
                        <dd class="font-mono"><?php echo e($station->config_json['passive_drainage_rate']); ?> m³/s</dd>
                    </div>
                <?php endif; ?>
                <?php if(isset($station->config_json['simulate_mode'])): ?>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Simulate Mode:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset <?php echo e($station->config_json['simulate_mode'] ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-gray-50 text-gray-700 ring-gray-600/20'); ?>">
                                <?php echo e($station->config_json['simulate_mode'] ? 'Enabled' : 'Disabled'); ?>

                            </span>
                        </dd>
                    </div>
                <?php endif; ?>
            </dl>
        </div>

        <div class="card p-5">
            <h2 class="text-lg font-semibold mb-4">MQTT Targets</h2>
            <?php if(isset($station->config_json['mqtt_targets']) && is_array($station->config_json['mqtt_targets'])): ?>
                <ul class="space-y-2">
                    <?php $__currentLoopData = $station->config_json['mqtt_targets']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $target): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="flex items-center text-sm">
                            <span class="h-2 w-2 rounded-full bg-green-500 mr-2"></span>
                            <span class="font-mono"><?php echo e($target); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php else: ?>
                <p class="text-sm text-muted-foreground">No MQTT targets configured</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2>Devices (<?php echo e($station->devices->count()); ?>)</h2>
            <a href="<?php echo e(route('devices.create', ['station_id' => $station->id])); ?>" class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 bg-primary text-primary-foreground hover:bg-primary/90 h-9 px-3">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add Device
            </a>
        </div>
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            <?php $__empty_1 = true; $__currentLoopData = $station->devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $device): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e(route('devices.show', $device->id)); ?>" class="group block">
                    <div class="card card-hover h-full p-4">
                        <div class="flex flex-col space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-semibold leading-tight group-hover:text-primary transition-colors">
                                    <?php echo e($device->device_name); ?>

                                </h3>
                                <?php if($device->is_offline): ?>
                                    <span class="inline-flex items-center rounded bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive">
                                        Offline
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="space-y-0.5 text-sm">
                                <p class="text-muted-foreground font-mono"><?php echo e($device->commu_id); ?></p>
                                <p class="text-xs text-muted-foreground">
                                    <?php echo e($device->deviceTemplate->template_name); ?>

                                </p>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="col-span-full card p-8 text-center">
                    <p class="text-muted-foreground text-sm">No devices configured for this station</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/stations/show.blade.php ENDPATH**/ ?>