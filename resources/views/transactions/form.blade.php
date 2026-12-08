@extends('layouts.app')

@section('title', ($transaction->exists ? 'Ubah ' : 'Tambah ').strtolower($label))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $transaction->exists ? 'Ubah ' : 'Tambah ' }}{{ strtolower($label) }}</h1>
            <p class="muted">Isi data transaksi dengan benar. Nomor transaksi dibuat otomatis oleh sistem.</p>
        </div>
        <a class="btn secondary" href="{{ route($routePrefix.'.index') }}">Kembali</a>
    </div>

    <form class="card" method="POST" enctype="multipart/form-data" action="{{ $transaction->exists ? route($routePrefix.'.update', $transaction) : route($routePrefix.'.store') }}">
        @csrf
        @if ($transaction->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field">
                <label for="transaction_date">Tanggal transaksi</label>
                <input id="transaction_date" name="transaction_date" type="date" max="{{ now()->format('Y-m-d') }}" value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
                @error('transaction_date')<span class="error-text">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="category_id">Kategori {{ strtolower($label) }}</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $transaction->category_id) === (string) $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')<span class="error-text">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="amount">Nominal (Rp)</label>
                <input id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount', $transaction->amount) }}" placeholder="Contoh: 150000" required>
                @error('amount')<span class="error-text">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="member_id">Anggota terkait (opsional)</label>
                <select id="member_id" name="member_id">
                    <option value="">Tidak ada</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((string) old('member_id', $transaction->member_id) === (string) $member->id)>
                            {{ $member->full_name }}{{ $member->status === 'active' ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
                @error('member_id')<span class="error-text">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="activity_id">Kegiatan terkait (opsional)</label>
                <select id="activity_id" name="activity_id">
                    <option value="">Tidak ada</option>
                    @foreach ($activities as $activity)
                        <option value="{{ $activity->id }}" @selected((string) old('activity_id', $transaction->activity_id) === (string) $activity->id)>
                            {{ $activity->name }}
                        </option>
                    @endforeach
                </select>
                @error('activity_id')<span class="error-text">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="field">
            <label for="description">Deskripsi transaksi</label>
            <textarea id="description" name="description" maxlength="2000" required>{{ old('description', $transaction->description) }}</textarea>
            @error('description')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="proof">Bukti transaksi (opsional)</label>
            <input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf">
            <span class="muted">Maksimal 2 MB. Format jpg, png, webp, atau pdf.</span>
            @if ($transaction->exists && $transaction->proof_path)
                <span class="muted">
                    Bukti saat ini:
                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($transaction->proof_path) }}" target="_blank" rel="noopener">Lihat file</a>.
                    Unggah file baru untuk mengganti.
                </span>
            @endif
            @error('proof')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <div class="actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route($routePrefix.'.index') }}">Batal</a>
        </div>
    </form>
@endsection
