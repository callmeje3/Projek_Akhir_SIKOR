@extends('layouts.app')

@section('title', 'Log aktivitas')

@section('content')
    <div class="page-head">
        <div><h1>Log aktivitas</h1><p class="muted">Riwayat login dan perubahan data pada SIKOR.</p></div>
        <a class="btn" href="{{ route('activity-logs.export', request()->query()) }}">Export CSV</a>
    </div>

    <section class="card">
        <form class="filters" method="GET" action="{{ route('activity-logs.index') }}">
            <div class="field" style="margin:0;flex:2">
                <label for="search">Cari deskripsi</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Kata kunci aktivitas">
            </div>
            <div class="field" style="margin:0;max-width:180px">
                <label for="module">Modul</label>
                <select id="module" name="module">
                    <option value="">Semua modul</option>
                    @foreach ($modules as $moduleOption)
                        <option value="{{ $moduleOption }}" @selected($module === $moduleOption)>{{ $moduleOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="margin:0;max-width:180px">
                <label for="action">Aksi</label>
                <select id="action" name="action">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $actionOption)
                        <option value="{{ $actionOption }}" @selected($action === $actionOption)>{{ $actionOption }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="margin:0;max-width:200px">
                <label for="user_id">Pengguna</label>
                <select id="user_id" name="user_id">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $userOption)
                        <option value="{{ $userOption->id }}" @selected($userId === (string) $userOption->id)>{{ $userOption->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="margin:0;max-width:170px">
                <label for="from">Dari tanggal</label>
                <input id="from" name="from" type="date" value="{{ $from }}">
            </div>
            <div class="field" style="margin:0;max-width:170px">
                <label for="to">Sampai tanggal</label>
                <input id="to" name="to" type="date" value="{{ $to }}">
            </div>
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn secondary" href="{{ route('activity-logs.index') }}">Reset</a>
        </form>
        @error('from')<p class="error-text" style="margin-top:12px">{{ $message }}</p>@enderror
        @error('to')<p class="error-text" style="margin-top:12px">{{ $message }}</p>@enderror

        <div class="table-wrap" style="margin-top:20px">
            <table>
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
                <tbody>
                    @forelse ($activityLogs as $activityLog)
                        <tr>
                            <td>{{ $activityLog->created_at?->format('d-m-Y H:i') ?: '-' }}</td>
                            <td>{{ $activityLog->user?->name ?: 'Tidak diketahui' }}</td>
                            <td>{{ $activityLog->module }}</td>
                            <td><span class="badge blue">{{ $activityLog->action }}</span></td>
                            <td>{{ $activityLog->description }}</td>
                            <td>{{ $activityLog->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada aktivitas yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $activityLogs->links() }}</div>
    </section>
@endsection
