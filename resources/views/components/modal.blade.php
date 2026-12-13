@props([
    'id',
    'title' => null,
    'maxWidth' => 'max-w-lg',
    'description' => null,
])

<dialog
    id="{{ $id }}"
    data-modal
    aria-labelledby="{{ $id }}-title"
    @if ($description) aria-describedby="{{ $id }}-description" @endif
    {{ $attributes->merge(['class' => 'max-h-[calc(100vh-2rem)] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-900/60 '.$maxWidth]) }}
>
    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 id="{{ $id }}-title" class="m-0 text-base font-semibold text-slate-900">{{ $title }}</h2>
            @if ($description)
                <p id="{{ $id }}-description" class="mt-1 text-sm text-slate-500">{{ $description }}</p>
            @endif
        </div>

        <button
            type="button"
            data-modal-close
            class="-mr-1 -mt-1 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-200"
        >
            <x-icon name="close" class="h-4 w-4" />
            <span class="sr-only">Tutup dialog</span>
        </button>
    </div>

    <div class="px-5 py-4">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3">
            {{ $footer }}
        </div>
    @endisset
</dialog>
