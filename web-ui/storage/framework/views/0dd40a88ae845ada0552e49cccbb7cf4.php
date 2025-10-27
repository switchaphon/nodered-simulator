<?php $__env->startSection('title', $device->device_name . ' - Devices'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-8">
    <div class="space-y-3">
        <a href="<?php echo e(route('stations.show', $device->station->id)); ?>" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground transition-colors">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to <?php echo e($device->station->station_name); ?>

        </a>
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
                <h1><?php echo e($device->device_name); ?></h1>
                <p class="text-sm text-muted-foreground font-mono"><?php echo e($device->commu_id); ?></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?php echo e(route('devices.edit', $device->id)); ?>" class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit
                </a>
                <form method="POST" action="<?php echo e(route('devices.destroy', $device->id)); ?>" onsubmit="return confirm('Are you sure you want to delete this device?');" class="inline">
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
            <h2 class="text-lg font-semibold mb-4">Device Information</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Device ID:</dt>
                    <dd class="font-mono"><?php echo e($device->device_id); ?></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Communication ID:</dt>
                    <dd class="font-mono"><?php echo e($device->commu_id); ?></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Template:</dt>
                    <dd>
                        <a href="<?php echo e(route('templates.show', $device->deviceTemplate->id)); ?>" class="text-primary hover:underline">
                            <?php echo e($device->deviceTemplate->template_name); ?>

                        </a>
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Station:</dt>
                    <dd>
                        <a href="<?php echo e(route('stations.show', $device->station->id)); ?>" class="text-primary hover:underline">
                            <?php echo e($device->station->station_name); ?>

                        </a>
                    </dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted-foreground">Status:</dt>
                    <dd>
                        <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset <?php echo e($device->is_offline ? 'bg-red-50 text-red-700 ring-red-600/20' : 'bg-green-50 text-green-700 ring-green-600/20'); ?>">
                            <?php echo e($device->is_offline ? 'Offline' : 'Online'); ?>

                        </span>
                    </dd>
                </div>
            </dl>
        </div>

        <?php if($device->overrides_json): ?>
            <div class="card p-5">
                <h2 class="text-lg font-semibold mb-4">Device Overrides</h2>
                <dl class="space-y-2 text-sm">
                    <?php if(isset($device->overrides_json['bias_factor'])): ?>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Bias Factor:</dt>
                            <dd class="font-mono"><?php echo e($device->overrides_json['bias_factor']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if(isset($device->overrides_json['offline_sensors']) && count($device->overrides_json['offline_sensors']) > 0): ?>
                        <div>
                            <dt class="text-muted-foreground mb-2">Offline Sensors:</dt>
                            <dd>
                                <ul class="space-y-1">
                                    <?php $__currentLoopData = $device->overrides_json['offline_sensors']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li class="text-xs font-mono bg-muted px-2 py-1 rounded"><?php echo e($sensor); ?></li>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </ul>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>
        <?php endif; ?>
    </div>

    <div class="space-y-4">
        <h2>Sensors</h2>
        <div class="card overflow-hidden">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/30">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Sensor Key</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Initial Value</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Min</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Max</th>
                        <th class="px-4 py-3 text-left font-semibold text-foreground">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php
                        $templateSensors = $device->deviceTemplate->config_json['sensors'] ?? [];
                        $overrideSensors = $device->overrides_json['override_sensors'] ?? [];
                    ?>
                    <?php $__empty_1 = true; $__currentLoopData = $templateSensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sensorKey => $sensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $override = $overrideSensors[$sensorKey] ?? null;
                            $hasOverride = !is_null($override);
                        ?>
                        <tr class="hover:bg-muted/30 transition-colors <?php echo e($hasOverride ? 'bg-accent/5' : ''); ?>">
                            <td class="px-4 py-3 font-mono font-medium"><?php echo e($sensorKey); ?></td>
                            <td class="px-4 py-3 font-mono">
                                <?php echo e($hasOverride && isset($override['initial_value']) ? $override['initial_value'] : ($sensor['initial_value'] ?? 'N/A')); ?>

                            </td>
                            <td class="px-4 py-3 font-mono">
                                <?php echo e($hasOverride && isset($override['min']) ? $override['min'] : ($sensor['min'] ?? 'N/A')); ?>

                            </td>
                            <td class="px-4 py-3 font-mono">
                                <?php echo e($hasOverride && isset($override['max']) ? $override['max'] : ($sensor['max'] ?? 'N/A')); ?>

                            </td>
                            <td class="px-4 py-3">
                                <?php if($hasOverride): ?>
                                    <span class="inline-flex items-center rounded bg-accent px-2 py-0.5 text-xs font-medium text-accent-foreground">
                                        Overridden
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs text-muted-foreground">Default</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground text-sm">
                                No sensors configured
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/devices/show.blade.php ENDPATH**/ ?>