@extends('layouts.app')

@section('title', $label)

@section('content')
    <div class="page-head">
        <div>
            <h1>Data {{ strtolower($label) }}</h1>
            <p class="muted">Catat, telusuri, dan pantau transaksi {{ strtolower($label) }} organisasi.</p>
        </div>
        <a class="btn" href="{{ route($routePrefix.'.create') }}">Tambah {{ strtolower($label) }}</a>
    </div>

    <section class="card" style="margin-bottom:18px">
        <dl class="details">
            <div>
                <dt>Saldo kas saat ini</dt>
                <dd>Rp {{ number_format($totals['saldo'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt>Total pemasukan aktif</dt>
                <dd>Rp {{ number_format($totals['income'], 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt>Total pengeluaran aktif</dt>
                <dd>Rp {{ number_format($totals['expense'], 0, ',', '.') }}</dd>
            </div>
        </dl>
        <p class="muted" style="margin:14px 0 0">Saldo dihitung otomatis dari transaksi berstatus aktif; transaksi yang dibatalkan tidak dihitung.</p>
    </section>

    <section class="card">
        <form class="filters" method="GET" action="{{ route($routePrefix.'.index') }}">
            <div class="field" style="margin:0;flex:2;min-width:240px">
                <label for="search">Cari transaksi</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Nomor, deskripsi, kategori, atau anggota">
            </div>
            <div class="field" style="margin:0;max-width:220px">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="margin:0;max-width:175px">
                <label for="date_from">Dari tanggal</label>
                <input id="date_from" name="date_from" type="date" value="{{ $dateFrom }}">
            </div>
            <div class="field" style="margin:0;max-width:175px">
                <label for="date_to">Sampai tanggal</label>
                <input id="date_to" name="date_to" type="date" value="{{ $dateTo }}">
            </div>
            <div class="field" style="margin:0;max-width:175px">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="cancelled" @selected($status === 'cancelled')>Dibatalkan</option>
                </select>
            </div>
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn secondary" href="{{ route($routePrefix.'.index') }}">Reset</a>
        </form>

        <div class="table-wrap" style="margin-top:20px">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nomor</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_date?->format('d-m-Y') ?: '—' }}</td>
                            <td>
                                <a href="{{ route($routePrefix.'.show', $transaction) }}">
                                    <strong>{{ $transaction->transaction_number }}</strong>
                                </a>
                            </td>
                            <td>{{ $transaction->category?->name ?: '—' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($transaction->description, 70) }}</td>
                            <td>Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $transaction->status === 'active' ? 'success' : 'warning' }}">
                                    {{ $transaction->status_label }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn secondary small" href="{{ route($routePrefix.'.show', $transaction) }}">Detail</a>
                                    @if ($transaction->status === 'active')
                                        <a class="btn secondary small" href="{{ route($routePrefix.'.edit', $transaction) }}">Ubah</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="muted">Belum ada transaksi {{ strtolower($label) }} yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">{{ $transactions->links() }}</div>
    </section>
@endsection
