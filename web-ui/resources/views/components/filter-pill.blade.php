@props(['active' => false, 'value' => '', 'name' => 'filter'])

<button type="button"
        x-on:click="{{ $name }} = '{{ $value }}'"
        :class="{{ $name }} === '{{ $value }}'
          ? 'bg-accent-orange text-white border-accent-orange'
          : 'bg-transparent text-muted-foreground border-terminal-border hover:border-accent-orange'"
        class="px-4 py-1.5 rounded-full text-sm font-medium border transition-all font-mono">
  {{ $slot }}
</button>
