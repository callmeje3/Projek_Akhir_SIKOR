@extends('layouts.app')

@section('title', 'Kegiatan')

@section('content')
    <x-page-header
        title="Kegiatan organisasi"
        description="Kelola agenda, dokumentasi, dan transaksi yang terkait dengan kegiatan."
    >
        <x-slot:actions>
            <x-button :href="route('activities.create')" icon="plus">Tambah kegiatan</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-5" padding="p-4">
        <form method="GET" action="{{ route('activities.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_200px_auto] lg:items-end">
            <x-input name="search" label="Cari kegiatan" :value="$search" placeholder="Nama atau lokasi kegiatan" />

            <x-select name="status" label="Status" placeholder="Semua status">
                <option value="planned" @selected($status === 'planned')>Direncanakan</option>
                <option value="ongoing" @selected($status === 'ongoing')>Sedang Berlangsung</option>
                <option value="completed" @selected($status === 'completed')>Selesai</option>
                <option value="cancelled" @selected($status === 'cancelled')>Dibatalkan</option>
            </x-select>

            <div class="flex flex-wrap gap-2">
                <x-button type="submit" icon="search">Terapkan</x-button>
                <x-button variant="outline" :href="route('activities.index')">Reset</x-button>
            </div>
        </form>
    </x-card>

    <x-card padding="p-0">
        @if ($activities->isEmpty())
            <x-empty-state
                icon="activity"
                title="Belum ada kegiatan"
                description="Tambahkan kegiatan pertama untuk mulai mencatat agenda dan dokumentasinya."
            >
                <x-slot:actions>
                    <x-button :href="route('activities.create')" icon="plus">Tambah kegiatan</x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <x-table caption="Daftar kegiatan organisasi">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-5 py-3">Kegiatan</th>
                        <th class="py-3">Tanggal</th>
                        <th class="hidden py-3 md:table-cell">Lokasi</th>
                        <th class="py-3">Status</th>
                        <th class="hidden py-3 text-center lg:table-cell">Dokumentasi</th>
                        <th class="hidden py-3 text-center md:table-cell">Transaksi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($activities as $activity)
                        <tr class="transition hover:bg-slate-50/75">
                            <td class="px-5 py-4">
                                <a
                                    href="{{ route('activities.show', $activity) }}"
                                    class="font-semibold text-slate-900 hover:text-blue-600 hover:no-underline"
                                >
                                    {{ $activity->name }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">Dicatat oleh {{ $activity->user?->name ?: '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap py-4 text-slate-600">
                                {{ $activity->start_date?->format('d-m-Y') ?: '—' }}
                                @if ($activity->end_date && ! $activity->end_date->equalTo($activity->start_date))
                                    <span class="text-slate-400">s.d.</span>
                                    {{ $activity->end_date->format('d-m-Y') }}
                                @endif
                            </td>
                            <td class="hidden py-4 text-slate-600 md:table-cell">{{ $activity->location }}</td>
                            <td class="py-4"><x-activity-status :status="$activity->status" /></td>
                            <td class="hidden py-4 text-center text-slate-600 lg:table-cell">{{ $activity->documents_count }}</td>
                            <td class="hidden py-4 text-center text-slate-600 md:table-cell">{{ $activity->transactions_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <x-button
                                        variant="outline"
                                        size="sm"
                                        :href="route('activities.show', $activity)"
                                        icon="eye"
                                    >
                                        Detail
                                    </x-button>
                                    <x-button
                                        variant="secondary"
                                        size="sm"
                                        :href="route('activities.edit', $activity)"
                                        icon="edit"
                                    >
                                        Ubah
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="border-t border-slate-100 px-5 py-4">
                <x-pagination :paginator="$activities" />
            </div>
        @endif
    </x-card>
@endsection
