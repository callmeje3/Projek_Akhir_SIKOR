@extends('layouts.app')

@section('title', 'Profil saya')

@section('content')
    <div class="page-head">
        <div><h1>Profil saya</h1><p class="muted">Perbarui data akun dan kata sandi Anda. Role: {{ $user->role_label }}.</p></div>
    </div>

    <form class="card" method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')

        <h2>Data akun</h2>
        <div class="field">
            <label for="name">Nama</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name')<span class="error-text">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
            @error('email')<span class="error-text">{{ $message }}</span>@enderror
        </div>

        <h2 style="margin-top:8px">Ubah kata sandi</h2>
        <p class="muted" style="margin-top:0">Biarkan kosong jika tidak ingin mengganti kata sandi.</p>
        <div class="field">
            <label for="current_password">Kata sandi saat ini</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password">
            @error('current_password')<span class="error-text">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password">
            @error('password')<span class="error-text">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
        </div>

        <div class="actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('dashboard') }}">Batal</a>
        </div>
    </form>
@endsection
