@props([
    'name' => 'items',
    'options' => [],
    'selected' => [],
    'placeholder' => 'Select options...',
    'id' => null,
])

@php
    $componentId = $id ?? 'multiselect-' . uniqid();
    $selectedArray = is_array($selected) ? $selected : (is_string($selected) ? explode(',', $selected) : []);
    $selectedArray = array_filter(array_map('trim', $selectedArray));
@endphp

<div 
    x-data="{
        open: false,
        options: @js($options),
        selected: @js($selectedArray),
        search: '',
        
        toggle() {
            this.open = !this.open;
        },
        
        close() {
            this.open = false;
            this.search = '';
        },
        
        isSelected(option) {
            return this.selected.includes(option);
        },
        
        toggleOption(option) {
            if (this.isSelected(option)) {
                this.selected = this.selected.filter(s => s !== option);
            } else {
                this.selected.push(option);
            }
        },
        
        removeOption(option) {
            this.selected = this.selected.filter(s => s !== option);
        },
        
        get filteredOptions() {
            if (!this.search) return this.options;
            return this.options.filter(opt => 
                opt.toLowerCase().includes(this.search.toLowerCase())
            );
        },
        
        get displayValue() {
            if (this.selected.length === 0) return '';
            return this.selected.join(', ');
        }
    }"
    @click.away="close()"
    @keydown.escape.window="close()"
    class="relative w-full max-w-full box-border"
    id="{{ $componentId }}"
>
    {{-- Hidden input for form submission --}}
    <input type="hidden" name="{{ $name }}" :value="selected.join(',')" />
    
    {{-- Trigger button --}}
    <button
        type="button"
        @click="toggle()"
        class="w-full flex items-center justify-between gap-2 px-3 py-2 text-left font-mono text-sm
               bg-card border border-terminal-border rounded-md
               hover:border-hover-border focus:outline-none focus:ring-2 focus:ring-accent-orange
               transition-colors"
        :aria-expanded="open"
        aria-haspopup="listbox"
    >
        <span class="flex-1 truncate" x-text="selected.length ? displayValue : '{{ $placeholder }}'">
            {{ $placeholder }}
        </span>
        <svg 
            class="w-4 h-4 text-muted-foreground transition-transform" 
            :class="{ 'rotate-180': open }"
            fill="none" 
            stroke="currentColor" 
            viewBox="0 0 24 24"
        >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>
    
    {{-- Selected chips display --}}
    <div x-show="selected.length > 0" class="flex flex-wrap gap-1 mt-2 max-h-24 overflow-y-auto">
        <template x-for="item in selected" :key="item">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-mono rounded-full
                        bg-accent-orange/20 text-accent-orange border border-accent-orange/30">
                <span x-text="item"></span>
                <button 
                    type="button" 
                    @click.stop="removeOption(item)"
                    class="hover:text-destructive focus:outline-none"
                    aria-label="Remove"
                >
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </span>
        </template>
    </div>
    
    {{-- Dropdown panel --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-50 mt-1 w-full bg-card border border-terminal-border rounded-md shadow-lg
               max-h-60 overflow-auto"
        role="listbox"
        :aria-multiselectable="true"
    >
        {{-- Search input --}}
        <div class="sticky top-0 p-2 bg-card border-b border-terminal-border">
            <input
                type="text"
                x-model="search"
                placeholder="Search..."
                class="w-full px-2 py-1 text-sm font-mono bg-background border border-terminal-border rounded
                       focus:outline-none focus:ring-1 focus:ring-accent-orange"
                @click.stop
            />
        </div>
        
        {{-- Options list --}}
        <ul class="py-1">
            <template x-for="option in filteredOptions" :key="option">
                <li
                    @click="toggleOption(option)"
                    class="flex items-center gap-2 px-3 py-2 text-sm font-mono cursor-pointer
                           hover:bg-muted transition-colors"
                    :class="{ 'bg-accent-orange/10': isSelected(option) }"
                    role="option"
                    :aria-selected="isSelected(option)"
                >
                    {{-- Checkbox indicator --}}
                    <span 
                        class="flex-shrink-0 w-4 h-4 border rounded flex items-center justify-center
                               transition-colors"
                        :class="isSelected(option) 
                            ? 'bg-accent-orange border-accent-orange text-white' 
                            : 'border-terminal-border'"
                    >
                        <svg x-show="isSelected(option)" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <span x-text="option"></span>
                </li>
            </template>
            
            {{-- No results --}}
            <li 
                x-show="filteredOptions.length === 0" 
                class="px-3 py-2 text-sm text-muted-foreground font-mono"
            >
                No options found
            </li>
        </ul>
    </div>
</div>
