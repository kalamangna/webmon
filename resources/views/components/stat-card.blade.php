@props([
    'label',
    'value',
    'hint' => null,
    'href' => null,
    'variant' => 'default',
])

@php
    $valueColor = match ($variant) {
        'success' => 'text-status-success',
        'danger' => 'text-status-danger',
        'warning' => 'text-status-warning',
        'info' => 'text-status-info',
        default => 'text-ink-primary',
    };

    $baseClass = 'block rounded-xl border border-hairline bg-surface-card p-4';
    $interactiveClass = $href
        ? ' transition-colors duration-150 hover:border-zinc-300 focus:outline-none focus:ring-2 focus:ring-accent dark:hover:border-zinc-700'
        : '';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClass.$interactiveClass]) }}>
        <p class="text-xs font-medium text-ink-muted">{{ $label }}</p>
        <p class="mt-2 text-2xl font-medium tabular-nums {{ $valueColor }}">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs tabular-nums text-ink-muted">{{ $hint }}</p>
        @endif
    </a>
@else
    <div {{ $attributes->merge(['class' => $baseClass]) }}>
        <p class="text-xs font-medium text-ink-muted">{{ $label }}</p>
        <p class="mt-2 text-2xl font-medium tabular-nums {{ $valueColor }}">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs tabular-nums text-ink-muted">{{ $hint }}</p>
        @endif
    </div>
@endif
