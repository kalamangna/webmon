@props([
    'status' => null,
    'size' => 'sm',
])

@php
    $badge = match ($status) {
        'online' => ['label' => 'Online', 'class' => 'border border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/80 dark:bg-emerald-950/70 dark:text-emerald-300'],
        'waf_protected' => ['label' => 'Dilindungi WAF', 'class' => 'border border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900/80 dark:bg-sky-950/70 dark:text-sky-300'],
        'degraded' => ['label' => 'Lambat', 'class' => 'border border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/80 dark:bg-amber-950/70 dark:text-amber-300'],
        'offline' => ['label' => 'Gangguan', 'class' => 'border border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/80 dark:bg-rose-950/70 dark:text-rose-300'],
        'unregistered' => ['label' => 'Belum Aktif', 'class' => 'border border-hairline bg-surface-subtle text-ink-secondary'],
        default => ['label' => 'Belum Dicek', 'class' => 'border border-hairline bg-surface-subtle text-ink-secondary'],
    };

    $sizeClass = $size === 'md' ? 'px-3 py-1 text-sm' : 'px-2.5 py-0.5 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full font-semibold {$sizeClass} {$badge['class']}"]) }}>
    {{ $badge['label'] }}
</span>
