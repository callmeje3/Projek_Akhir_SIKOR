@props(['title' => 'SIKOR'])

@php
    $user = auth()->user();
    $initials = collect(explode(' ', (string) $user?->name))
        ->filter()
        ->map(fn (string $part): string => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $initials = mb_strtoupper($initials);
@endphp

<header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            data-sidebar-toggle
            aria-controls="app-sidebar"
            aria-expanded="false"
            class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 lg:hidden"
        >
            <x-icon name="menu" class="h-5 w-5" />
            <span class="sr-only">Buka menu</span>
        </button>

        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900">{{ $title }}</p>
            <p class="hidden truncate text-xs text-slate-500 sm:block">Sistem Informasi Kas Organisasi Mahasiswa</p>
        </div>
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <div class="hidden text-right md:block">
            <p class="max-w-[180px] truncate text-sm font-semibold text-slate-900">{{ $user?->name }}</p>
            <p class="text-xs text-slate-500">{{ $user?->role_label }}</p>
        </div>

        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">
            {{ $initials }}
        </span>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-200"
            >
                <x-icon name="logout" class="h-4 w-4" />
                <span class="hidden sm:inline">Keluar</span>
                <span class="sr-only sm:hidden">Keluar</span>
            </button>
        </form>
    </div>
</header>
