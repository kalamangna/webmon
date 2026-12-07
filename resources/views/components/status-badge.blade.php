@props([
    'status' => null,
    'size' => 'sm',
])

@php
    $badge = match ($status) {
        'online' => ['label' => 'Online', 'class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'],
        'waf_protected' => ['label' => 'Dilindungi WAF', 'class' => 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300'],
        'degraded' => ['label' => 'Lambat', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
        'offline' => ['label' => 'Gangguan', 'class' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'],
        'unregistered' => ['label' => 'Belum Aktif', 'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
        default => ['label' => 'Belum Dicek', 'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
    };

    $sizeClass = $size === 'md' ? 'px-3 py-1 text-sm' : 'px-2.5 py-1 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center whitespace-nowrap rounded-full font-semibold {$sizeClass} {$badge['class']}"]) }}>
    {{ $badge['label'] }}
</span>
