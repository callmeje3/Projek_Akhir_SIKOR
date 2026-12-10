@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $variants = [
        'neutral' => 'bg-slate-100 text-slate-700',
        'success' => 'bg-emerald-100 text-emerald-700',
        'warning' => 'bg-amber-100 text-amber-800',
        'danger' => 'bg-red-100 text-red-700',
        'info' => 'bg-sky-100 text-sky-700',
        'blue' => 'bg-blue-100 text-blue-700',
        'purple' => 'bg-violet-100 text-violet-700',
    ];

    $dotColors = [
        'neutral' => 'bg-slate-400',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'info' => 'bg-sky-500',
        'blue' => 'bg-blue-500',
        'purple' => 'bg-violet-500',
    ];

    $classes = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold '
        .($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotColors[$variant] ?? $dotColors['neutral'] }}" aria-hidden="true"></span>
    @endif

    {{ $slot }}
</span>
