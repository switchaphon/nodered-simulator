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

        
        <div class="grid gap-4 md:grid-cols-2">
            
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
                <h2 class="text-lg font-semibold mb-4">Device Configuration</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Template:</dt>
                        <dd>
                            <a href="<?php echo e(route('templates.show', $device->deviceTemplate->id)); ?>" class="text-accent-orange hover:underline font-mono">
                                <?php echo e($device->deviceTemplate->template_name); ?>

                            </a>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Type:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium text-accent-orange font-mono">
                                <?php echo e($device->deviceTemplate->config_json['type'] ?? 'N/A'); ?>

                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Sensors:</dt>
                        <dd class="font-mono"><?php echo e(count($templateSensors)); ?></dd>
                    </div>
                    <?php if($device->deviceTemplate->template_name === 'Water Gate v1' || str_contains(strtolower($device->deviceTemplate->measurement_type ?? ''), 'water_gate')): ?>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Disable Abort:</dt>
                            <dd class="font-mono"><?php echo e($device->overrides_json['disable_abort'] ?? $templateConfig['disable_abort'] ?? 0); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if(($device->deviceTemplate->config_json['type'] ?? '') === 'WATER_LEVEL'): ?>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Position:</dt>
                            <dd class="font-mono"><?php echo e($device->overrides_json['position'] ?? 'inside'); ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if(isset($device->overrides_json['bias_factor'])): ?>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">Bias Factor:</dt>
                            <dd class="font-mono"><?php echo e($device->overrides_json['bias_factor']); ?></dd>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between items-center pt-2 border-t border-terminal-border/30">
                        <dt class="text-muted-foreground">Status:</dt>
                        <dd>
                            <form method="POST" action="<?php echo e(route('devices.toggle-offline', $device->id)); ?>" class="inline">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('PATCH'); ?>
                                <label class="inline-flex items-center gap-2 cursor-pointer" title="<?php echo e($device->is_offline ? 'Click to set online' : 'Click to set offline'); ?>">
                                    <input type="checkbox" 
                                        <?php echo e($device->is_offline ? '' : 'checked'); ?> 
                                        onchange="this.form.submit()"
                                        class="sr-only peer"
                                    >
                                    <span class="text-xs font-mono font-medium <?php echo e($device->is_offline ? 'text-destructive' : 'text-accent-green'); ?>"><?php echo e($device->is_offline ? 'Offline' : 'Online'); ?></span>
                                    <span class="relative w-8 h-4 bg-destructive/30 peer-checked:bg-accent-green/30 rounded-full transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-destructive peer-checked:after:bg-accent-green after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:after:translate-x-4"></span>
                                </label>
                            </form>
                        </dd>
                    </div>
                </dl>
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

            
            <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'station/','status' => 'directory']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'station/','status' => 'directory']); ?>
                <h2 class="text-lg font-semibold mb-4">Station Information</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Station:</dt>
                        <dd>
                            <a href="<?php echo e(route('stations.show', $device->station->id)); ?>" class="text-accent-orange hover:underline font-mono">
                                <?php echo e($device->station->station_name); ?>

                            </a>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Station ID:</dt>
                        <dd class="font-mono text-xs"><?php echo e($device->station->station_id); ?></dd>
                    </div>
                    <?php if($device->station->mqtt_targets): ?>
                        <div class="flex justify-between">
                            <dt class="text-muted-foreground">MQTT Targets:</dt>
                            <dd class="font-mono text-xs"><?php echo e(count($device->station->mqtt_targets)); ?></dd>
                        </div>
                    <?php endif; ?>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Devices in Station:</dt>
                        <dd class="font-mono"><?php echo e($device->station->devices->count()); ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Simulation Mode:</dt>
                        <dd>
                            <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-medium font-mono <?php echo e($device->station->simulation_mode === 'auto' ? 'bg-accent-green/10 text-accent-green' : 'bg-muted text-muted-foreground'); ?>">
                                <?php echo e($device->station->simulation_mode ?? 'auto'); ?>

                            </span>
                        </dd>
                    </div>
                </dl>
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

        
        <div class="space-y-4">
            <h2 class="font-mono"><span class="text-accent-green">$</span> cat sensors.json <span class="text-muted-foreground"># <?php echo e(count($templateSensors)); ?> sensors</span></h2>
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
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-24">Source</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-24">Initial</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-20">Min</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-20">Max</th>
                                <th class="px-3 py-3 text-left font-semibold text-foreground w-32">Status</th>
                                <th class="px-3 py-3 text-right w-32"></th>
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
                                    x-data="{ editing: false, isOffline: <?php echo e($isOffline ? 'true' : 'false'); ?> }"
                                    class="hover:bg-muted/30 transition-colors <?php echo e($isOffline ? 'bg-destructive/5 opacity-60' : ($hasOverride ? 'bg-accent-orange/5' : '')); ?>"
                                >
                                    
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 font-mono font-medium text-accent-orange text-xs"><?php echo e($sensorKey); ?></td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3">
                                            <?php if($hasOverride): ?>
                                                <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">override</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-muted-foreground font-mono">default</span>
                                            <?php endif; ?>
                                        </td>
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
                                            <span class="text-xs font-mono font-medium <?php echo e($isOffline ? 'text-destructive' : 'text-accent-green'); ?>"><?php echo e($isOffline ? 'Offline' : 'Online'); ?></span>
                                        </td>
                                    </template>
                                    <template x-if="!editing">
                                        <td class="px-3 py-3 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <?php if($hasOverride): ?>
                                                    <form method="POST" action="<?php echo e(route('devices.sensors.reset', [$device->id, $sensorKey])); ?>" class="inline">
                                                        <?php echo csrf_field(); ?>
                                                        <?php echo method_field('DELETE'); ?>
                                                        <button type="submit" class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-colors" title="Reset to default">reset</button>
                                                    </form>
                                                <?php endif; ?>
                                                <button
                                                    x-on:click="editing = true"
                                                    class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-accent-orange hover:bg-accent-orange/10 transition-colors"
                                                    title="Edit sensor override"
                                                >edit</button>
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
                                            <span class="inline-flex items-center rounded bg-accent-orange/10 px-1.5 py-0.5 text-xs font-medium text-accent-orange font-mono">editing</span>
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="text" inputmode="decimal" id="edit-initial-<?php echo e($loop->index); ?>" value="<?php echo e($currentInitial); ?>" class="w-16 rounded border border-terminal-border bg-background px-1.5 py-1 text-sm font-mono text-center focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="text" inputmode="decimal" id="edit-min-<?php echo e($loop->index); ?>" value="<?php echo e($currentMin); ?>" class="w-14 rounded border border-terminal-border bg-background px-1.5 py-1 text-sm font-mono text-center focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <input type="text" inputmode="decimal" id="edit-max-<?php echo e($loop->index); ?>" value="<?php echo e($currentMax); ?>" class="w-14 rounded border border-terminal-border bg-background px-1.5 py-1 text-sm font-mono text-center focus:outline-none focus:ring-1 focus:ring-accent-orange">
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3">
                                            <button type="button" 
                                                x-on:click="isOffline = !isOffline"
                                                class="inline-flex items-center gap-2 cursor-pointer"
                                            >
                                                <span x-text="isOffline ? 'Offline' : 'Online'" x-bind:class="isOffline ? 'text-destructive' : 'text-accent-green'" class="text-xs font-mono font-medium"></span>
                                                <span class="relative w-8 h-4 rounded-full transition-colors" x-bind:class="isOffline ? 'bg-destructive/30' : 'bg-accent-green/30'">
                                                    <span class="absolute top-0.5 h-3 w-3 rounded-full transition-all" x-bind:class="isOffline ? 'left-0.5 bg-destructive' : 'left-4.5 bg-accent-green'" style="left: " x-bind:style="isOffline ? 'left: 2px' : 'left: 18px'"></span>
                                                </span>
                                            </button>
                                        </td>
                                    </template>
                                    <template x-if="editing">
                                        <td class="px-3 py-3 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button" x-on:click="editing = false; isOffline = <?php echo e($isOffline ? 'true' : 'false'); ?>" class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-muted-foreground hover:text-destructive hover:bg-destructive/10 transition-colors">cancel</button>
                                                <button type="button" x-on:click="
                                                    document.getElementById('hidden-initial-<?php echo e($loop->index); ?>').value = document.getElementById('edit-initial-<?php echo e($loop->index); ?>').value;
                                                    document.getElementById('hidden-min-<?php echo e($loop->index); ?>').value = document.getElementById('edit-min-<?php echo e($loop->index); ?>').value;
                                                    document.getElementById('hidden-max-<?php echo e($loop->index); ?>').value = document.getElementById('edit-max-<?php echo e($loop->index); ?>').value;
                                                    document.getElementById('hidden-offline-<?php echo e($loop->index); ?>').value = isOffline ? '1' : '0';
                                                    document.getElementById('hidden-form-<?php echo e($loop->index); ?>').submit();
                                                " class="inline-flex items-center rounded px-2 py-1 text-xs font-mono text-accent-orange hover:bg-accent-orange/10 transition-colors">save</button>
                                            </div>
                                        </td>
                                    </template>
                                </tr>

                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="7" class="px-3 py-8 text-center text-muted-foreground text-sm">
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

    
    <?php $__currentLoopData = $templateSensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sensorKey => $sensor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $override = $overrideSensors[$sensorKey] ?? null;
            $hasOverride = !is_null($override);
            $isOffline = in_array($sensorKey, $offlineSensors);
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
            <input type="hidden" id="hidden-offline-<?php echo e($loop->index); ?>" name="is_offline" value="<?php echo e($isOffline ? '1' : '0'); ?>">
        </form>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/devices/show.blade.php ENDPATH**/ ?>