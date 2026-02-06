@props(['type' => 'success'])

@php
$styles = [
  'success' => 'border-accent-green/30 bg-accent-green/5 text-accent-green',
  'error' => 'border-destructive/30 bg-destructive/5 text-destructive',
  'warning' => 'border-yellow-500/30 bg-yellow-500/5 text-yellow-600 dark:text-yellow-400',
];
$icons = [
  'success' => '✓',
  'error' => '✗',
  'warning' => '⚠',
];
@endphp

<div {{ $attributes->merge(['class' => 'mb-6 rounded-lg border px-4 py-3 font-mono text-sm ' . ($styles[$type] ?? $styles['success'])]) }}>
  <span class="mr-2">{{ $icons[$type] ?? '●' }}</span>{{ $slot }}
</div>
