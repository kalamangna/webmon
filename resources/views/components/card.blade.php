@props([
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-hairline bg-surface-card'.($padded ? ' p-4' : '')]) }}>
    {{ $slot }}
</div>
