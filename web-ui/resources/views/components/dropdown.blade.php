@props(['name', 'selected' => '', 'options' => [], 'placeholder' => 'Select...', 'autoSubmit' => false, 'minWidth' => null])

<div x-data="{
        open: false,
        selected: '{{ old($name, $selected) }}',
        autoSubmit: {{ $autoSubmit ? 'true' : 'false' }},
        getLabel(value) {
            const option = {{ Js::from($options) }}.find(opt => opt.value == value);
            return option ? option.label : '{{ $placeholder }}';
        },
        selectOption(value) {
            this.selected = value;
            this.open = false;
            if (this.autoSubmit) {
                this.$nextTick(() => {
                    const form = this.$el.closest('form');
                    if (form) {
                        form.querySelectorAll('input[type=hidden]').forEach(input => {
                            if (input.value === '') {
                                input.removeAttribute('name');
                            }
                        });
                        form.submit();
                    }
                });
            }
        }
    }" x-cloak @click.away="open = false" class="relative" @if($minWidth) style="min-width: {{ $minWidth }}" @endif>
    <!-- Hidden Input -->
    <input type="hidden" name="{{ $name }}" :value="selected">

    <!-- Dropdown Button -->
    <button type="button" @click="open = !open"
        class="appearance-none w-full rounded-lg border border-terminal-border bg-background pl-4 pr-10 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-accent-orange/50 transition-colors cursor-pointer hover:border-muted-foreground/50 text-left whitespace-nowrap"
        :class="{ 'ring-2 ring-accent-orange/50': open }">
        <span x-text="getLabel(selected)"></span>
    </button>

    <!-- Chevron Icon -->
    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
        <svg class="h-4 w-4 text-muted-foreground transition-transform duration-200" :class="{ 'rotate-180': open }"
            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                clip-rule="evenodd" />
        </svg>
    </div>

    <!-- Dropdown Panel -->
    <div x-show="open" x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-50 mt-1 w-full rounded-lg border border-terminal-border bg-card shadow-lg overflow-hidden"
        @if($minWidth) style="min-width: {{ $minWidth }}" @endif style="display: none;">
        <div class="py-1 max-h-60 overflow-auto">
            @foreach($options as $option)
                <button type="button" @click="selectOption('{{ $option['value'] }}')"
                    class="w-full text-left px-4 py-2.5 text-sm font-mono transition-colors hover:bg-muted focus:bg-muted focus:outline-none whitespace-nowrap"
                    :class="{ 'bg-muted': selected === '{{ $option['value'] }}' }">
                    <span class="block">{{ $option['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>
</div>
