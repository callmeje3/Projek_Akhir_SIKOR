@extends('layouts.app')

@section('title', $user->exists ? 'Ubah pengguna' : 'Tambah pengguna')

@section('content')
    <div class="page-head"><div><h1>{{ $user->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1><p class="muted">Role user ditampilkan sebagai Bendahara.</p></div></div>
    <form class="card" method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
        @csrf @if ($user->exists) @method('PUT') @endif
        <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required>@error('name')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>@error('email')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="password">{{ $user->exists ? 'Kata sandi baru (opsional)' : 'Kata sandi' }}</label><input id="password" name="password" type="password" autocomplete="new-password" @required(! $user->exists)>@error('password')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $user->exists)></div>
        <div class="field"><label for="role">Role</label><select id="role" name="role" required><option value="user" @selected(old('role', $user->role ?? 'user') === 'user')>Bendahara</option><option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option></select>@error('role')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="is_active">Status</label><select id="is_active" name="is_active" required><option value="1" @selected((string) old('is_active', $user->is_active ?? true) === '1')>Aktif</option><option value="0" @selected((string) old('is_active', $user->is_active ?? true) === '0')>Nonaktif</option></select>@error('is_active')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn secondary" href="{{ route('users.index') }}">Batal</a></div>
    </form>
@endsection
