<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'Node-RED Configuration Manager'); ?></title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="min-h-screen bg-background font-sans antialiased">
    <div class="relative flex min-h-screen flex-col">
        <header class="sticky top-0 z-50 w-full border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
            <div class="container flex h-16 items-center justify-between">
                <div class="flex gap-6 md:gap-10">
                    <a href="<?php echo e(route('stations.index')); ?>" class="flex items-center space-x-2">
                        <span class="text-lg font-bold">Node-RED Config Manager</span>
                    </a>
                    <nav class="hidden md:flex items-center gap-6 text-sm font-semibold">
                        <a href="<?php echo e(route('stations.index')); ?>" class="transition-colors hover:text-foreground/80 <?php echo e(request()->routeIs('stations.*') ? 'text-foreground' : 'text-foreground/60'); ?>">
                            Stations
                        </a>
                        <a href="<?php echo e(route('templates.index')); ?>" class="transition-colors hover:text-foreground/80 <?php echo e(request()->routeIs('templates.*') ? 'text-foreground' : 'text-foreground/60'); ?>">
                            Templates
                        </a>
                    </nav>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Global Search Button -->
                    <button id="global-search-btn" class="inline-flex items-center justify-center rounded-full text-sm font-medium bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-5 gap-2 shadow-sm transition-all hover:shadow-md" aria-label="Search">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Search</span>
                    </button>

                    <!-- Theme Toggle Switch -->
                    <button id="theme-toggle" class="relative inline-flex h-8 w-14 items-center rounded-full transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 bg-zinc-300 dark:bg-zinc-600 hover:shadow-md" aria-label="Toggle theme">
                        <span id="toggle-switch" class="inline-flex h-6 w-6 items-center justify-center transform rounded-full bg-white shadow-md transition-all translate-x-1 dark:translate-x-7 hover:scale-110">
                            <svg id="sun-icon-toggle" class="h-4 w-4 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd" />
                            </svg>
                            <svg id="moon-icon-toggle" class="h-4 w-4 text-slate-700 hidden" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
                            </svg>
                        </span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Global Search Modal -->
        <div id="search-modal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-start justify-center pt-20 p-4">
            <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-700 rounded-lg shadow-2xl max-w-2xl w-full overflow-hidden">
                <div class="flex items-center border-b border-gray-200 dark:border-zinc-700 px-4">
                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input
                        type="text"
                        id="global-search-input"
                        placeholder="Search stations, devices, templates..."
                        class="w-full border-0 bg-transparent px-4 py-4 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-0"
                        autocomplete="off"
                    >
                    <button id="close-search-modal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div id="search-results" class="max-h-96 overflow-y-auto p-2">
                    <div class="text-center text-gray-500 dark:text-gray-400 py-8">
                        Type to search...
                    </div>
                </div>
            </div>
        </div>

        <main class="flex-1">
            <div class="container py-8 md:py-10">
                <?php if(session('success')): ?>
                    <div class="mb-6 rounded-md bg-green-50 dark:bg-green-900/20 p-4 border border-green-200 dark:border-green-800">
                        <div class="flex">
                            <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="ml-3 text-sm text-green-700 dark:text-green-300"><?php echo e(session('success')); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if(session('error')): ?>
                    <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/20 p-4 border border-red-200 dark:border-red-800">
                        <div class="flex">
                            <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="ml-3 text-sm text-red-700 dark:text-red-300"><?php echo e(session('error')); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php echo $__env->yieldContent('content'); ?>
            </div>
        </main>

        <footer class="border-t py-6">
            <div class="container flex flex-col items-center justify-between gap-4 md:flex-row">
                <p class="text-sm text-muted-foreground">
                    Node-RED Water Management Simulator - Configuration Manager
                </p>
            </div>
        </footer>
    </div>
</body>
</html>
<?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/layouts/app.blade.php ENDPATH**/ ?>