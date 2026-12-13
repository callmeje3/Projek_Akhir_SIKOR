@extends('layouts.app')

@section('title', 'Pusat Admin')

@section('content')
    <div class="page-head">
        <div><h1>Pusat Admin</h1><p class="muted">Ringkasan data dan akses cepat ke menu khusus admin.</p></div>
    </div>

    <div class="stat-grid">
        <div class="stat">
            <span>Pengguna</span>
            <strong>{{ $userStats['total'] }}</strong>
            <small>{{ $userStats['active'] }} aktif &middot; {{ $userStats['inactive'] }} nonaktif</small>
            <small>Admin: {{ $userStats['admins'] }} &middot; Bendahara: {{ $userStats['bendaharas'] }}</small>
        </div>
        <div class="stat">
            <span>Anggota</span>
            <strong>{{ $memberStats['total'] }}</strong>
            <small>{{ $memberStats['active'] }} aktif</small>
        </div>
        <div class="stat">
            <span>Kategori</span>
            <strong>{{ $categoryStats['total'] }}</strong>
            <small>Pemasukan: {{ $categoryStats['income'] }} &middot; Pengeluaran: {{ $categoryStats['expense'] }}</small>
        </div>
        <div class="stat">
            <span>Log aktivitas</span>
            <strong>{{ $logStats['total'] }}</strong>
            <small>{{ $logStats['today'] }} hari ini</small>
        </div>
    </div>

    <section class="card" style="margin-bottom:20px">
        <h2>Akses cepat</h2>
        <div class="quick-grid">
            <a class="quick-link" href="{{ route('users.index') }}"><strong>Manajemen pengguna</strong><span class="muted">Tambah akun, atur role, aktifkan/nonaktifkan.</span></a>
            <a class="quick-link" href="{{ route('activity-logs.index') }}"><strong>Log aktivitas</strong><span class="muted">Pantau login dan perubahan data.</span></a>
            <a class="quick-link" href="{{ route('members.index') }}"><strong>Data anggota</strong><span class="muted">Kelola data anggota organisasi.</span></a>
            <a class="quick-link" href="{{ route('categories.index') }}"><strong>Kategori transaksi</strong><span class="muted">Atur kategori pemasukan dan pengeluaran.</span></a>
        </div>
    </section>

    <section class="card">
        <h2>Log aktivitas terbaru</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aksi</th><th>Deskripsi</th></tr></thead>
                <tbody>
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d-m-Y H:i') ?: '-' }}</td>
                            <td>{{ $log->user?->name ?: 'Tidak diketahui' }}</td>
                            <td>{{ $log->module }}</td>
                            <td><span class="badge blue">{{ $log->action }}</span></td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada aktivitas yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="actions" style="margin-top:16px">
            <a class="btn secondary small" href="{{ route('activity-logs.index') }}">Lihat semua log</a>
        </div>
    </section>
@endsection
