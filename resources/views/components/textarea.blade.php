@props([
    'name',
    'label' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
    'id' => null,
    'rows' => 4,
])

@php
    $textareaId = $id ?? $name;
    $hasError = $errors->has($name);
    $describedBy = $hasError ? $textareaId.'-error' : ($hint ? $textareaId.'-hint' : null);
    $classes = 'w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2 '
        .($hasError
            ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
            : 'border-slate-300 focus:border-blue-500 focus:ring-blue-100');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $textareaId }}" class="block text-sm font-medium text-slate-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >{{ old($name, $value) }}</textarea>

    @if ($hint && ! $hasError)
        <p id="{{ $textareaId }}-hint" class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $textareaId }}-error" class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
