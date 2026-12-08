@extends('layouts.app')

@section('title', 'Detail '.strtolower($label))

@section('content')
    @php
        $proofUrl = $transaction->proof_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($transaction->proof_path)
            : null;
        $proofExtension = $transaction->proof_path
            ? strtolower(pathinfo($transaction->proof_path, PATHINFO_EXTENSION))
            : null;
        $isImage = in_array($proofExtension, ['jpg', 'jpeg', 'png', 'webp'], true);
        $displayValue = function (string $key, mixed $value): string {
            if ($value === null || $value === '') {
                return '—';
            }

            return match ($key) {
                'amount' => 'Rp '.number_format((float) $value, 0, ',', '.'),
                'status' => $value === 'active' ? 'Aktif' : 'Dibatalkan',
                'type' => $value === 'income' ? 'Pemasukan' : 'Pengeluaran',
                'proof_path' => 'Ada file',
                'cancelled_at' => (string) $value,
                default => (string) $value,
            };
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ $transaction->transaction_number }}</h1>
            <p class="muted">{{ $label }} · {{ $transaction->transaction_date?->format('d-m-Y') ?: '—' }}</p>
        </div>
        <div class="actions">
            <a class="btn secondary" href="{{ route($routePrefix.'.index') }}">Kembali</a>
            @if ($transaction->status === 'active')
                <a class="btn" href="{{ route($routePrefix.'.edit', $transaction) }}">Ubah</a>
                <button class="btn danger" type="button" id="open-cancel-dialog">Batalkan</button>
            @endif
        </div>
    </div>

    <section class="card">
        <dl class="details">
            <div><dt>Nomor transaksi</dt><dd>{{ $transaction->transaction_number }}</dd></div>
            <div>
                <dt>Jenis</dt>
                <dd>
                    <span class="badge {{ $type === 'income' ? 'success' : 'warning' }}">{{ $label }}</span>
                </dd>
            </div>
            <div><dt>Tanggal</dt><dd>{{ $transaction->transaction_date?->format('d-m-Y') ?: '—' }}</dd></div>
            <div><dt>Nominal</dt><dd>Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</dd></div>
            <div><dt>Kategori</dt><dd>{{ $transaction->category?->name ?: '—' }}</dd></div>
            <div>
                <dt>Status</dt>
                <dd>
                    <span class="badge {{ $transaction->status === 'active' ? 'success' : 'warning' }}">
                        {{ $transaction->status_label }}
                    </span>
                </dd>
            </div>
            <div><dt>Anggota terkait</dt><dd>{{ $transaction->member?->full_name ?: '—' }}</dd></div>
            <div><dt>Kegiatan terkait</dt><dd>{{ $transaction->activity?->name ?: '—' }}</dd></div>
            <div><dt>Dicatat oleh</dt><dd>{{ $transaction->user?->name ?: '—' }}</dd></div>
            <div><dt>Dibuat</dt><dd>{{ $transaction->created_at?->format('d-m-Y H:i') ?: '—' }}</dd></div>
            <div><dt>Terakhir diubah</dt><dd>{{ $transaction->updated_at?->format('d-m-Y H:i') ?: '—' }}</dd></div>
            @if ($transaction->cancelled_at)
                <div><dt>Dibatalkan pada</dt><dd>{{ $transaction->cancelled_at->format('d-m-Y H:i') }}</dd></div>
            @endif
        </dl>

        <div style="margin-top:20px">
            <h2>Deskripsi</h2>
            <p style="white-space:pre-line">{{ $transaction->description }}</p>
        </div>
    </section>

    <section class="card" style="margin-top:18px">
        <h2>Bukti transaksi</h2>
        @if ($proofUrl !== null)
            @if ($isImage)
                <a href="{{ $proofUrl }}" target="_blank" rel="noopener">
                    <img src="{{ $proofUrl }}" alt="Bukti transaksi {{ $transaction->transaction_number }}" style="max-width:100%;max-height:380px;border:1px solid #e2e8f0;border-radius:10px">
                </a>
            @else
                <a class="btn secondary" href="{{ $proofUrl }}" target="_blank" rel="noopener">Lihat bukti (PDF)</a>
            @endif
        @else
            <p class="muted">Belum ada bukti yang diunggah.</p>
        @endif
    </section>

    <section class="card" style="margin-top:18px">
        <h2>Riwayat perubahan</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Waktu</th><th>Aksi</th><th>Oleh</th><th>Perubahan</th><th>Catatan</th></tr>
                </thead>
                <tbody>
                    @forelse ($transaction->logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d-m-Y H:i') ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $log->action === 'created' ? 'success' : ($log->action === 'cancelled' ? 'warning' : 'blue') }}">
                                    {{ ucfirst($log->action) }}
                                </span>
                            </td>
                            <td>{{ $log->user?->name ?: '—' }}</td>
                            <td>
                                @if ($log->action === 'created')
                                    <span class="muted">Data awal transaksi dicatat.</span>
                                @else
                                    @php
                                        $old = $log->old_data ?? [];
                                        $new = $log->new_data ?? [];
                                        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
                                        $changedKeys = array_values(array_filter($keys, function (string $key) use ($old, $new): bool {
                                            if (str_ends_with($key, '_id')) {
                                                return false;
                                            }

                                            return (string) ($old[$key] ?? '') !== (string) ($new[$key] ?? '');
                                        }));
                                    @endphp
                                    @if ($changedKeys === [])
                                        <span class="muted">—</span>
                                    @else
                                        <div style="display:grid;gap:3px">
                                            @foreach ($changedKeys as $key)
                                                <small>
                                                    <strong>{{ $logFieldLabels[$key] ?? $key }}:</strong>
                                                    {{ $displayValue($key, $old[$key] ?? null) }}
                                                    → {{ $displayValue($key, $new[$key] ?? null) }}
                                                </small>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td>{{ $log->note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada riwayat perubahan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($transaction->status === 'active')
        <dialog id="cancel-dialog" aria-labelledby="cancel-dialog-title">
            <form method="POST" action="{{ route($routePrefix.'.cancel', $transaction) }}">
                @csrf
                <h2 id="cancel-dialog-title">Batalkan transaksi?</h2>
                <p class="muted">Transaksi tetap tersimpan dengan status <strong>Dibatalkan</strong> dan tidak lagi dihitung dalam saldo. Tindakan ini tidak menghapus data.</p>
                <div class="field">
                    <label for="note">Alasan pembatalan (opsional)</label>
                    <textarea id="note" name="note" maxlength="255" style="min-height:80px">{{ old('note') }}</textarea>
                    @error('note')<span class="error-text">{{ $message }}</span>@enderror
                </div>
                <div class="actions">
                    <button class="btn danger" type="submit">Ya, batalkan transaksi</button>
                    <button class="btn secondary" type="button" data-close-cancel-dialog>Tutup</button>
                </div>
            </form>
        </dialog>

        <style>
            #cancel-dialog { width: 92%; max-width: 480px; border: 0; border-radius: 14px; padding: 22px; box-shadow: 0 24px 60px #0f172a33; }
            #cancel-dialog::backdrop { background: #0f172a80; }
        </style>

        <script>
            (() => {
                const dialog = document.getElementById('cancel-dialog');
                const openButton = document.getElementById('open-cancel-dialog');
                const closeButton = dialog?.querySelector('[data-close-cancel-dialog]');

                openButton?.addEventListener('click', () => dialog.showModal());
                closeButton?.addEventListener('click', () => dialog.close());
                dialog?.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });

                @if ($errors->has('note') || $errors->has('transaction'))
                    dialog?.showModal();
                @endif
            })();
        </script>
    @endif

    <section class="card" style="margin-top:18px">
        <h2>Hapus permanen</h2>
        <p class="muted">Gunakan pembatalan agar jejak audit tetap tersimpan. Hapus permanen hanya jika data memang tidak diperlukan lagi; file bukti juga akan dihapus.</p>
        <form method="POST" action="{{ route($routePrefix.'.destroy', $transaction) }}" onsubmit="return confirm('Hapus permanen transaksi ini beserta bukti dan riwayatnya? Tindakan ini tidak dapat dibatalkan.')">
            @csrf
            @method('DELETE')
            <button class="btn danger" type="submit">Hapus permanen</button>
        </form>
    </section>
@endsection
