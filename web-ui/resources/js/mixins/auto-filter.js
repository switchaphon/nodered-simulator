/**
 * Auto-Filter Alpine.js Mixin (P0-3)
 *
 * Provides reusable filter functionality with:
 * - Configurable debounce (default 300ms)
 * - Loading state management
 * - AbortController for stale request cancellation
 * - Error handling with toast notification
 *
 * Usage in Alpine component:
 *
 * <div x-data="{ ...autoFilter('/api/items', { debounce: 300 }) }">
 *   <select x-model="filters.status" @change="applyFilters()">
 *     <option value="">All</option>
 *     <option value="active">Active</option>
 *   </select>
 *   <div x-show="loading">Loading...</div>
 *   <template x-for="item in items">...</template>
 * </div>
 */

window.autoFilter = function (endpoint, options = {}) {
    const debounceMs = options.debounce ?? 300;

    return {
        // State
        items: [],
        filters: {},
        loading: false,
        error: null,

        // Internal
        _debounceTimer: null,
        _abortController: null,

        /**
         * Initialize the filter component
         */
        init() {
            // Load initial data
            this.fetchItems();
        },

        /**
         * Apply filters with debounce
         */
        applyFilters() {
            // Clear previous debounce timer
            if (this._debounceTimer) {
                clearTimeout(this._debounceTimer);
            }

            // Set new debounce timer
            this._debounceTimer = setTimeout(() => {
                this.fetchItems();
            }, debounceMs);
        },

        /**
         * Fetch items from API with current filters
         */
        async fetchItems() {
            // Cancel any pending request
            if (this._abortController) {
                this._abortController.abort();
            }

            // Create new abort controller for this request
            this._abortController = new AbortController();

            // Set loading state
            this.loading = true;
            this.error = null;

            try {
                // Build query string from filters
                const params = new URLSearchParams();
                Object.entries(this.filters).forEach(([key, value]) => {
                    if (value !== "" && value !== null && value !== undefined) {
                        params.append(key, value);
                    }
                });

                const url = params.toString()
                    ? `${endpoint}?${params}`
                    : endpoint;

                const response = await fetch(url, {
                    signal: this._abortController.signal,
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                });

                if (!response.ok) {
                    throw new Error(
                        `HTTP ${response.status}: ${response.statusText}`,
                    );
                }

                const data = await response.json();
                this.items = data.data ?? data;
            } catch (err) {
                // Ignore abort errors (expected when cancelling stale requests)
                if (err.name === "AbortError") {
                    return;
                }

                // Set error state
                this.error = err.message;

                // Show toast notification if available
                if (window.showToast) {
                    window.showToast("error", `Filter error: ${err.message}`);
                } else {
                    console.error("Auto-filter error:", err);
                }
            } finally {
                this.loading = false;
            }
        },

        /**
         * Reset all filters and reload
         */
        resetFilters() {
            this.filters = {};
            this.fetchItems();
        },
    };
};
