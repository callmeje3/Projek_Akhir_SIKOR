@extends('layouts.app')

@section('title', 'Log aktivitas')

@section('content')
    <div class="page-head">
        <div><h1>Log aktivitas</h1><p class="muted">Riwayat login dan perubahan data pada SIKOR.</p></div>
    </div>
    <section class="card">
        <div class="table-wrap"><table>
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($activityLogs as $activityLog)
                    <tr>
                        <td>{{ $activityLog->created_at?->format('d-m-Y H:i') ?: '—' }}</td>
                        <td>{{ $activityLog->user?->name ?: 'Tidak diketahui' }}</td>
                        <td>{{ $activityLog->module }}</td>
                        <td><span class="badge blue">{{ $activityLog->action }}</span></td>
                        <td>{{ $activityLog->description }}</td>
                        <td>{{ $activityLog->ip_address ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada aktivitas yang tercatat.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $activityLogs->links() }}</div>
    </section>
@endsection
