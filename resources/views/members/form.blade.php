@extends('layouts.app')

@section('title', $member->exists ? 'Ubah anggota' : 'Tambah anggota')

@section('content')
    <div class="page-head"><div><h1>{{ $member->exists ? 'Ubah anggota' : 'Tambah anggota' }}</h1><p class="muted">Isi data anggota organisasi.</p></div></div>
    <form class="card" method="POST" action="{{ $member->exists ? route('members.update', $member) : route('members.store') }}">
        @csrf
        @if ($member->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="field"><label for="full_name">Nama lengkap</label><input id="full_name" name="full_name" value="{{ old('full_name', $member->full_name) }}" required>@error('full_name')<span class="error-text">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="nim">NIM</label><input id="nim" name="nim" value="{{ old('nim', $member->nim) }}" required>@error('nim')<span class="error-text">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="position">Jabatan</label><input id="position" name="position" value="{{ old('position', $member->position) }}" required>@error('position')<span class="error-text">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" value="{{ old('phone', $member->phone) }}">@error('phone')<span class="error-text">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="join_date">Tanggal bergabung</label><input id="join_date" name="join_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('join_date', $member->join_date?->format('Y-m-d')) }}" required>@error('join_date')<span class="error-text">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="status">Status</label><select id="status" name="status" required><option value="active" @selected(old('status', $member->status ?? 'active') === 'active')>Aktif</option><option value="inactive" @selected(old('status', $member->status) === 'inactive')>Nonaktif</option></select>@error('status')<span class="error-text">{{ $message }}</span>@enderror</div>
        </div>
        <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn secondary" href="{{ route('members.index') }}">Batal</a></div>
    </form>
@endsection
