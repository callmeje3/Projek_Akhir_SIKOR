@props([
    'href',
    'icon' => null,
    'active' => false,
])

@php
    $classes = 'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition '
        .($active
            ? 'bg-blue-600 text-white shadow-sm'
            : 'text-slate-300 hover:bg-white/10 hover:text-white');

    $iconClasses = 'h-5 w-5 shrink-0 '
        .($active ? 'text-blue-200' : 'text-slate-400 group-hover:text-slate-200');
@endphp

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>
    @if ($icon)
        <x-icon :name="$icon" :class="$iconClasses" />
    @endif

    <span class="truncate">{{ $slot }}</span>
</a>
