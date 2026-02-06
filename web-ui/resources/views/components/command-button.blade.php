@props(['href' => '#', 'active' => false])

<a href="{{ $href }}"
   {{ $attributes->merge([
     'class' => 'inline-flex items-center gap-2 px-4 py-2 rounded-full font-mono text-sm border transition-all ' .
       ($active
         ? 'bg-accent-orange/20 border-accent-orange text-accent-orange'
         : 'border-terminal-border text-muted-foreground hover:border-accent-orange hover:text-accent-orange')
   ]) }}>
  <span class="text-accent-green">$</span>
  {{ $slot }}
</a>
