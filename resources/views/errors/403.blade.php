@extends('layouts.app')

@section('title', 'Akses ditolak')

@section('content')
    <section class="card" style="max-width:640px;margin:10vh auto;text-align:center">
        <span class="badge warning">403</span>
        <h1 style="margin-top:14px">Akses ditolak</h1>
        <p class="muted">Akun Anda tidak memiliki izin untuk membuka halaman ini.</p>
        <a class="btn" href="{{ auth()->check() ? route('members.index') : route('login') }}">Kembali</a>
    </section>
@endsection
