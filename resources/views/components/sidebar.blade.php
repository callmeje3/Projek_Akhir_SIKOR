@php
    $user = auth()->user();
    $isAdmin = (bool) $user?->isAdmin();
@endphp

<aside
    id="app-sidebar"
    data-sidebar
    aria-label="Navigasi utama"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-900 text-slate-300 transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
>
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-4">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-white no-underline hover:no-underline">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-blue-600 text-sm font-extrabold tracking-tight text-white">SI</span>
            <span class="text-lg font-extrabold tracking-[0.18em] text-white">SIKOR</span>
        </a>

        <button
            type="button"
            data-sidebar-close
            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 lg:hidden"
        >
            <x-icon name="close" class="h-5 w-5" />
            <span class="sr-only">Tutup menu</span>
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menu utama</p>

        <x-sidebar-link :href="route('dashboard')" icon="dashboard" :active="request()->routeIs('dashboard')">
            Dashboard
        </x-sidebar-link>
        <x-sidebar-link :href="route('income.index')" icon="income" :active="request()->routeIs('income.*')">
            Pemasukan
        </x-sidebar-link>
        <x-sidebar-link :href="route('cash-payments.index')" icon="wallet" :active="request()->routeIs('cash-payments.*')">
            Uang Kas
        </x-sidebar-link>
        <x-sidebar-link :href="route('expense.index')" icon="expense" :active="request()->routeIs('expense.*')">
            Pengeluaran
        </x-sidebar-link>
        <x-sidebar-link :href="route('activities.index')" icon="activity" :active="request()->routeIs('activities.*')">
            Kegiatan
        </x-sidebar-link>
        <x-sidebar-link :href="route('reports.index')" icon="report" :active="request()->routeIs('reports.*')">
            Laporan
        </x-sidebar-link>
        <x-sidebar-link :href="route('members.index')" icon="members" :active="request()->routeIs('members.*')">
            Anggota
        </x-sidebar-link>
        <x-sidebar-link :href="route('categories.index')" icon="category" :active="request()->routeIs('categories.*')">
            Kategori
        </x-sidebar-link>

        @if ($isAdmin)
            <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Administrasi</p>

            <x-sidebar-link :href="route('users.index')" icon="users" :active="request()->routeIs('users.*')">
                Pengguna
            </x-sidebar-link>
            <x-sidebar-link :href="route('activity-logs.index')" icon="log" :active="request()->routeIs('activity-logs.*')">
                Log aktivitas
            </x-sidebar-link>
        @endif
    </nav>

    <div class="shrink-0 border-t border-white/10 p-4">
        <div class="flex items-center gap-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/10 text-xs font-bold text-white">
                {{ mb_strtoupper(mb_substr((string) $user?->name, 0, 2)) }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white">{{ $user?->name }}</p>
                <p class="truncate text-xs text-slate-400">{{ $user?->role_label }}</p>
            </div>
        </div>

        <p class="mt-3 text-[11px] leading-relaxed text-white">Developed by SIKOR team</p>
    </div>
</aside>
