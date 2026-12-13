@extends('layouts.app')

@section('title', $activity->name)

@section('content')
    @php
        $period = $activity->start_date?->format('d-m-Y') ?: '—';

        if ($activity->end_date && ! $activity->end_date->equalTo($activity->start_date)) {
            $period .= ' s.d. '.$activity->end_date->format('d-m-Y');
        }

        $activeTransactions = $activity->transactions->where('status', 'active');
        $activeIncome = $activeTransactions->where('type', 'income')->sum(fn ($transaction): float => (float) $transaction->amount);
        $activeExpense = $activeTransactions->where('type', 'expense')->sum(fn ($transaction): float => (float) $transaction->amount);

        $formatFileSize = function (int $bytes): string {
            if ($bytes >= 1_048_576) {
                return number_format($bytes / 1_048_576, 1, ',', '.').' MB';
            }

            if ($bytes >= 1024) {
                return number_format($bytes / 1024, 0, ',', '.').' KB';
            }

            return $bytes.' B';
        };
    @endphp

    <x-page-header :title="$activity->name" :description="$period.' · '.$activity->location">
        <x-slot:actions>
            <x-button variant="outline" :href="route('activities.index')">Kembali</x-button>
            <x-button variant="secondary" :href="route('activities.edit', $activity)" icon="edit">Ubah</x-button>
            <x-button variant="danger" icon="trash" data-modal-open="delete-activity">Hapus</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-card title="Ringkasan kegiatan" class="lg:col-span-2">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                    <dd class="mt-1.5"><x-activity-status :status="$activity->status" /></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lokasi</dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">{{ $activity->location }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal mulai</dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">{{ $activity->start_date?->format('d-m-Y') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal selesai</dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">{{ $activity->end_date?->format('d-m-Y') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dicatat oleh</dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">{{ $activity->user?->name ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terakhir diubah</dt>
                    <dd class="mt-1.5 font-semibold text-slate-900">{{ $activity->updated_at?->format('d-m-Y H:i') ?: '—' }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Deskripsi</h3>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $activity->description }}</p>
            </div>
        </x-card>

        <x-card title="Dokumentasi" :description="$activity->documents->count().' berkas tersimpan'" padding="p-4">
            <x-slot:actions>
                <x-button size="sm" icon="plus" data-modal-open="upload-document">Unggah</x-button>
            </x-slot:actions>

            @if ($activity->documents->isEmpty())
                <x-empty-state
                    icon="photo"
                    title="Belum ada dokumentasi"
                    description="Unggah foto atau dokumen pendukung kegiatan."
                    class="py-8"
                />
            @else
                <div class="space-y-3">
                    @foreach ($activity->documents as $document)
                        @php
                            $extension = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION));
                            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
                            $fileUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($document->file_path);
                            $fileExists = \Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path);
                        @endphp

                        <div class="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                            @if ($isImage && $fileExists)
                                <a
                                    href="{{ $fileUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="block h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-slate-100"
                                >
                                    <img
                                        src="{{ $fileUrl }}"
                                        alt="{{ $document->title }}"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                    >
                                </a>
                            @else
                                <span class="grid h-16 w-16 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-400">
                                    <x-icon :name="$isImage ? 'photo' : 'document'" class="h-6 w-6" />
                                </span>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $document->title }}</p>

                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                    <x-badge :variant="$document->type === 'photo' ? 'info' : 'neutral'">
                                        {{ $document->type === 'photo' ? 'Foto' : 'Dokumen' }}
                                    </x-badge>
                                    <span>{{ $formatFileSize((int) $document->file_size) }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $document->uploadedBy?->name ?: '—' }}</span>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-3">
                                    @if ($fileExists)
                                        <a
                                            href="{{ $fileUrl }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="text-xs font-semibold text-blue-600 hover:text-blue-700"
                                        >
                                            Buka berkas
                                        </a>
                                    @else
                                        <span class="text-xs font-medium text-amber-600">Berkas tidak ditemukan</span>
                                    @endif

                                    @if (auth()->user()->isAdmin() || $document->uploaded_by === auth()->id())
                                        <form
                                            method="POST"
                                            action="{{ route('activities.documents.destroy', [$activity, $document]) }}"
                                            data-confirm="Hapus dokumentasi ini? Tindakan ini tidak dapat dibatalkan."
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    <x-card
        title="Transaksi terkait"
        description="Pemasukan dan pengeluaran yang terhubung dengan kegiatan ini."
        class="mt-5"
        padding="p-0"
    >
        @if ($activity->transactions->isEmpty())
            <x-empty-state
                icon="wallet"
                title="Belum ada transaksi terkait"
                description="Transaksi yang memilih kegiatan ini akan muncul di sini."
            />
        @else
            <x-table caption="Transaksi terkait kegiatan">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="py-3">Nomor</th>
                        <th class="py-3">Jenis</th>
                        <th class="hidden py-3 md:table-cell">Kategori</th>
                        <th class="py-3 text-right">Nominal</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($activity->transactions as $transaction)
                        <tr class="transition hover:bg-slate-50/75">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                {{ $transaction->transaction_date?->format('d-m-Y') ?: '—' }}
                            </td>
                            <td class="py-3">
                                <a
                                    href="{{ route($transaction->type === 'income' ? 'income.show' : 'expense.show', $transaction) }}"
                                    class="font-semibold text-slate-900 hover:text-blue-600 hover:no-underline"
                                >
                                    {{ $transaction->transaction_number }}
                                </a>
                                @if ($transaction->member)
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $transaction->member->full_name }}</p>
                                @endif
                            </td>
                            <td class="py-3">
                                <x-badge :variant="$transaction->type === 'income' ? 'success' : 'danger'">
                                    {{ $transaction->type_label }}
                                </x-badge>
                            </td>
                            <td class="hidden py-3 text-slate-600 md:table-cell">{{ $transaction->category?->name ?: '—' }}</td>
                            <td class="whitespace-nowrap py-3 text-right font-medium text-slate-900">
                                Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3">
                                <x-badge :variant="$transaction->status === 'active' ? 'success' : 'warning'">
                                    {{ $transaction->status_label }}
                                </x-badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="flex flex-wrap gap-x-6 gap-y-1 border-t border-slate-100 px-5 py-3 text-sm">
                <span class="text-slate-500">
                    Total <strong class="text-slate-900">{{ $activity->transactions->count() }}</strong> transaksi
                </span>
                <span class="text-slate-500">
                    Pemasukan aktif
                    <strong class="text-emerald-600">Rp {{ number_format($activeIncome, 0, ',', '.') }}</strong>
                </span>
                <span class="text-slate-500">
                    Pengeluaran aktif
                    <strong class="text-red-600">Rp {{ number_format($activeExpense, 0, ',', '.') }}</strong>
                </span>
            </div>
        @endif
    </x-card>

    <x-modal
        id="delete-activity"
        title="Hapus kegiatan?"
        description="Tindakan ini tidak dapat dibatalkan."
    >
        <p class="text-sm leading-relaxed text-slate-600">
            Kegiatan <strong class="text-slate-900">{{ $activity->name }}</strong> beserta seluruh dokumentasinya akan
            dihapus permanen. Kegiatan yang masih memiliki transaksi aktif tidak dapat dihapus.
        </p>

        <form id="delete-activity-form" method="POST" action="{{ route('activities.destroy', $activity) }}">
            @csrf
            @method('DELETE')
        </form>

        <x-slot:footer>
            <x-button variant="outline" data-modal-close>Batal</x-button>
            <x-button variant="danger" type="submit" form="delete-activity-form">Hapus kegiatan</x-button>
        </x-slot:footer>
    </x-modal>

    <x-modal
        id="upload-document"
        title="Unggah dokumentasi"
        description="Format jpg, png, webp, atau pdf. Ukuran maksimal 2 MB."
    >
        <form
            id="upload-document-form"
            method="POST"
            action="{{ route('activities.documents.store', $activity) }}"
            enctype="multipart/form-data"
            class="space-y-4"
        >
            @csrf

            <x-select name="type" label="Jenis dokumentasi" required>
                <option value="photo" @selected(old('type', 'photo') === 'photo')>Foto</option>
                <option value="document" @selected(old('type') === 'document')>Dokumen</option>
            </x-select>

            <x-input
                name="title"
                label="Judul dokumentasi"
                placeholder="Contoh: Foto peserta seminar"
                maxlength="150"
                required
            />

            <x-input
                name="file"
                type="file"
                label="Berkas"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                hint="Berkas gambar atau PDF, maksimal 2 MB."
                required
            />
        </form>

        <x-slot:footer>
            <x-button variant="outline" data-modal-close>Batal</x-button>
            <x-button type="submit" form="upload-document-form" icon="download">Unggah</x-button>
        </x-slot:footer>
    </x-modal>

    @if ($errors->has('type') || $errors->has('title') || $errors->has('file'))
        @push('scripts')
            <script>
                document.getElementById('upload-document')?.showModal();
            </script>
        @endpush
    @endif
@endsection
