<?php $__env->startSection('title', 'Create Station - Node-RED Config Manager'); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-6">
        <div class="space-y-3">
            <a href="<?php echo e(route('stations.index')); ?>"
                class="inline-flex items-center text-sm text-muted-foreground hover:text-accent-orange transition-colors font-mono">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                cd ../stations
            </a>
            <h1 class="font-mono"><span class="text-accent-green">$</span> mkdir station && touch config.json</h1>
        </div>

        <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'new-station.json','status' => 'creating','class' => 'max-w-2xl']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'new-station.json','status' => 'creating','class' => 'max-w-2xl']); ?>
            <form method="POST" action="<?php echo e(route('stations.store')); ?>" class="space-y-6">
                <?php echo csrf_field(); ?>

                <!-- Station ID -->
                <div class="space-y-2">
                    <label for="station_id" class="text-sm font-medium leading-none font-mono">
                        station_id <span class="text-destructive">*</span>
                    </label>
                    <input type="text" id="station_id" name="station_id" value="<?php echo e(old('station_id')); ?>"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 <?php $__errorArgs = ['station_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-destructive <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                        placeholder="e.g., teststation001" required>
                    <p class="text-xs text-muted-foreground font-mono">// lowercase alphanumeric only</p>
                    <?php $__errorArgs = ['station_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Station Name -->
                <div class="space-y-2">
                    <label for="station_name" class="text-sm font-medium leading-none font-mono">
                        station_name <span class="text-destructive">*</span>
                    </label>
                    <input type="text" id="station_name" name="station_name" value="<?php echo e(old('station_name')); ?>"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 <?php $__errorArgs = ['station_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-destructive <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                        placeholder="e.g., Test Water Station" required>
                    <?php $__errorArgs = ['station_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Area -->
                <div class="space-y-2">
                    <label for="area" class="text-sm font-medium leading-none font-mono">
                        area <span class="text-muted-foreground">(m²)</span> <span class="text-destructive">*</span>
                    </label>
                    <input type="number" id="area" name="area" value="<?php echo e(old('area', 10000)); ?>" step="0.01" min="0"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 <?php $__errorArgs = ['area'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-destructive <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                        required>
                    <p class="text-xs text-muted-foreground font-mono">// basin area in m²</p>
                    <?php $__errorArgs = ['area'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Runoff Coefficient -->
                <div class="space-y-2">
                    <label for="runoff" class="text-sm font-medium leading-none font-mono">
                        runoff <span class="text-destructive">*</span>
                    </label>
                    <input type="number" id="runoff" name="runoff" value="<?php echo e(old('runoff', 0.3)); ?>" step="0.01" min="0"
                        max="1"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 <?php $__errorArgs = ['runoff'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-destructive <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                        required>
                    <p class="text-xs text-muted-foreground font-mono">// coefficient 0.0-1.0</p>
                    <?php $__errorArgs = ['runoff'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Rain to Rise Delay -->
                <div class="space-y-2">
                    <label for="rain_to_rise_delay" class="text-sm font-medium leading-none font-mono">
                        rain_to_rise_delay <span class="text-muted-foreground">(min)</span> <span
                            class="text-destructive">*</span>
                    </label>
                    <input type="number" id="rain_to_rise_delay" name="rain_to_rise_delay"
                        value="<?php echo e(old('rain_to_rise_delay', 15)); ?>" step="1" min="0"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 <?php $__errorArgs = ['rain_to_rise_delay'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-destructive <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                        required>
                    <p class="text-xs text-muted-foreground font-mono">// delay before rainfall affects water level</p>
                    <?php $__errorArgs = ['rain_to_rise_delay'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Passive Drainage Rate -->
                <div class="space-y-2">
                    <label for="passive_drainage_rate" class="text-sm font-medium leading-none font-mono">
                        passive_drainage_rate <span class="text-muted-foreground">(m³/s)</span> <span
                            class="text-destructive">*</span>
                    </label>
                    <input type="number" id="passive_drainage_rate" name="passive_drainage_rate"
                        value="<?php echo e(old('passive_drainage_rate', 0.05)); ?>" step="0.01" min="0"
                        class="flex h-10 w-full rounded-lg border border-terminal-border bg-background px-3 py-2 text-sm font-mono ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-orange focus-visible:ring-offset-2 <?php $__errorArgs = ['passive_drainage_rate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-destructive <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                        required>
                    <p class="text-xs text-muted-foreground font-mono">// natural drainage rate</p>
                    <?php $__errorArgs = ['passive_drainage_rate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- MQTT Targets -->
                <div class="space-y-2">
                    <label for="mqtt_targets" class="text-sm font-medium leading-none font-mono">
                        mqtt_targets
                    </label>
                    <?php if (isset($component)) { $__componentOriginal562f43ae5607430de940fed782a42c64 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal562f43ae5607430de940fed782a42c64 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.multi-select','data' => ['name' => 'mqtt_targets','options' => config('mqtt_clusters'),'selected' => old('mqtt_targets', 'dev-cluster,test-cluster'),'placeholder' => 'Select MQTT clusters...']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('multi-select'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'mqtt_targets','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(config('mqtt_clusters')),'selected' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(old('mqtt_targets', 'dev-cluster,test-cluster')),'placeholder' => 'Select MQTT clusters...']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal562f43ae5607430de940fed782a42c64)): ?>
<?php $attributes = $__attributesOriginal562f43ae5607430de940fed782a42c64; ?>
<?php unset($__attributesOriginal562f43ae5607430de940fed782a42c64); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal562f43ae5607430de940fed782a42c64)): ?>
<?php $component = $__componentOriginal562f43ae5607430de940fed782a42c64; ?>
<?php unset($__componentOriginal562f43ae5607430de940fed782a42c64); ?>
<?php endif; ?>
                    <p class="text-xs text-muted-foreground font-mono">// select one or more clusters</p>
                    <?php $__errorArgs = ['mqtt_targets'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="text-sm text-destructive font-mono"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <!-- Simulate Mode -->
                <div class="flex items-center space-x-2">
                    <input type="checkbox" id="simulate_mode" name="simulate_mode" value="1" <?php echo e(old('simulate_mode', true) ? 'checked' : ''); ?>

                        class="h-4 w-4 rounded border-terminal-border text-accent-orange focus:ring-2 focus:ring-accent-orange focus:ring-offset-2">
                    <label for="simulate_mode" class="text-sm font-medium leading-none font-mono">
                        simulate_mode: true <span class="text-muted-foreground">// physics-based simulation</span>
                    </label>
                </div>

                <!-- Form Actions -->
                <div class="flex items-center gap-3 pt-4 border-t border-terminal-border">
                    <a href="<?php echo e(route('stations.index')); ?>"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors border border-terminal-border bg-terminal-card hover:bg-muted h-10 px-4 py-2">
                        cancel
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-colors bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-4 py-2">
                        <span class="text-white/70 mr-2">$</span> create
                    </button>
                </div>
            </form>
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/stations/create.blade.php ENDPATH**/ ?>