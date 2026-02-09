@props([
    'variant' => 'neutral',
    'size' => 'sm',
])
@php
    // Variant color mappings
    $variantClasses = [
        'neutral' => 'bg-muted text-foreground border-terminal-border',
        'success' => 'bg-green-500/20 text-green-600 dark:text-green-400 border-green-500/30',
        'warning' => 'bg-amber-500/20 text-amber-600 dark:text-amber-400 border-amber-500/30',
        'error' => 'bg-red-500/20 text-red-600 dark:text-red-400 border-red-500/30',
        'primary' => 'bg-accent-orange/20 text-accent-orange border-accent-orange/30',
    ];

    // Size mappings
    $sizeClasses = [
        'xs' => 'px-1.5 py-0.5 text-xs',
        'sm' => 'px-2 py-0.5 text-xs',
        'md' => 'px-2.5 py-1 text-sm',
    ];

    $variant = $variantClasses[$variant] ?? $variantClasses['neutral'];
    $size = $sizeClasses[$size] ?? $sizeClasses['sm'];
@endphp

    
<span {{ $attributes->merge([
    'class' => "inline-flex items-center gap-1 rounded-full border font-mono {$variant} {$size}"
]) }}>
    {{ $slot }}
</span>
