@extends('layouts.app')

@section('title', $activity->exists ? 'Ubah kegiatan' : 'Tambah kegiatan')

@section('content')
    <x-page-header
        :title="$activity->exists ? 'Ubah kegiatan' : 'Tambah kegiatan'"
        description="Lengkapi informasi agenda kegiatan organisasi."
    />

    <form
        method="POST"
        action="{{ $activity->exists ? route('activities.update', $activity) : route('activities.store') }}"
        class="space-y-5"
        data-loading
    >
        @csrf
        @if ($activity->exists)
            @method('PUT')
        @endif

        <x-card title="Informasi kegiatan" description="Nama, jadwal, lokasi, dan status kegiatan.">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input
                        name="name"
                        label="Nama kegiatan"
                        :value="$activity->name"
                        placeholder="Contoh: Seminar Kepemimpinan Mahasiswa"
                        maxlength="150"
                        required
                    />
                </div>

                <x-input
                    name="start_date"
                    type="date"
                    label="Tanggal mulai"
                    :value="$activity->start_date?->format('Y-m-d')"
                    required
                />

                <x-input
                    name="end_date"
                    type="date"
                    label="Tanggal selesai"
                    :value="$activity->end_date?->format('Y-m-d')"
                    hint="Boleh dikosongkan jika kegiatan hanya berlangsung satu hari."
                />

                <x-input
                    name="location"
                    label="Lokasi"
                    :value="$activity->location"
                    placeholder="Contoh: Aula Kampus"
                    maxlength="150"
                    required
                />

                <x-select name="status" label="Status" required>
                    <option value="planned" @selected(old('status', $activity->status) === 'planned')>Direncanakan</option>
                    <option value="ongoing" @selected(old('status', $activity->status) === 'ongoing')>Sedang Berlangsung</option>
                    <option value="completed" @selected(old('status', $activity->status) === 'completed')>Selesai</option>
                    <option value="cancelled" @selected(old('status', $activity->status) === 'cancelled')>Dibatalkan</option>
                </x-select>

                <div class="sm:col-span-2">
                    <x-textarea
                        name="description"
                        label="Deskripsi"
                        :value="$activity->description"
                        rows="5"
                        maxlength="2000"
                        hint="Maksimal 2000 karakter."
                        required
                    />
                </div>
            </div>
        </x-card>

        <div class="flex flex-wrap justify-end gap-2">
            <x-button
                variant="outline"
                :href="$activity->exists ? route('activities.show', $activity) : route('activities.index')"
            >
                Batal
            </x-button>
            <x-button type="submit" icon="check">Simpan kegiatan</x-button>
        </div>
    </form>
@endsection
