@props(['title' => 'untitled', 'status' => 'ready', 'linkable' => false])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-terminal-border bg-terminal-card']) }}>
  {{-- Traffic Lights Header --}}
  <div class="flex items-center gap-2 px-4 py-3 border-b border-terminal-border">
    <x-traffic-lights />
    <span
      class="font-mono text-sm font-bold text-foreground {{ $linkable ? 'group-hover:text-accent-orange transition-colors' : '' }}">{{ $title }}</span>
    @if($status)
      @php
        $statusColor = match ($status) {
          'offline', 'error', 'disabled' => 'text-destructive',
          'warning', 'editing' => 'text-accent-orange',
          default => 'text-accent-green',
        };
      @endphp
      <span class="ml-auto text-xs {{ $statusColor }} font-mono">{{ $status }}</span>
    @endif
  </div>

  {{-- Body with Optional Line Numbers --}}
  <div class="flex">
    @if(isset($lineNumbers))
      <div
        class="py-4 px-2 text-right text-muted-foreground/50 font-mono text-sm select-none border-r border-terminal-border/50"
        role="presentation">
        {{ $lineNumbers }}
      </div>
    @endif
    <div class="py-4 px-4 flex-1 font-mono text-sm">
      {{ $slot }}
    </div>
  </div>

  {{-- Optional Footer --}}
  @if(isset($footer))
    <div class="px-4 py-3 border-t border-terminal-border">
      {{ $footer }}
    </div>
  @endif
</div>
