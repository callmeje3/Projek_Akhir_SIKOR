@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <div class="page-head"><div><h1>Manajemen pengguna</h1><p class="muted">Atur akun admin dan bendahara.</p></div><a class="btn" href="{{ route('users.create') }}">Tambah pengguna</a></div>

    <div class="stat-grid">
        <div class="stat"><span>Total pengguna</span><strong>{{ $stats['total'] }}</strong></div>
        <div class="stat"><span>Admin</span><strong>{{ $stats['admins'] }}</strong><small>Bendahara: {{ $stats['bendaharas'] }}</small></div>
        <div class="stat"><span>Aktif</span><strong>{{ $stats['active'] }}</strong></div>
        <div class="stat"><span>Nonaktif</span><strong>{{ $stats['inactive'] }}</strong></div>
    </div>

    <section class="card">
        <form class="filters" method="GET" action="{{ route('users.index') }}">
            <div class="field" style="margin:0;flex:2"><label for="search">Nama atau email</label><input id="search" name="search" value="{{ $search }}" placeholder="Cari pengguna"></div>
            <div class="field" style="margin:0;max-width:220px"><label for="status">Status</label><select id="status" name="status"><option value="">Semua status</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option></select></div>
            <button class="btn" type="submit">Terapkan</button><a class="btn secondary" href="{{ route('users.index') }}">Reset</a>
        </form>
        <div class="table-wrap" style="margin-top:20px"><table>
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><strong>{{ $user->name }}</strong> @if (auth()->id() === $user->id)<span class="badge blue">Anda</span>@endif</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role_label }}</td>
                        <td><span class="badge {{ $user->is_active ? 'success' : 'warning' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td><div class="actions">
                            <a class="btn secondary small" href="{{ route('users.edit', $user) }}">Ubah</a>
                            @if ($user->is_active)
                                @if (auth()->id() !== $user->id)
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Nonaktifkan akun ini?')">@csrf @method('DELETE')<button class="btn danger small" type="submit">Nonaktifkan</button></form>
                                @endif
                            @else
                                <form method="POST" action="{{ route('users.reactivate', $user) }}">@csrf @method('PATCH')<button class="btn small" type="submit">Aktifkan</button></form>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada pengguna yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $users->links() }}</div>
    </section>
@endsection
