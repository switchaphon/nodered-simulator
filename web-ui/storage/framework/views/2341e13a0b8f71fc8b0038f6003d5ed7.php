<!DOCTYPE html>
<html lang="en" x-data="{ dark: document.documentElement.classList.contains('dark') }" x-init="$watch('dark', val => {
        localStorage.setItem('theme', val ? 'dark' : 'light');
        document.documentElement.classList.toggle('dark', val);
      })" :class="{ 'dark': dark }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'Node-RED Configuration Manager'); ?></title>
    <link rel="preload" href="/fonts/JetBrainsMono-Regular.woff2" as="font" type="font/woff2" crossorigin>
    <script>
        if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark');
    </script>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>

<body class="min-h-screen bg-background font-sans antialiased">
    <div class="relative flex min-h-screen flex-col">
        <!-- Terminal-style Header -->
        <header class="sticky top-0 z-50 border-b border-terminal-border bg-background/95 backdrop-blur-md">
            <div class="container flex h-14 items-center gap-4">
                <a href="<?php echo e(route('stations.index')); ?>" class="flex items-center gap-2 font-mono">
                    <span class="text-accent-green">●</span>
                    <span class="text-muted-foreground text-sm">ready</span>
                    <span class="font-bold">~/NodeRED Simulator</span>
                    <span class="animate-pulse text-muted-foreground">▊</span>
                </a>
                <nav class="hidden md:flex items-center gap-2 ml-8">
                    <?php if (isset($component)) { $__componentOriginal8cb502d3f923af42b4e6bb1017e285af = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8cb502d3f923af42b4e6bb1017e285af = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.command-button','data' => ['href' => route('stations.index'),'active' => request()->routeIs('stations.*')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('command-button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('stations.index')),'active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(request()->routeIs('stations.*'))]); ?>cd
                        /stations <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8cb502d3f923af42b4e6bb1017e285af)): ?>
<?php $attributes = $__attributesOriginal8cb502d3f923af42b4e6bb1017e285af; ?>
<?php unset($__attributesOriginal8cb502d3f923af42b4e6bb1017e285af); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8cb502d3f923af42b4e6bb1017e285af)): ?>
<?php $component = $__componentOriginal8cb502d3f923af42b4e6bb1017e285af; ?>
<?php unset($__componentOriginal8cb502d3f923af42b4e6bb1017e285af); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal8cb502d3f923af42b4e6bb1017e285af = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8cb502d3f923af42b4e6bb1017e285af = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.command-button','data' => ['href' => route('devices.index'),'active' => request()->routeIs('devices.*')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('command-button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('devices.index')),'active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(request()->routeIs('devices.*'))]); ?>cd
                        /devices <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8cb502d3f923af42b4e6bb1017e285af)): ?>
<?php $attributes = $__attributesOriginal8cb502d3f923af42b4e6bb1017e285af; ?>
<?php unset($__attributesOriginal8cb502d3f923af42b4e6bb1017e285af); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8cb502d3f923af42b4e6bb1017e285af)): ?>
<?php $component = $__componentOriginal8cb502d3f923af42b4e6bb1017e285af; ?>
<?php unset($__componentOriginal8cb502d3f923af42b4e6bb1017e285af); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal8cb502d3f923af42b4e6bb1017e285af = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8cb502d3f923af42b4e6bb1017e285af = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.command-button','data' => ['href' => route('templates.index'),'active' => request()->routeIs('templates.*')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('command-button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('templates.index')),'active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(request()->routeIs('templates.*'))]); ?>cd
                        /templates <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8cb502d3f923af42b4e6bb1017e285af)): ?>
<?php $attributes = $__attributesOriginal8cb502d3f923af42b4e6bb1017e285af; ?>
<?php unset($__attributesOriginal8cb502d3f923af42b4e6bb1017e285af); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8cb502d3f923af42b4e6bb1017e285af)): ?>
<?php $component = $__componentOriginal8cb502d3f923af42b4e6bb1017e285af; ?>
<?php unset($__componentOriginal8cb502d3f923af42b4e6bb1017e285af); ?>
<?php endif; ?>
                </nav>
                <div class="ml-auto flex items-center gap-2">
                    <!-- Global Search Button -->
                    <button id="global-search-btn"
                        class="flex items-center gap-2 px-4 py-2 rounded-lg border border-terminal-border bg-terminal-card font-mono text-sm text-muted-foreground hover:border-accent-orange transition-all">
                        <span class="text-accent-green">$</span><span>find</span>
                        <kbd class="ml-4 px-1.5 py-0.5 text-xs bg-muted rounded">⌘K</kbd>
                    </button>
                    <!-- Deploy Config Button -->
                    <form method="POST" action="<?php echo e(route('deploy.run')); ?>" class="inline"
                        onsubmit="return confirm('Deploy configuration to Node-RED?');">
                        <?php echo csrf_field(); ?>
                        <button type="submit"
                            class="flex items-center gap-2 px-4 py-2 rounded-lg border border-terminal-border bg-terminal-card font-mono text-sm text-muted-foreground hover:border-accent-green hover:text-accent-green transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>deploy</span>
                        </button>
                    </form>
                    <!-- Theme Toggle -->
                    <button x-on:click="dark = !dark" class="p-2 rounded-lg hover:bg-muted transition-colors"
                        aria-label="Toggle theme">
                        <svg x-show="dark" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"
                                clip-rule="evenodd" />
                        </svg>
                        <svg x-show="!dark" x-cloak class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <!-- Global Search Modal -->
        <div id="search-modal"
            class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-start justify-center pt-20 p-4">
            <div
                class="rounded-lg border border-terminal-border bg-terminal-card shadow-2xl max-w-2xl w-full overflow-hidden">
                <div class="flex items-center border-b border-terminal-border px-4">
                    <span class="text-accent-green font-mono">$</span>
                    <input type="text" id="global-search-input" placeholder="find stations, devices, templates..."
                        class="w-full border-0 bg-transparent px-4 py-4 font-mono text-foreground placeholder-muted-foreground focus:outline-none focus:ring-0"
                        autocomplete="off">
                    <button id="close-search-modal"
                        class="text-muted-foreground hover:text-foreground transition-colors">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div id="search-results" class="max-h-96 overflow-y-auto p-2 font-mono text-sm">
                    <div class="text-center text-muted-foreground py-8">
                        Type to search...
                    </div>
                </div>
            </div>
        </div>

        <main class="flex-1">
            <div class="container py-8 md:py-10">
                <?php if(session('success')): ?>
                    <?php if (isset($component)) { $__componentOriginal3a803714750ba77d4efa39cc23243404 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3a803714750ba77d4efa39cc23243404 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-alert','data' => ['type' => 'success']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-alert'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => 'success']); ?><?php echo e(session('success')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3a803714750ba77d4efa39cc23243404)): ?>
<?php $attributes = $__attributesOriginal3a803714750ba77d4efa39cc23243404; ?>
<?php unset($__attributesOriginal3a803714750ba77d4efa39cc23243404); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3a803714750ba77d4efa39cc23243404)): ?>
<?php $component = $__componentOriginal3a803714750ba77d4efa39cc23243404; ?>
<?php unset($__componentOriginal3a803714750ba77d4efa39cc23243404); ?>
<?php endif; ?>
                <?php endif; ?>

                <?php if(session('error')): ?>
                    <?php if (isset($component)) { $__componentOriginal3a803714750ba77d4efa39cc23243404 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3a803714750ba77d4efa39cc23243404 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.terminal-alert','data' => ['type' => 'error']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('terminal-alert'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => 'error']); ?><?php echo e(session('error')); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3a803714750ba77d4efa39cc23243404)): ?>
<?php $attributes = $__attributesOriginal3a803714750ba77d4efa39cc23243404; ?>
<?php unset($__attributesOriginal3a803714750ba77d4efa39cc23243404); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3a803714750ba77d4efa39cc23243404)): ?>
<?php $component = $__componentOriginal3a803714750ba77d4efa39cc23243404; ?>
<?php unset($__componentOriginal3a803714750ba77d4efa39cc23243404); ?>
<?php endif; ?>
                <?php endif; ?>

                <?php echo $__env->yieldContent('content'); ?>
            </div>
        </main>

        <!-- Terminal-style Footer -->
        <footer class="border-t border-terminal-border py-6">
            <div class="container flex flex-col items-center justify-between gap-4 md:flex-row">
                <p class="text-sm text-muted-foreground font-mono">
                    <span class="text-accent-green">$</span> ~/simulator <span
                        class="text-muted-foreground/50">v4.16</span>
                </p>
                <p class="text-xs text-muted-foreground font-mono">
                    Node-RED Simulator
                </p>
            </div>
        </footer>
    </div>

    <!-- Global Search Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchBtn = document.getElementById('global-search-btn');
            const searchModal = document.getElementById('search-modal');
            const searchInput = document.getElementById('global-search-input');
            const searchResults = document.getElementById('search-results');
            const closeBtn = document.getElementById('close-search-modal');

            if (!searchBtn || !searchModal) return;

            // Open modal
            function openSearch() {
                searchModal.classList.remove('hidden');
                setTimeout(() => searchInput.focus(), 100);
            }

            // Close modal
            function closeSearch() {
                searchModal.classList.add('hidden');
                searchInput.value = '';
                searchResults.innerHTML = '<div class="text-center text-muted-foreground py-8">Type to search...</div>';
            }

            searchBtn.addEventListener('click', openSearch);
            closeBtn.addEventListener('click', closeSearch);

            // Close on Escape
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !searchModal.classList.contains('hidden')) {
                    closeSearch();
                }
                // Open on Cmd+K / Ctrl+K
                if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                    e.preventDefault();
                    if (searchModal.classList.contains('hidden')) {
                        openSearch();
                    } else {
                        closeSearch();
                    }
                }
            });

            // Close on backdrop click
            searchModal.addEventListener('click', function (e) {
                if (e.target === searchModal) {
                    closeSearch();
                }
            });

            // Search functionality
            let searchTimeout;
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                const query = this.value.trim();

                if (query.length < 2) {
                    searchResults.innerHTML = '<div class="text-center text-muted-foreground py-8">Type to search...</div>';
                    return;
                }

                searchResults.innerHTML = '<div class="text-center text-muted-foreground py-8"><span class="animate-pulse">Searching...</span></div>';

                searchTimeout = setTimeout(async function () {
                    try {
                        const response = await fetch(`/api/search?q=${encodeURIComponent(query)}`);
                        const data = await response.json();

                        // Merge all result types into a flat list
                        const results = [];
                        if (data.stations) data.stations.forEach(s => results.push({
                            url: s.url, name: s.station_name, type: 'station', subtitle: s.station_id
                        }));
                        if (data.devices) data.devices.forEach(d => results.push({
                            url: d.url, name: d.device_name, type: 'device', subtitle: d.commu_id
                        }));
                        if (data.templates) data.templates.forEach(t => results.push({
                            url: t.url, name: t.template_name, type: 'template', subtitle: t.template_id
                        }));

                        if (results.length > 0) {
                            searchResults.innerHTML = results.map(item => `
                            <a href="${item.url}" class="block px-4 py-3 rounded-lg hover:bg-muted transition-colors">
                                <div class="flex items-center gap-3">
                                    <span class="text-accent-orange">${item.type === 'station' ? '◉' : item.type === 'device' ? '◎' : '◇'}</span>
                                    <div>
                                        <div class="font-medium text-foreground">${item.name}</div>
                                        <div class="text-xs text-muted-foreground">${item.type}${item.subtitle ? ' • ' + item.subtitle : ''}</div>
                                    </div>
                                </div>
                            </a>
                        `).join('');
                        } else {
                            searchResults.innerHTML = '<div class="text-center text-muted-foreground py-8">No results found</div>';
                        }
                    } catch (error) {
                        searchResults.innerHTML = '<div class="text-center text-destructive py-8">Search error</div>';
                    }
                }, 300);
            });
        });
    </script>
</body>

</html>
<?php /**PATH /Users/switchaphon/Documents/_VIBE_CODING_/nodered-simulator/web-ui/resources/views/layouts/app.blade.php ENDPATH**/ ?>