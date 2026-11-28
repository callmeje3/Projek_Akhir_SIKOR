@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan')

@section('content')
    <section class="card" style="max-width:640px;margin:10vh auto;text-align:center">
        <span class="badge blue">404</span>
        <h1 style="margin-top:14px">Halaman tidak ditemukan</h1>
        <p class="muted">Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
        <a class="btn" href="{{ auth()->check() ? route('members.index') : route('login') }}">Kembali</a>
    </section>
@endsection
