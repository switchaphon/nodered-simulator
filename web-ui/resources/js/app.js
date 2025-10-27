import './bootstrap';

// Dark mode toggle
document.addEventListener('DOMContentLoaded', () => {
    // Check for saved theme preference or default to light mode
    const theme = localStorage.getItem('theme') || 'light';

    if (theme === 'dark') {
        document.documentElement.classList.add('dark');
    }

    // Theme toggle functionality
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark');

            const isDark = document.documentElement.classList.contains('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');

            // Update button icon
            updateThemeIcon(isDark);
        });
    }

    // Update icon on page load
    updateThemeIcon(theme === 'dark');

    // Global Search Functionality
    initGlobalSearch();
});

function updateThemeIcon(isDark) {
    const sunIcon = document.getElementById('sun-icon-toggle');
    const moonIcon = document.getElementById('moon-icon-toggle');
    const toggleSwitch = document.getElementById('toggle-switch');

    if (sunIcon && moonIcon && toggleSwitch) {
        if (isDark) {
            // Dark mode: show moon icon, hide sun icon
            sunIcon.classList.add('hidden');
            moonIcon.classList.remove('hidden');
            // Move toggle to the right
            toggleSwitch.classList.remove('translate-x-1');
            toggleSwitch.classList.add('translate-x-7');
        } else {
            // Light mode: show sun icon, hide moon icon
            sunIcon.classList.remove('hidden');
            moonIcon.classList.add('hidden');
            // Move toggle to the left
            toggleSwitch.classList.remove('translate-x-7');
            toggleSwitch.classList.add('translate-x-1');
        }
    }
}

function initGlobalSearch() {
    const searchBtn = document.getElementById('global-search-btn');
    const searchModal = document.getElementById('search-modal');
    const searchInput = document.getElementById('global-search-input');
    const searchResults = document.getElementById('search-results');
    const closeBtn = document.getElementById('close-search-modal');

    if (!searchBtn || !searchModal || !searchInput || !searchResults) return;

    let searchTimeout;

    // Open search modal
    function openSearchModal() {
        searchModal.classList.remove('hidden');
        setTimeout(() => searchInput.focus(), 100);
    }

    // Close search modal
    function closeSearchModal() {
        searchModal.classList.add('hidden');
        searchInput.value = '';
        searchResults.innerHTML = '<div class="text-center text-gray-500 dark:text-gray-400 py-8">Type to search...</div>';
    }

    // Search button click
    searchBtn.addEventListener('click', openSearchModal);

    // Close button click
    if (closeBtn) {
        closeBtn.addEventListener('click', closeSearchModal);
    }

    // Close on outside click
    searchModal.addEventListener('click', (e) => {
        if (e.target === searchModal) {
            closeSearchModal();
        }
    });

    // Keyboard shortcut (Cmd/Ctrl + K)
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            openSearchModal();
        }
        // Close on Escape
        if (e.key === 'Escape' && !searchModal.classList.contains('hidden')) {
            closeSearchModal();
        }
    });

    // Search input
    searchInput.addEventListener('input', (e) => {
        const query = e.target.value.trim();

        clearTimeout(searchTimeout);

        if (query.length < 2) {
            searchResults.innerHTML = '<div class="text-center text-gray-500 dark:text-gray-400 py-8">Type at least 2 characters to search...</div>';
            return;
        }

        searchResults.innerHTML = '<div class="text-center text-gray-500 dark:text-gray-400 py-8">Searching...</div>';

        searchTimeout = setTimeout(() => {
            performSearch(query);
        }, 300);
    });

    async function performSearch(query) {
        try {
            const response = await fetch(`/api/search?q=${encodeURIComponent(query)}`);
            const data = await response.json();

            renderSearchResults(data);
        } catch (error) {
            searchResults.innerHTML = '<div class="text-center text-red-500 py-8">Error performing search</div>';
            console.error('Search error:', error);
        }
    }

    function renderSearchResults(data) {
        const { stations, devices, templates } = data;
        const hasResults = stations.length > 0 || devices.length > 0 || templates.length > 0;

        if (!hasResults) {
            searchResults.innerHTML = '<div class="text-center text-gray-500 dark:text-gray-400 py-8">No results found</div>';
            return;
        }

        let html = '';

        // Stations
        if (stations.length > 0) {
            html += '<div class="mb-4">';
            html += '<div class="px-3 py-2 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Stations</div>';
            stations.forEach(station => {
                html += `
                    <a href="${station.url}" class="block px-3 py-2 hover:bg-gray-100 dark:hover:bg-zinc-800 rounded-md">
                        <div class="flex items-start justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-900 dark:text-white truncate">${escapeHtml(station.station_name)}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 font-mono">${escapeHtml(station.station_id)}</div>
                            </div>
                            <div class="text-xs text-gray-400 ml-2">${escapeHtml(station.updated_at)}</div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        // Devices
        if (devices.length > 0) {
            html += '<div class="mb-4">';
            html += '<div class="px-3 py-2 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Devices</div>';
            devices.forEach(device => {
                html += `
                    <a href="${device.url}" class="block px-3 py-2 hover:bg-gray-100 dark:hover:bg-zinc-800 rounded-md">
                        <div class="flex items-start justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-900 dark:text-white truncate">${escapeHtml(device.device_name || device.device_id)}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    <span class="font-mono">${escapeHtml(device.commu_id)}</span>
                                    <span class="mx-1">•</span>
                                    <span>${escapeHtml(device.station_name)}</span>
                                </div>
                            </div>
                            <div class="text-xs text-gray-400 ml-2">${escapeHtml(device.updated_at)}</div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        // Templates
        if (templates.length > 0) {
            html += '<div class="mb-4">';
            html += '<div class="px-3 py-2 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Templates</div>';
            templates.forEach(template => {
                html += `
                    <a href="${template.url}" class="block px-3 py-2 hover:bg-gray-100 dark:hover:bg-zinc-800 rounded-md">
                        <div class="flex items-start justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-900 dark:text-white truncate">${escapeHtml(template.template_name)}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 font-mono">${escapeHtml(template.template_id)}</div>
                            </div>
                            <div class="text-xs text-gray-400 ml-2">${escapeHtml(template.updated_at)}</div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        searchResults.innerHTML = html;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}
