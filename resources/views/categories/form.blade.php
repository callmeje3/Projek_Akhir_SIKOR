@extends('layouts.app')

@section('title', $category->exists ? 'Ubah kategori' : 'Tambah kategori')

@section('content')
    @php($hasTransactions = ($category->transactions_count ?? 0) > 0)
    <div class="page-head"><div><h1>{{ $category->exists ? 'Ubah kategori' : 'Tambah kategori' }}</h1><p class="muted">Jenis kategori menentukan transaksi yang dapat menggunakannya.</p></div></div>
    <form class="card" method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
        @csrf @if ($category->exists) @method('PUT') @endif
        <div class="field"><label for="name">Nama kategori</label><input id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="100" required>@error('name')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="type">Jenis</label><select id="type" name="type" @disabled($hasTransactions) required><option value="income" @selected(old('type', $category->type) === 'income')>Pemasukan</option><option value="expense" @selected(old('type', $category->type) === 'expense')>Pengeluaran</option></select>@if ($hasTransactions)<input type="hidden" name="type" value="{{ $category->type }}"><span class="muted">Jenis tidak dapat diubah karena kategori telah dipakai transaksi.</span>@endif @error('type')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="description">Deskripsi</label><textarea id="description" name="description">{{ old('description', $category->description) }}</textarea>@error('description')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="is_active">Status</label><select id="is_active" name="is_active" required><option value="1" @selected((string) old('is_active', $category->is_active ?? true) === '1')>Aktif</option><option value="0" @selected((string) old('is_active', $category->is_active ?? true) === '0')>Nonaktif</option></select>@error('is_active')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn secondary" href="{{ route('categories.index') }}">Batal</a></div>
    </form>
@endsection
