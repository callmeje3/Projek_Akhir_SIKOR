@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $variants = [
        'success' => [
            'wrapper' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'icon' => 'text-emerald-500',
            'iconName' => 'check',
            'role' => 'status',
        ],
        'error' => [
            'wrapper' => 'border-red-200 bg-red-50 text-red-800',
            'icon' => 'text-red-500',
            'iconName' => 'warning',
            'role' => 'alert',
        ],
        'warning' => [
            'wrapper' => 'border-amber-200 bg-amber-50 text-amber-900',
            'icon' => 'text-amber-500',
            'iconName' => 'warning',
            'role' => 'alert',
        ],
        'info' => [
            'wrapper' => 'border-sky-200 bg-sky-50 text-sky-800',
            'icon' => 'text-sky-500',
            'iconName' => 'document',
            'role' => 'status',
        ],
    ];

    $style = $variants[$variant] ?? $variants['info'];
    $classes = 'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm '.$style['wrapper'];
@endphp

<div role="{{ $style['role'] }}" data-alert {{ $attributes->merge(['class' => $classes]) }}>
    <x-icon :name="$style['iconName']" class="mt-0.5 h-4 w-4 shrink-0 {{ $style['icon'] }}" />

    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif

        <div @class(['text-sm', 'mt-1' => $title])>{{ $slot }}</div>
    </div>

    @if ($dismissible)
        <button
            type="button"
            data-alert-close
            class="-mr-1 -mt-1 rounded-lg p-1 opacity-70 transition hover:bg-black/5 hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-current"
        >
            <x-icon name="close" class="h-4 w-4" />
            <span class="sr-only">Tutup notifikasi</span>
        </button>
    @endif
</div>
