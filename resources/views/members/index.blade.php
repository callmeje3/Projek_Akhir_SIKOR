@extends('layouts.app')

@section('title', 'Anggota')

@section('content')
    <div class="page-head">
        <div><h1>Data Anggota</h1><p class="muted">Kelola data anggota organisasi.</p></div>
        <a class="btn" href="{{ route('members.create') }}">Tambah anggota</a>
    </div>

    <section class="card">
        <form class="filters" method="GET" action="{{ route('members.index') }}">
            <div class="field" style="margin:0;flex:2">
                <label for="search">Cari nama atau NIM</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Ketik nama atau NIM">
            </div>
            <div class="field" style="margin:0;max-width:220px">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn secondary" href="{{ route('members.index') }}">Reset</a>
        </form>

        <div class="table-wrap" style="margin-top:20px">
            <table>
                <thead><tr><th>Nama</th><th>NIM</th><th>Jabatan</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td><a href="{{ route('members.show', $member) }}"><strong>{{ $member->full_name }}</strong></a></td>
                            <td>{{ $member->nim }}</td><td>{{ $member->position }}</td><td>{{ $member->phone ?: '—' }}</td>
                            <td><span class="badge {{ $member->status === 'active' ? 'success' : 'warning' }}">{{ $member->status_label }}</span></td>
                            <td><div class="actions">
                                <a class="btn secondary small" href="{{ route('members.edit', $member) }}">Ubah</a>
                                <form method="POST" action="{{ route('members.destroy', $member) }}" onsubmit="return confirm('Hapus atau nonaktifkan anggota ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn danger small" type="submit">{{ $member->transactions_count ? 'Nonaktifkan' : 'Hapus' }}</button>
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada data anggota yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $members->links() }}</div>
    </section>
@endsection
