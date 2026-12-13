@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'bg-slate-100 text-slate-800 hover:bg-slate-200 focus-visible:ring-slate-200',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-200',
        'ghost' => 'bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-200',
        'outline' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-slate-200',
        default => 'bg-blue-600 text-white shadow-sm hover:bg-blue-700 focus-visible:ring-blue-200',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-2.5 py-1.5 text-xs',
        'lg' => 'px-4 py-2.5 text-sm',
        default => 'px-3.5 py-2 text-sm',
    };

    $classes = 'inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60 '
        .$variantClasses.' '.$sizeClasses;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
        @endif
        {{ $slot }}
    </button>
@endif
