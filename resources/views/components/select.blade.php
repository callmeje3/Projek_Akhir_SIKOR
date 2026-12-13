@props([
    'name',
    'label' => null,
    'hint' => null,
    'required' => false,
    'id' => null,
    'placeholder' => null,
])

@php
    $selectId = $id ?? $name;
    $hasError = $errors->has($name);
    $describedBy = $hasError ? $selectId.'-error' : ($hint ? $selectId.'-hint' : null);
    $classes = 'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:ring-2 '
        .($hasError
            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
            : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @required($required)
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        {{ $slot }}
    </select>

    @if ($hint && ! $hasError)
        <p id="{{ $selectId }}-hint" class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $selectId }}-error" class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
