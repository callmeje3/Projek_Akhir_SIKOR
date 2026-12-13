@props([
    'label',
    'value',
    'icon' => 'wallet',
    'tone' => 'blue',
    'hint' => null,
    'valueClass' => 'truncate text-2xl',
])

@php
    $tones = [
        'blue' => 'bg-blue-50 text-blue-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'red' => 'bg-red-50 text-red-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
            <p class="mt-2 font-bold tracking-tight text-slate-900 {{ $valueClass }}">{{ $value }}</p>

            @if ($hint)
                <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
            @endif
        </div>

        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['blue'] }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>
</div>
