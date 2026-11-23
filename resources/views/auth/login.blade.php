@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="card">
        <h1>Masuk ke SIKOR</h1>
        <p class="muted">Gunakan akun pengurus organisasi Anda.</p>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                @error('password')<span class="error-text">{{ $message }}</span>@enderror
            </div>
            <label style="display:flex;align-items:center;gap:8px;margin:0 0 18px;font-weight:400">
                <input type="checkbox" name="remember" value="1" style="width:auto"> Ingat saya
            </label>
            <button class="btn" type="submit" style="width:100%">Masuk</button>
        </form>
    </section>
@endsection
