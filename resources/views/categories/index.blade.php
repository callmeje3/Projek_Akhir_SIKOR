@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <div class="page-head"><div><h1>Kategori transaksi</h1><p class="muted">Kelola kategori pemasukan dan pengeluaran.</p></div><a class="btn" href="{{ route('categories.create') }}">Tambah kategori</a></div>
    <section class="card">
        <form class="filters" method="GET" action="{{ route('categories.index') }}">
            <div class="field" style="margin:0;flex:2"><label for="search">Nama kategori</label><input id="search" name="search" value="{{ $search }}" placeholder="Cari kategori"></div>
            <div class="field" style="margin:0;max-width:220px"><label for="type">Jenis</label><select id="type" name="type"><option value="">Semua jenis</option><option value="income" @selected($type === 'income')>Pemasukan</option><option value="expense" @selected($type === 'expense')>Pengeluaran</option></select></div>
            <button class="btn" type="submit">Terapkan</button><a class="btn secondary" href="{{ route('categories.index') }}">Reset</a>
        </form>
        <div class="table-wrap" style="margin-top:20px"><table>
            <thead><tr><th>Nama</th><th>Jenis</th><th>Deskripsi</th><th>Transaksi</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr><td><strong>{{ $category->name }}</strong></td><td><span class="badge {{ $category->type === 'income' ? 'success' : 'warning' }}">{{ $category->type_label }}</span></td><td>{{ $category->description ?: '—' }}</td><td>{{ $category->transactions_count }}</td><td><span class="badge {{ $category->is_active ? 'success' : 'warning' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><div class="actions"><a class="btn secondary small" href="{{ route('categories.edit', $category) }}">Ubah</a><form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="btn danger small" type="submit">Hapus</button></form></div></td></tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada kategori yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="pagination">{{ $categories->links() }}</div>
    </section>
@endsection
