@props([
    'variant' => 'secondary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'bg-accent text-white hover:bg-accent-hover',
        'ghost' => 'text-ink-secondary hover:bg-surface-raised hover:text-ink-primary',
        default => 'border border-control-border bg-surface-card text-ink-primary hover:bg-surface-raised',
    };

    $sizeClass = match ($size) {
        'sm' => 'h-9 px-3 text-xs',
        default => 'h-10 px-4 text-sm',
    };

    $baseClass = "inline-flex items-center justify-center gap-1.5 rounded-lg font-medium transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-accent {$sizeClass} {$variantClass}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClass]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $baseClass]) }}>
        {{ $slot }}
    </button>
@endif
