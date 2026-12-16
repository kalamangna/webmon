@props([
    'status' => null,
    'size' => 'sm',
])

@php
    $badge = match ($status) {
        'online' => [
            'label' => 'Online',
            'dot' => 'bg-emerald-500 dark:bg-emerald-400',
            'class' => 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-800/70 dark:text-zinc-200',
        ],
        'waf_protected' => [
            'label' => 'Dilindungi WAF',
            'dot' => 'bg-sky-500 dark:bg-sky-400',
            'class' => 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-800/70 dark:text-zinc-200',
        ],
        'degraded' => [
            'label' => 'Lambat',
            'dot' => 'bg-amber-500 dark:bg-amber-400',
            'class' => 'border-amber-200/80 bg-amber-50/80 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300',
        ],
        'offline' => [
            'label' => 'Gangguan',
            'dot' => 'bg-rose-500 dark:bg-rose-400',
            'class' => 'border-rose-200/80 bg-rose-50/80 text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300',
        ],
        'unregistered' => [
            'label' => 'Belum Aktif',
            'dot' => 'bg-zinc-400 dark:bg-zinc-500',
            'class' => 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-800/70 dark:text-zinc-400',
        ],
        default => [
            'label' => 'Belum Dicek',
            'dot' => 'bg-zinc-400 dark:bg-zinc-500',
            'class' => 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-800/70 dark:text-zinc-400',
        ],
    };

    $sizeClass = $size === 'md' ? 'px-2.5 py-1 text-xs' : 'px-2 py-0.5 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border font-medium {$sizeClass} {$badge['class']}"]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $badge['dot'] }}" aria-hidden="true"></span>
    {{ $badge['label'] }}
</span>
