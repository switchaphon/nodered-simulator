<?php $__env->startSection('title', 'Stations - Node-RED Config Manager'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="space-y-2">
            <h1 class="font-mono"><span class="text-accent-green">$</span> ls stations/</h1>
            <p class="text-muted-foreground">
                Manage your water management stations and their devices
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button id="deployBtn" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-all border border-terminal-border bg-terminal-card hover:bg-muted hover:border-accent-orange h-10 px-5 py-2">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                deploy
            </button>
            <a href="<?php echo e(route('stations.create')); ?>" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono transition-all bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 py-2">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                new station
            </a>
        </div>
    </div>

    <!-- Search and Filter Bar -->
    <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'filter.sh','status' => 'executable']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'filter.sh','status' => 'executable']); ?>
        <form method="GET" action="<?php echo e(route('stations.index')); ?>" class="flex flex-col md:flex-row gap-3" id="search-form">
            <div class="flex-1">
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-accent-green font-mono text-sm">$</span>
                    <input
                        type="text"
                        name="search"
                        placeholder="grep -i 'station name or ID'"
                        value="<?php echo e(request('search')); ?>"
                        class="w-full rounded-lg border border-terminal-border bg-background pl-8 pr-4 py-2.5 text-sm font-mono placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors"
                    >
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <div class="relative">
                    <select name="simulate_mode" id="simulate_mode" class="appearance-none rounded-lg border border-terminal-border bg-background pl-4 pr-10 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors cursor-pointer hover:border-muted-foreground/50">
                        <option value="">--all</option>
                        <option value="1" <?php echo e(request('simulate_mode') === '1' ? 'selected' : ''); ?>>--simulate</option>
                        <option value="0" <?php echo e(request('simulate_mode') === '0' ? 'selected' : ''); ?>>--testing</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                        <svg class="h-4 w-4 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>
                <div class="relative">
                    <select name="per_page" class="appearance-none rounded-lg border border-terminal-border bg-background pl-4 pr-10 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors cursor-pointer hover:border-muted-foreground/50">
                        <option value="10" <?php echo e(request('per_page', 10) == 10 ? 'selected' : ''); ?>>-n 10</option>
                        <option value="25" <?php echo e(request('per_page') == 25 ? 'selected' : ''); ?>>-n 25</option>
                        <option value="50" <?php echo e(request('per_page') == 50 ? 'selected' : ''); ?>>-n 50</option>
                        <option value="100" <?php echo e(request('per_page') == 100 ? 'selected' : ''); ?>>-n 100</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                        <svg class="h-4 w-4 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </div>
                </div>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-accent-orange text-white hover:bg-accent-orange/90 h-10 px-5 transition-all">
                    <span class="mr-2">$</span> search
                </button>
                <?php if(request()->hasAny(['search', 'simulate_mode'])): ?>
                    <a href="<?php echo e(route('stations.index')); ?>" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono bg-muted hover:bg-muted/80 h-10 px-4 transition-all">
                        reset
                    </a>
                <?php endif; ?>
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

    <!-- Table View -->
    <?php if (isset($component)) { $__componentOriginala25372afca54268f42fee10057947ad0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala25372afca54268f42fee10057947ad0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-card','data' => ['title' => 'stations.json','status' => 'data']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'stations.json','status' => 'data']); ?>
        <div class="overflow-x-auto -mx-4">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-terminal-border">
                        <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                            <a href="<?php echo e(route('stations.index', array_merge(request()->all(), ['sort_by' => 'station_id', 'sort_order' => request('sort_by') === 'station_id' && request('sort_order') === 'asc' ? 'desc' : 'asc']))); ?>" class="flex items-center gap-1 hover:text-accent-orange transition-colors">
                                station_id
                                <?php if(request('sort_by') === 'station_id'): ?>
                                    <span class="text-accent-orange"><?php echo e(request('sort_order') === 'asc' ? '↑' : '↓'); ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                            <a href="<?php echo e(route('stations.index', array_merge(request()->all(), ['sort_by' => 'station_name', 'sort_order' => request('sort_by') === 'station_name' && request('sort_order') === 'asc' ? 'desc' : 'asc']))); ?>" class="flex items-center gap-1 hover:text-accent-orange transition-colors">
                                station_name
                                <?php if(request('sort_by') === 'station_name'): ?>
                                    <span class="text-accent-orange"><?php echo e(request('sort_order') === 'asc' ? '↑' : '↓'); ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">devices</th>
                        <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">mode</th>
                        <th class="text-left px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">
                            <a href="<?php echo e(route('stations.index', array_merge(request()->all(), ['sort_by' => 'updated_at', 'sort_order' => request('sort_by') === 'updated_at' && request('sort_order') === 'asc' ? 'desc' : 'asc']))); ?>" class="flex items-center gap-1 hover:text-accent-orange transition-colors">
                                updated_at
                                <?php if(request('sort_by') === 'updated_at' || !request('sort_by')): ?>
                                    <span class="text-accent-orange"><?php echo e(request('sort_order') === 'asc' ? '↑' : '↓'); ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-right px-4 py-3 font-semibold text-sm text-muted-foreground font-mono">actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $stations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $station): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-b border-terminal-border/30 hover:bg-muted/20 transition-colors">
                            <td class="px-4 py-3">
                                <code class="text-sm font-mono text-accent-orange"><?php echo e($station->station_id); ?></code>
                            </td>
                            <td class="px-4 py-3">
                                <a href="<?php echo e(route('stations.show', $station->id)); ?>" class="font-medium font-mono hover:text-accent-orange transition-colors">
                                    <?php echo e($station->station_name); ?>

                                </a>
                            </td>
                            <td class="px-4 py-3 text-sm text-muted-foreground font-mono">
                                <?php echo e($station->devices->count()); ?> <?php echo e(Str::plural('device', $station->devices->count())); ?>

                            </td>
                            <td class="px-4 py-3">
                                <?php if($station->config_json['simulate_mode'] ?? true): ?>
                                    <span class="inline-flex items-center rounded px-2.5 py-0.5 text-xs font-medium font-mono bg-accent-orange/10 text-accent-orange">
                                        Simulate
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center rounded px-2.5 py-0.5 text-xs font-medium font-mono bg-muted text-muted-foreground">
                                        Testing
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-muted-foreground font-mono">
                                <?php echo e($station->updated_at->diffForHumans()); ?>

                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="<?php echo e(route('stations.show', $station->id)); ?>" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono hover:bg-muted hover:text-accent-orange h-8 px-3 transition-colors">
                                    view
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <div class="space-y-2">
                                    <h3 class="text-base font-semibold font-mono">// no stations found</h3>
                                    <p class="text-muted-foreground text-sm font-mono">
                                        <?php if(request()->hasAny(['search', 'simulate_mode'])): ?>
                                            No results match your search criteria. Try adjusting your filters.
                                        <?php else: ?>
                                            Run the seeding command to import existing configurations.
                                        <?php endif; ?>
                                    </p>
                                    <?php if(!request()->hasAny(['search', 'simulate_mode'])): ?>
                                        <code class="relative rounded bg-muted px-3 py-1.5 font-mono text-xs">php artisan seed:from-files</code>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if($stations->hasPages()): ?>
            <div class="border-t border-terminal-border px-4 py-4 mt-4">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-muted-foreground font-mono">
                        <?php echo e($stations->firstItem()); ?>-<?php echo e($stations->lastItem()); ?> of <?php echo e($stations->total()); ?>

                    </div>
                    <div class="flex gap-2">
                        <?php echo e($stations->links('pagination::simple-tailwind')); ?>

                    </div>
                </div>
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

<!-- Deploy Modal -->
<div id="deployModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="rounded-lg border border-terminal-border bg-terminal-card shadow-2xl max-w-2xl w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold font-mono"><span class="text-accent-green">$</span> npm run deploy</h2>
            <div id="deployTimestamp" class="text-sm text-muted-foreground font-mono"></div>
        </div>
        <div id="deployLogs" class="bg-background border border-terminal-border rounded-lg p-4 font-mono text-sm space-y-1 max-h-96 overflow-y-auto mb-4">
            <p class="text-muted-foreground">Waiting to start deployment...</p>
        </div>
        <div class="flex justify-end gap-2">
            <button id="closeModalBtn" class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono border border-terminal-border bg-terminal-card hover:bg-muted h-10 px-5 py-2 transition-all">
                close
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle search form submission - remove empty parameters
    const searchForm = document.getElementById('search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            // Get all form inputs
            const inputs = searchForm.querySelectorAll('input, select');
            inputs.forEach(function(input) {
                // Remove empty value inputs from the form submission
                if (input.value === '' || input.value === null) {
                    input.removeAttribute('name');
                }
            });
        });
    }

    const deployBtn = document.getElementById('deployBtn');
    const deployModal = document.getElementById('deployModal');
    const deployLogs = document.getElementById('deployLogs');
    const deployTimestamp = document.getElementById('deployTimestamp');
    const closeModalBtn = document.getElementById('closeModalBtn');

    deployBtn.addEventListener('click', async function() {
        // Show modal and set timestamp
        deployModal.classList.remove('hidden');
        const now = new Date();
        const bangkokTime = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Bangkok',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).format(now);
        deployTimestamp.textContent = `${bangkokTime} (GMT+7)`;
        deployLogs.innerHTML = '<p class="text-accent-orange">Starting deployment...</p>';

        // Disable button
        deployBtn.disabled = true;
        deployBtn.classList.add('opacity-50', 'cursor-not-allowed');

        try {
            const response = await fetch('<?php echo e(route('deploy.run')); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>'
                },
                body: JSON.stringify({})
            });

            const data = await response.json();

            if (data.success) {
                deployLogs.innerHTML = data.logs.map(log =>
                    `<p class="${log.startsWith('✓') ? 'text-accent-green' : log.startsWith('⚠') ? 'text-yellow-500' : 'text-foreground'}">${log}</p>`
                ).join('');
                deployLogs.innerHTML += '<p class="text-accent-green font-bold mt-4">✓ Deployment completed successfully!</p>';
            } else {
                deployLogs.innerHTML = '<p class="text-destructive">✗ Deployment failed:</p>';
                if (data.logs && data.logs.length > 0) {
                    deployLogs.innerHTML += data.logs.map(log => `<p class="text-foreground">${log}</p>`).join('');
                }
                deployLogs.innerHTML += `<p class="text-destructive mt-2">${data.message}</p>`;
            }
        } catch (error) {
            deployLogs.innerHTML = `<p class="text-destructive">✗ Error: ${error.message}</p>`;
        } finally {
            // Re-enable button
            deployBtn.disabled = false;
            deployBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    });

    closeModalBtn.addEventListener('click', function() {
        deployModal.classList.add('hidden');
    });

    // Close on outside click
    deployModal.addEventListener('click', function(e) {
        if (e.target === deployModal) {
            deployModal.classList.add('hidden');
        }
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/stations/index.blade.php ENDPATH**/ ?>