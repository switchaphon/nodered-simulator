<?php $__env->startSection('title', 'Stations - Node-RED Config Manager'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="space-y-2">
            <h1>Stations</h1>
            <p class="text-muted-foreground">
                Manage your water management stations and their devices
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button id="deployBtn" class="inline-flex items-center justify-center rounded-full text-sm font-medium ring-offset-background transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground hover:shadow-md h-10 px-5 py-2">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                Deploy to Node-RED
            </button>
            <a href="<?php echo e(route('stations.create')); ?>" class="inline-flex items-center justify-center rounded-full text-sm font-medium ring-offset-background transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground hover:shadow-md h-10 px-5 py-2">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                New Station
            </a>
        </div>
    </div>

    <!-- Search and Filter Bar -->
    <div class="card p-6">
        <form method="GET" action="<?php echo e(route('stations.index')); ?>" class="flex flex-col md:flex-row gap-3" id="search-form">
            <div class="flex-1">
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input
                        type="text"
                        name="search"
                        placeholder="Search by station name or ID..."
                        value="<?php echo e(request('search')); ?>"
                        class="w-full rounded-lg border-0 bg-muted/50 pl-10 pr-4 py-2.5 text-sm placeholder:text-muted-foreground focus:bg-muted focus:outline-none focus:ring-2 focus:ring-ring/20 transition-colors"
                    >
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <select name="simulate_mode" id="simulate_mode" class="rounded-lg border-0 bg-muted/50 px-4 py-2.5 text-sm focus:bg-muted focus:outline-none focus:ring-2 focus:ring-ring/20 transition-colors">
                    <option value="">All Modes</option>
                    <option value="1" <?php echo e(request('simulate_mode') === '1' ? 'selected' : ''); ?>>Simulate Mode</option>
                    <option value="0" <?php echo e(request('simulate_mode') === '0' ? 'selected' : ''); ?>>Testing Mode</option>
                </select>
                <select name="per_page" class="rounded-lg border-0 bg-muted/50 px-4 py-2.5 text-sm focus:bg-muted focus:outline-none focus:ring-2 focus:ring-ring/20 transition-colors">
                    <option value="10" <?php echo e(request('per_page', 10) == 10 ? 'selected' : ''); ?>>10 per page</option>
                    <option value="25" <?php echo e(request('per_page') == 25 ? 'selected' : ''); ?>>25 per page</option>
                    <option value="50" <?php echo e(request('per_page') == 50 ? 'selected' : ''); ?>>50 per page</option>
                    <option value="100" <?php echo e(request('per_page') == 100 ? 'selected' : ''); ?>>100 per page</option>
                </select>
                <button type="submit" class="inline-flex items-center justify-center rounded-full text-sm font-medium bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-5 transition-all shadow-sm hover:shadow-md">
                    <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Apply
                </button>
                <?php if(request()->hasAny(['search', 'simulate_mode'])): ?>
                    <a href="<?php echo e(route('stations.index')); ?>" class="inline-flex items-center justify-center rounded-full text-sm font-medium bg-muted/50 hover:bg-muted h-10 px-4 transition-all hover:shadow-md">
                        <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Table View -->
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-border/50">
                        <th class="text-left px-6 py-4 font-semibold text-sm text-muted-foreground">
                            <a href="<?php echo e(route('stations.index', array_merge(request()->all(), ['sort_by' => 'station_id', 'sort_order' => request('sort_by') === 'station_id' && request('sort_order') === 'asc' ? 'desc' : 'asc']))); ?>" class="flex items-center gap-1 hover:text-foreground transition-colors">
                                Station ID
                                <?php if(request('sort_by') === 'station_id'): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <?php if(request('sort_order') === 'asc'): ?>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        <?php else: ?>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        <?php endif; ?>
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-left px-6 py-4 font-semibold text-sm text-muted-foreground">
                            <a href="<?php echo e(route('stations.index', array_merge(request()->all(), ['sort_by' => 'station_name', 'sort_order' => request('sort_by') === 'station_name' && request('sort_order') === 'asc' ? 'desc' : 'asc']))); ?>" class="flex items-center gap-1 hover:text-foreground transition-colors">
                                Station Name
                                <?php if(request('sort_by') === 'station_name'): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <?php if(request('sort_order') === 'asc'): ?>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        <?php else: ?>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        <?php endif; ?>
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-left px-6 py-4 font-semibold text-sm text-muted-foreground">Devices</th>
                        <th class="text-left px-6 py-4 font-semibold text-sm text-muted-foreground">Mode</th>
                        <th class="text-left px-6 py-4 font-semibold text-sm text-muted-foreground">
                            <a href="<?php echo e(route('stations.index', array_merge(request()->all(), ['sort_by' => 'updated_at', 'sort_order' => request('sort_by') === 'updated_at' && request('sort_order') === 'asc' ? 'desc' : 'asc']))); ?>" class="flex items-center gap-1 hover:text-foreground transition-colors">
                                Last Updated
                                <?php if(request('sort_by') === 'updated_at' || !request('sort_by')): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <?php if(request('sort_order') === 'asc'): ?>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        <?php else: ?>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        <?php endif; ?>
                                    </svg>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-right px-6 py-4 font-semibold text-sm text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $stations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $station): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-b border-border/30 hover:bg-muted/20 transition-colors">
                            <td class="px-6 py-4">
                                <code class="text-sm font-mono bg-muted/50 px-2 py-1 rounded text-foreground"><?php echo e($station->station_id); ?></code>
                            </td>
                            <td class="px-6 py-4">
                                <a href="<?php echo e(route('stations.show', $station->id)); ?>" class="font-medium hover:text-primary transition-colors">
                                    <?php echo e($station->station_name); ?>

                                </a>
                            </td>
                            <td class="px-6 py-4 text-sm text-muted-foreground">
                                <?php echo e($station->devices->count()); ?> <?php echo e(Str::plural('device', $station->devices->count())); ?>

                            </td>
                            <td class="px-6 py-4">
                                <?php if($station->config_json['simulate_mode'] ?? true): ?>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                        Simulate
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400">
                                        Testing
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-muted-foreground">
                                <?php echo e($station->updated_at->diffForHumans()); ?>

                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="<?php echo e(route('stations.show', $station->id)); ?>" class="inline-flex items-center justify-center rounded-md text-sm font-medium hover:bg-accent hover:text-accent-foreground h-8 px-3 transition-colors">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="space-y-2">
                                    <h3 class="text-base font-semibold">No stations found</h3>
                                    <p class="text-muted-foreground text-sm">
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
            <div class="border-t border-border/50 px-6 py-4 bg-muted/5">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-muted-foreground">
                        Showing <?php echo e($stations->firstItem()); ?> to <?php echo e($stations->lastItem()); ?> of <?php echo e($stations->total()); ?> results
                    </div>
                    <div class="flex gap-2">
                        <?php echo e($stations->links('pagination::simple-tailwind')); ?>

                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Deploy Modal -->
<div id="deployModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-700 rounded-lg shadow-2xl max-w-2xl w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Deploy to Node-RED</h2>
            <div id="deployTimestamp" class="text-sm text-gray-600 dark:text-gray-400 font-mono"></div>
        </div>
        <div id="deployLogs" class="bg-gray-100 dark:bg-zinc-800 border border-gray-200 dark:border-zinc-700 rounded p-4 font-mono text-sm space-y-1 max-h-96 overflow-y-auto mb-4">
            <p class="text-gray-900 dark:text-white">Waiting to start deployment...</p>
        </div>
        <div class="flex justify-end gap-2">
            <button id="closeModalBtn" class="inline-flex items-center justify-center rounded-full text-sm font-medium border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-5 py-2 transition-all hover:shadow-md">
                Close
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
        deployLogs.innerHTML = '<p class="text-blue-600 dark:text-blue-400">Starting deployment...</p>';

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
                    `<p class="${log.startsWith('✓') ? 'text-green-600 dark:text-green-400' : log.startsWith('⚠') ? 'text-yellow-600 dark:text-yellow-400' : 'text-gray-900 dark:text-white'}">${log}</p>`
                ).join('');
                deployLogs.innerHTML += '<p class="text-green-600 dark:text-green-400 font-bold mt-4">✓ Deployment completed successfully!</p>';
            } else {
                deployLogs.innerHTML = '<p class="text-red-600 dark:text-red-400">✗ Deployment failed:</p>';
                if (data.logs && data.logs.length > 0) {
                    deployLogs.innerHTML += data.logs.map(log => `<p class="text-gray-900 dark:text-white">${log}</p>`).join('');
                }
                deployLogs.innerHTML += `<p class="text-red-600 dark:text-red-400 mt-2">${data.message}</p>`;
            }
        } catch (error) {
            deployLogs.innerHTML = `<p class="text-red-600 dark:text-red-400">✗ Error: ${error.message}</p>`;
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