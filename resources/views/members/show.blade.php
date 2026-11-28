@extends('layouts.app')

@section('title', 'Detail anggota')

@section('content')
    <div class="page-head"><div><h1>{{ $member->full_name }}</h1><p class="muted">Detail anggota organisasi.</p></div><div class="actions"><a class="btn secondary" href="{{ route('members.index') }}">Kembali</a><a class="btn" href="{{ route('members.edit', $member) }}">Ubah data</a></div></div>
    <section class="card">
        <dl class="details">
            <div><dt>NIM</dt><dd>{{ $member->nim }}</dd></div>
            <div><dt>Jabatan</dt><dd>{{ $member->position }}</dd></div>
            <div><dt>Telepon</dt><dd>{{ $member->phone ?: '—' }}</dd></div>
            <div><dt>Tanggal bergabung</dt><dd>{{ $member->join_date?->format('d-m-Y') ?: '—' }}</dd></div>
            <div><dt>Status</dt><dd>{{ $member->status_label }}</dd></div>
        </dl>
    </section>
    <section class="card" style="margin-top:18px">
        <h2>Transaksi terkait</h2>
        <div class="table-wrap"><table>
            <thead><tr><th>Tanggal</th><th>Nomor</th><th>Kategori</th><th>Jenis</th><th>Jumlah</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($member->transactions as $transaction)
                    <tr><td>{{ $transaction->transaction_date?->format('d-m-Y') }}</td><td>{{ $transaction->transaction_number }}</td><td>{{ $transaction->category?->name ?: '—' }}</td><td>{{ $transaction->type_label }}</td><td>Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td><td>{{ $transaction->status_label }}</td></tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada transaksi terkait.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
