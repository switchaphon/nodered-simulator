<!DOCTYPE html>
<html lang="en" x-data="{ dark: document.documentElement.classList.contains('dark') }" x-init="$watch('dark', val => {
        localStorage.setItem('theme', val ? 'dark' : 'light');
        document.documentElement.classList.toggle('dark', val);
      })" :class="{ 'dark': dark }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Node-RED Configuration Manager')</title>
    <link rel="preload" href="/fonts/JetBrainsMono-Regular.woff2" as="font" type="font/woff2" crossorigin>
    <script>
        if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark');
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-background font-sans antialiased">
    <div class="relative flex min-h-screen flex-col">
        <!-- Terminal-style Header -->
        <header class="sticky top-0 z-50 border-b border-terminal-border bg-background/95 backdrop-blur-md">
            <div class="container flex h-14 items-center gap-4">
                <a href="{{ route('stations.index') }}" class="flex items-center gap-2 font-mono">
                    <span class="text-accent-green">●</span>
                    <span class="text-muted-foreground text-sm">ready</span>
                    <span class="font-bold">~/NodeRED Simulator</span>
                    <span class="animate-pulse text-muted-foreground">▊</span>
                </a>
                <nav class="hidden md:flex items-center gap-2 ml-8">
                    <x-command-button :href="route('stations.index')" :active="request()->routeIs('stations.*')">cd
                        /stations</x-command-button>
                    <x-command-button :href="route('devices.index')" :active="request()->routeIs('devices.*')">cd
                        /devices</x-command-button>
                    <x-command-button :href="route('templates.index')" :active="request()->routeIs('templates.*')">cd
                        /templates</x-command-button>
                </nav>
                <div class="ml-auto flex items-center gap-2">
                    <!-- Global Search Button -->
                    <button id="global-search-btn"
                        class="flex items-center gap-2 px-4 py-2 rounded-lg border border-terminal-border bg-terminal-card font-mono text-sm text-muted-foreground hover:border-accent-orange transition-all">
                        <span class="text-accent-green">$</span><span>find</span>
                        <kbd class="ml-4 px-1.5 py-0.5 text-xs bg-muted rounded">⌘K</kbd>
                    </button>
                    <!-- Deploy Config Button -->
                    <button id="globalDeployBtn"
                        class="flex items-center gap-2 px-4 py-2 rounded-lg border border-terminal-border bg-terminal-card font-mono text-sm text-muted-foreground hover:border-accent-green hover:text-accent-green transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>deploy</span>
                    </button>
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
                @if(session('success'))
                    <x-terminal-alert type="success">{{ session('success') }}</x-terminal-alert>
                @endif

                @if(session('error'))
                    <x-terminal-alert type="error">{{ session('error') }}</x-terminal-alert>
                @endif

                @yield('content')
            </div>
        </main>

        <!-- Terminal-style Footer -->
        <footer class="border-t border-terminal-border py-6">
            <div class="container flex flex-col items-center justify-between gap-4 md:flex-row">
                <p class="text-sm text-muted-foreground font-mono">
                    <span class="text-accent-green">$</span> ~/simulator <span
                        class="text-muted-foreground/50">v{{ config('app.version') }}</span>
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
                            url: s.url, name: s.station_name, type: 'station', subtitle: s.station_code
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

    <!-- Global Deploy Modal -->
    <div id="globalDeployModal"
        class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="rounded-lg border border-terminal-border bg-terminal-card shadow-2xl max-w-5xl w-full p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold font-mono"><span class="text-accent-green">$</span> npm run deploy</h2>
                <div id="globalDeployTimestamp" class="text-sm text-muted-foreground font-mono"></div>
            </div>
            <div id="globalDeployLogs"
                class="bg-background border border-terminal-border rounded-lg p-4 font-mono text-sm space-y-1 max-h-[32rem] overflow-y-auto mb-4">
                <p class="text-muted-foreground">Waiting to start deployment...</p>
            </div>
            <div class="flex justify-end gap-2">
                <button id="globalCloseDeployBtn"
                    class="inline-flex items-center justify-center rounded-lg text-sm font-medium font-mono border border-terminal-border bg-terminal-card hover:bg-muted h-10 px-5 py-2 transition-all">
                    close
                </button>
            </div>
        </div>
    </div>

    <!-- Global Deploy Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const deployBtn = document.getElementById('globalDeployBtn');
            const deployModal = document.getElementById('globalDeployModal');
            const deployLogs = document.getElementById('globalDeployLogs');
            const deployTimestamp = document.getElementById('globalDeployTimestamp');
            const closeBtn = document.getElementById('globalCloseDeployBtn');

            if (!deployBtn || !deployModal) return;

            deployBtn.addEventListener('click', async function () {
                // Show modal
                deployModal.classList.remove('hidden');

                // Set timestamp
                const now = new Date();
                const bangkokTime = new Intl.DateTimeFormat('en-GB', {
                    timeZone: 'Asia/Bangkok',
                    year: 'numeric', month: '2-digit', day: '2-digit',
                    hour: '2-digit', minute: '2-digit', second: '2-digit',
                    hour12: false
                }).format(now);
                deployTimestamp.textContent = `${bangkokTime} (GMT+7)`;
                deployLogs.innerHTML = '<p class="text-accent-orange">Starting deployment...</p>';

                // Disable button
                deployBtn.disabled = true;
                deployBtn.classList.add('opacity-50', 'cursor-not-allowed');

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const response = await fetch('{{ route('deploy.run') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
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
                            deployLogs.innerHTML += data.logs.map(log =>
                                `<p class="text-foreground">${log}</p>`
                            ).join('');
                        }
                        deployLogs.innerHTML += `<p class="text-destructive mt-2">${data.message}</p>`;
                    }
                } catch (error) {
                    deployLogs.innerHTML = `<p class="text-destructive">✗ Error: ${error.message}</p>`;
                } finally {
                    deployBtn.disabled = false;
                    deployBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            });

            closeBtn.addEventListener('click', function () {
                deployModal.classList.add('hidden');
            });

            deployModal.addEventListener('click', function (e) {
                if (e.target === deployModal) {
                    deployModal.classList.add('hidden');
                }
            });
        });
    </script>
</body>

</html>
