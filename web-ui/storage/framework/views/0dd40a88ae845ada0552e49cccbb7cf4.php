<?php $__env->startSection('title', $device->device_name . ' - Devices'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $templateSensors = $device->deviceTemplate->config_json['sensors'] ?? [];
    $overrideSensors = $device->overrides_json['override_sensors'] ?? [];
    $offlineSensors = $device->overrides_json['offline_sensors'] ?? [];
    $templateConfig = $device->deviceTemplate->config_json ?? [];
?>

<div class="space-y-6">
    
    <div class="space-y-3">
        <a href="<?php echo e(route('stations.show', $device->station->id)); ?>" class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            cd ../<?php echo e($device->station->station_name); ?>

        </a>
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-1 min-w-0">
                <h1 class="font-mono"><?php echo e($device->device_name); ?></h1>
                <p class="text-sm text-muted-foreground font-mono truncate" title="<?php echo e($device->device_id); ?> / <?php echo e($device->serial); ?>"><?php echo e($device->device_id); ?> <span class="text-terminal-border">/</span> <?php echo e($device->serial); ?></p>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?php echo e(route('devices.edit', $device->id)); ?>" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted hover:border-accent-orange h-9 px-3">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit
                </a>
                <form method="POST" action="<?php echo e(route('devices.destroy', $device->id)); ?>" onsubmit="return confirm('Are you sure you want to delete this device?');" class="inline">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-destructive/10 hover:border-destructive hover:text-destructive h-9 px-3">
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    
    <div class="grid gap-4 lg:grid-cols-[2fr_3fr] items-start">
        
        <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'device.json','status' => 'config']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'device.json','status' => 'config']); ?>
            <div class="space-y-4">
                <h2 class="text-lg font-semibold">Device Configuration</h2>
                <div class="font-mono text-sm space-y-1 bg-background/50 rounded-lg p-4 border border-terminal-border/30">
                    <div class="text-muted-foreground">{</div>
                    <div class="pl-4">
                        <span class="text-accent-orange">"template"</span><span class="text-muted-foreground">:</span> <span class="text-accent-green">"<a href="<?php echo e(route('templates.show', $device->deviceTemplate->id)); ?>" class="hover:underline"><?php echo e($device->deviceTemplate->template_name); ?></a>"</span><span class="text-muted-foreground">,</span>
                    </div>
                    <div class="pl-4">
                        <span class="text-accent-orange">"station"</span><span class="text-muted-foreground">:</span> <span class="text-accent-green">"<a href="<?php echo e(route('stations.show', $device->station->id)); ?>" class="hover:underline"><?php echo e($device->station->station_name); ?></a>"</span><span class="text-muted-foreground">,</span>
                    </div>
                    <div class="pl-4">
                        <span class="text-accent-orange">"status"</span><span class="text-muted-foreground">:</span> <span class="<?php echo e($device->is_offline ? 'text-destructive' : 'text-accent-green'); ?>">"<?php echo e($device->is_offline ? 'offline' : 'online'); ?>"</span><span class="text-muted-foreground">,</span>
                    </div>
                    <?php if($device->deviceTemplate->template_name === 'Water Gate v1' || str_contains(strtolower($device->deviceTemplate->measurement_type ?? ''), 'water_gate')): ?>
                    <div class="pl-4">
                        <span class="text-accent-orange">"disable_abort"</span><span class="text-muted-foreground">:</span> <span class="text-foreground"><?php echo e($device->overrides_json['disable_abort'] ?? $templateConfig['disable_abort'] ?? 0); ?></span><span class="text-muted-foreground">,</span>
                    </div>
                    <?php endif; ?>
                    <?php if(($device->deviceTemplate->config_json['type'] ?? '') === 'WATER_LEVEL'): ?>
                    <div class="pl-4">
                        <span class="text-accent-orange">"position"</span><span class="text-muted-foreground">:</span> <span class="text-accent-green">"<?php echo e($device->overrides_json['position'] ?? 'inside'); ?>"</span><span class="text-muted-foreground">,</span>
                    </div>
                    <?php endif; ?>
                    <?php if(isset($device->overrides_json['bias_factor'])): ?>
                    <div class="pl-4">
                        <span class="text-accent-orange">"bias_factor"</span><span class="text-muted-foreground">:</span> <span class="text-foreground"><?php echo e($device->overrides_json['bias_factor']); ?></span><span class="text-muted-foreground">,</span>
                    </div>
                    <?php endif; ?>
                    <?php if(count($offlineSensors) > 0): ?>
                    <div class="pl-4">
                        <span class="text-accent-orange">"offline_sensors"</span><span class="text-muted-foreground">:</span> <span class="text-muted-foreground">[</span>
                    </div>
                    <?php $__currentLoopData = $offlineSensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $offSensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="pl-8">
                        <span class="text-destructive">"<?php echo e($offSensor); ?>"</span><?php if($idx < count($offlineSensors) - 1): ?><span class="text-muted-foreground">,</span><?php endif; ?>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <div class="pl-4"><span class="text-muted-foreground">],</span></div>
                    <?php endif; ?>
                    <div class="pl-4">
                        <span class="text-accent-orange">"sensors"</span><span class="text-muted-foreground">:</span> <span class="text-foreground"><?php echo e(count($templateSensors)); ?></span>
                    </div>
                    <div class="text-muted-foreground">}</div>
                </div>
            </div>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala25372afca54268f42fee10057947ad0)): ?>
<?php $attributes = $__attributesOriginala25372afca54268f42fee10057947ad0; ?>
<?php unset($__attributesOriginala25372afca54268f42fee10057947ad0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala25372afca54268f42fee10057947ad0)): ?>
<?php $component = $__componentOriginala25372afca54268f42fee10057947ad0; ?>
<?php unset($__componentOriginala25372afca54268f42fee10057947ad0); ?>
<?php endif; ?>

        
        <div class="min-w-0 space-y-0">
            <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'sensors.json','status' => 'data']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'sensors.json','status' => 'data']); ?>
                <div class="overflow-x-auto -mx-4">
                    <table class="w-full text-sm">
                        <thead class="border-b border-terminal-border">
                            <tr>
                                <th class="px-3 py-3 text-left font-semibold text-foreground">Sensor Key</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground">Initial</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground">Min</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground">Max</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground">Status</th>
                                <th class="px-3 py-3 text-right font-semibold text-foreground">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-terminal-border/50">
                            <?php $__empty_1 = true; $__currentLoopData = $templateSensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sensorKey => $sensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php
                                    $override = $overrideSensors[$sensorKey] ?? null;
                                    $hasOverride = !is_null($override);
                                    $isOffline = in_array($sensorKey, $offlineSensors);
                                    $currentInitial = $hasOverride && isset($override['initial_value']) ? $override['initial_value'] : ($sensor['initial_value'] ?? 0);
                                    $currentMin = $hasOverride && isset($override['min']) ? $override['min'] : ($sensor['min'] ?? 0);
                                    $currentMax = $hasOverride && isset($override['max']) ? $override['max'] : ($sensor['max'] ?? 0);
                                ?>
                                <tr
                                    x-data="{ editing: false }"
                                    class="hover:bg-muted/30 transition-colors <?php echo e($isOffline ? 'bg-destructive/5 opacity-60' : ($hasOverride ? 'bg-accent-orange/5' : '')); ?>"
                                >
                                    
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono font-medium text-accent-orange text-xs"><?php echo e($sensorKey); ?></td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono"><?php echo e($currentInitial); ?></td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono"><?php echo e($currentMin); ?></td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono"><?php echo e($currentMax); ?></td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3">
                                            <?php if($isOffline): ?>
                                                <span class="inline-flex items-center rounded bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive font-mono">Offline</span>
                                            <?php elseif($hasOverride): ?>
                                                <span class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium text-accent-orange font-mono">Overridden</span>
                                            <?php else: ?>
                                                <span class="text-xs text-muted-foreground font-mono">Default</span>
                                            <?php endif; ?>
                                        </td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <button
                                                    x-on:click="editing = true"
                                                    class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-accent-orange hover:bg-accent-orange/10 transition-colors"
                                                    title="Edit sensor override"
                                                >edit</button>
                                                <?php if($hasOverride): ?>
                                                    <form method="POST" action="<?php echo e(route('devices.sensors.reset', [$device->id, $sensorKey])); ?>" class="inline">
                                                        <?php echo csrf_field(); ?>
                                                        <?php echo method_field('DELETE'); ?>
                                                        <button type="submit" class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-colors" title="Reset to default">reset</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" action="<?php echo e(route('devices.sensors.toggle-offline', [$device->id, $sensorKey])); ?>" class="inline">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('PATCH'); ?>
                                                    <button type="submit" class="inline-flex items-center rounded px-2 py-1 text-xs font-mono <?php echo e($isOffline ? 'text-accent-green hover:bg-accent-green/10' : 'text-muted-foreground hover:text-destructive hover:bg-destructive/10'); ?> transition-colors" title="<?php echo e($isOffline ? 'Set online' : 'Set offline'); ?>">
                                                        <?php echo e($isOffline ? 'online' : 'offline'); ?>

                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </template>

                                    
                                    <template x-if="editing">
                                        <td class="px-3 py-3 font-mono font-medium text-accent-orange text-xs">
                                            <?php echo e($sensorKey); ?>

                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="number" step="any" id="edit-initial-<?php echo e($loop->index); ?>" value="<?php echo e($currentInitial); ?>" class="w-full min-w-[70px] rounded border border-terminal-border bg-background px-2 py-1 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="number" step="any" id="edit-min-<?php echo e($loop->index); ?>" value="<?php echo e($currentMin); ?>" class="w-full min-w-[70px] rounded border border-terminal-border bg-background px-2 py-1 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="number" step="any" id="edit-max-<?php echo e($loop->index); ?>" value="<?php echo e($currentMax); ?>" class="w-full min-w-[70px] rounded border border-terminal-border bg-background px-2 py-1 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <span class="text-xs text-muted-foreground font-mono italic">editing...</span>
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <button type="button" x-on:click="
                                                    document.getElementById('hidden-initial-<?php echo e($loop->index); ?>').value = document.getElementById('edit-initial-<?php echo e($loop->index); ?>').value;
                                                    document.getElementById('hidden-min-<?php echo e($loop->index); ?>').value = document.getElementById('edit-min-<?php echo e($loop->index); ?>').value;
                                                    document.getElementById('hidden-max-<?php echo e($loop->index); ?>').value = document.getElementById('edit-max-<?php echo e($loop->index); ?>').value;
                                                    document.getElementById('hidden-form-<?php echo e($loop->index); ?>').submit();
                                                " class="inline-flex items-center rounded px-3 py-1 text-xs font-mono bg-accent-orange text-white hover:bg-accent-orange/90 transition-colors">save</button>
                                                <button type="button" x-on:click="editing = false" class="inline-flex items-center rounded px-3 py-1 text-xs font-mono border border-terminal-border hover:bg-muted transition-colors">cancel</button>
                                            </div>
                                        </td>
                                    </template>
                                </tr>

                                

                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="6" class="px-3 py-8 text-center text-muted-foreground text-sm">
                                        No sensors configured
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if($errors->any()): ?>
                    <div class="mt-3 mx-4 text-xs text-destructive font-mono">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <p><?php echo e($error); ?></p>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala25372afca54268f42fee10057947ad0)): ?>
<?php $attributes = $__attributesOriginala25372afca54268f42fee10057947ad0; ?>
<?php unset($__attributesOriginala25372afca54268f42fee10057947ad0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala25372afca54268f42fee10057947ad0)): ?>
<?php $component = $__componentOriginala25372afca54268f42fee10057947ad0; ?>
<?php unset($__componentOriginala25372afca54268f42fee10057947ad0); ?>
<?php endif; ?>
        </div>
    </div>
</div>


<?php $__currentLoopData = $templateSensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sensorKey => $sensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
        $override = $overrideSensors[$sensorKey] ?? null;
        $hasOverride = !is_null($override);
        $currentInitial = $hasOverride && isset($override['initial_value']) ? $override['initial_value'] : ($sensor['initial_value'] ?? 0);
        $currentMin = $hasOverride && isset($override['min']) ? $override['min'] : ($sensor['min'] ?? 0);
        $currentMax = $hasOverride && isset($override['max']) ? $override['max'] : ($sensor['max'] ?? 0);
    ?>
    <form id="hidden-form-<?php echo e($loop->index); ?>" method="POST" action="<?php echo e(route('devices.sensors.update', [$device->id, $sensorKey])); ?>" class="hidden">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>
        <input type="hidden" id="hidden-initial-<?php echo e($loop->index); ?>" name="initial_value" value="<?php echo e($currentInitial); ?>">
        <input type="hidden" id="hidden-min-<?php echo e($loop->index); ?>" name="min" value="<?php echo e($currentMin); ?>">
        <input type="hidden" id="hidden-max-<?php echo e($loop->index); ?>" name="max" value="<?php echo e($currentMax); ?>">
    </form>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/devices/show.blade.php ENDPATH**/ ?>