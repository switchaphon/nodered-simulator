<?php $__env->startSection('title', $station->station_name . ' - Stations'); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-8">
        <div class="space-y-3">
            <a href="<?php echo e(route('stations.index')); ?>"
                class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                cd ../stations
            </a>
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <h1 class="font-mono"><?php echo e($station->station_name); ?></h1>
                    <p class="text-sm text-muted-foreground font-mono"><?php echo e($station->station_id); ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="<?php echo e(route('stations.edit', $station->id)); ?>"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted hover:border-accent-orange h-9 px-3">
                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Edit
                    </a>
                    <form method="POST" action="<?php echo e(route('stations.destroy', $station->id)); ?>"
                        onsubmit="return confirm('Are you sure you want to delete this station? This will also delete all associated devices.');"
                        class="inline">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-destructive/10 hover:border-destructive hover:text-destructive h-9 px-3">
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'config.json','status' => 'config']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'config.json','status' => 'config']); ?>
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
                                <span
                                    class="inline-flex items-center rounded px-2 py-1 text-xs font-medium font-mono <?php echo e($station->config_json['simulate_mode'] ? 'bg-accent-green/10 text-accent-green' : 'bg-muted text-muted-foreground'); ?>">
                                    <?php echo e($station->config_json['simulate_mode'] ? 'Enabled' : 'Disabled'); ?>

                                </span>
                            </dd>
                        </div>
                    <?php endif; ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'mqtt_targets.json','status' => 'config']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'mqtt_targets.json','status' => 'config']); ?>
                <h2 class="text-lg font-semibold mb-4">MQTT Targets</h2>
                <?php if(isset($station->config_json['mqtt_targets']) && is_array($station->config_json['mqtt_targets']) && count($station->config_json['mqtt_targets']) > 0): ?>
                    <div class="flex flex-wrap gap-2">
                        <?php $__currentLoopData = $station->config_json['mqtt_targets']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $target): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if (isset($component)) { $__componentOriginal3e43da63772e725970863e9067088b49 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3e43da63772e725970863e9067088b49 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.chip','data' => ['variant' => 'primary','size' => 'sm']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('chip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'primary','size' => 'sm']); ?><?php echo e($target); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3e43da63772e725970863e9067088b49)): ?>
<?php $attributes = $__attributesOriginal3e43da63772e725970863e9067088b49; ?>
<?php unset($__attributesOriginal3e43da63772e725970863e9067088b49); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3e43da63772e725970863e9067088b49)): ?>
<?php $component = $__componentOriginal3e43da63772e725970863e9067088b49; ?>
<?php unset($__componentOriginal3e43da63772e725970863e9067088b49); ?>
<?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php else: ?>
                    <p class="text-sm text-muted-foreground">No MQTT targets configured</p>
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

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-mono"><span class="text-accent-green">$</span> ls devices/ <span
                        class="text-muted-foreground"># <?php echo e($station->devices->count()); ?> devices</span></h2>
                <a href="<?php echo e(route('devices.create', ['station_id' => $station->id])); ?>"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors bg-accent-orange text-white hover:bg-accent-orange/90 h-9 px-3">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Device
                </a>
            </div>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <?php $__empty_1 = true; $__currentLoopData = $station->devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $device): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <a href="<?php echo e(route('devices.show', $device->id)); ?>" class="group block">
                        <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => $device->device_name,'status' => $device->is_offline ? 'offline' : 'online','linkable' => true,'class' => 'hover:border-accent-orange transition-colors','dataTestid' => 'device-card-'.e($device->device_id).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->device_name),'status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->is_offline ? 'offline' : 'online'),'linkable' => true,'class' => 'hover:border-accent-orange transition-colors','data-testid' => 'device-card-'.e($device->device_id).'']); ?>
                            <div class="flex flex-col space-y-2">
                                <dl class="space-y-1 text-sm">
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"name":</dt>
                                        <dd class="font-mono text-muted-foreground truncate">
                                            <?php echo e($device->device_name); ?>

                                        </dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"serial_no":</dt>
                                        <dd class="font-mono text-muted-foreground truncate"><?php echo e($device->commu_id); ?></dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"uuid":</dt>
                                        <dd class="font-mono text-muted-foreground text-xs truncate"><?php echo e($device->device_id); ?>

                                        </dd>
                                    </div>
                                    <div class="flex gap-2">
                                        <dt class="text-muted-foreground font-mono shrink-0">"template":</dt>
                                        <dd class="text-muted-foreground truncate"><?php echo e($device->deviceTemplate->template_name); ?>

                                        </dd>
                                    </div>
                                </dl>
                                <div class="flex items-center justify-between pt-2 border-t border-terminal-border/30">
                                    <span class="text-muted-foreground font-mono text-xs">
                                        <?php echo e($device->updated_at->diffForHumans()); ?>

                                    </span>
                                    <?php if(isset($device->deviceTemplate->config_json['measurement'])): ?>
                                        <span
                                            class="inline-flex items-center rounded bg-accent-orange/10 px-2 py-0.5 text-xs font-medium font-mono text-accent-orange">
                                            <?php echo e($device->deviceTemplate->config_json['measurement']); ?>

                                        </span>
                                    <?php endif; ?>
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
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="col-span-full">
                        <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'empty','status' => 'warning']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'empty','status' => 'warning']); ?>
                            <p class="text-muted-foreground text-sm text-center py-4">No devices configured for this station</p>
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
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/stations/show.blade.php ENDPATH**/ ?>