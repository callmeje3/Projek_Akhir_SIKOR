@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
    <x-page-header
        title="Laporan keuangan"
        description="Rekap pemasukan, pengeluaran, dan saldo organisasi sesuai filter."
        eyebrow="Pelaporan"
    >
        <x-slot:actions>
            <x-button
                :href="route('reports.print', request()->query())"
                variant="outline"
                icon="printer"
                target="_blank"
                rel="noopener"
            >
                Cetak
            </x-button>
            <x-button :href="route('reports.pdf', request()->query())" variant="outline" icon="download">
                Export PDF
            </x-button>
            <x-button :href="route('reports.excel', request()->query())" icon="download">
                Export Excel
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-5" padding="p-4">
        <form
            method="GET"
            action="{{ route('reports.index') }}"
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(2,minmax(0,180px))_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end"
        >
            <x-input name="date_from" type="date" label="Dari tanggal" :value="$dateFrom" />
            <x-input name="date_to" type="date" label="Sampai tanggal" :value="$dateTo" />

            <x-select name="type" label="Jenis laporan" placeholder="Seluruh transaksi">
                <option value="income" @selected($type === 'income')>Pemasukan</option>
                <option value="expense" @selected($type === 'expense')>Pengeluaran</option>
            </x-select>

            <x-select name="category_id" label="Kategori" placeholder="Semua kategori">
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                        {{ $category->name }} ({{ $category->type_label }})
                    </option>
                @endforeach
            </x-select>

            <div class="flex flex-wrap gap-2">
                <x-button type="submit" icon="search">Terapkan</x-button>
                <x-button variant="outline" :href="route('reports.index')">Reset</x-button>
            </div>
        </form>
    </x-card>

    <div class="mb-5 flex flex-wrap items-center gap-2">
        @foreach (['' => 'Seluruh transaksi', 'income' => 'Pemasukan', 'expense' => 'Pengeluaran'] as $value => $label)
            <x-button
                size="sm"
                :variant="$type === ($value === '' ? null : $value) ? 'primary' : 'outline'"
                :href="route('reports.index', array_filter([
                    'type' => $value !== '' ? $value : null,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ]))"
            >
                {{ $label }}
            </x-button>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Saldo awal"
            :value="'Rp '.number_format($summary['opening'], 0, ',', '.')"
            icon="wallet"
            tone="slate"
            :hint="$dateFrom ? 'Sebelum '.date('d-m-Y', strtotime($dateFrom)) : 'Tanpa batas awal periode'"
        />
        <x-stat-card
            label="Total pemasukan"
            :value="'Rp '.number_format($summary['income'], 0, ',', '.')"
            icon="income"
            tone="emerald"
            :hint="$periodLabel"
        />
        <x-stat-card
            label="Total pengeluaran"
            :value="'Rp '.number_format($summary['expense'], 0, ',', '.')"
            icon="expense"
            tone="red"
            :hint="$reportLabel"
        />
        <x-stat-card
            label="Saldo akhir"
            :value="'Rp '.number_format($summary['closing'], 0, ',', '.')"
            icon="chart"
            tone="blue"
            hint="Saldo awal + pemasukan - pengeluaran"
        />
    </div>

    <x-card
        class="mt-5"
        title="Rincian transaksi"
        :description="$reportLabel.' · '.$periodLabel.' · '.$categoryLabel"
        padding="p-0"
    >
        <x-slot:actions>
            <x-badge variant="info" dot>Hanya transaksi aktif</x-badge>
        </x-slot:actions>

        @if ($transactions->isEmpty())
            <x-empty-state
                icon="report"
                title="Tidak ada transaksi pada filter ini"
                description="Ubah periode, jenis laporan, atau kategori untuk melihat data lainnya."
            >
                <x-slot:actions>
                    <x-button variant="outline" :href="route('reports.index')">Reset filter</x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <x-table caption="Rincian transaksi laporan keuangan">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-5 py-3">No</th>
                        <th class="py-3">Tanggal</th>
                        <th class="py-3">Nomor</th>
                        <th class="py-3">Jenis</th>
                        <th class="hidden py-3 md:table-cell">Kategori</th>
                        <th class="hidden py-3 lg:table-cell">Deskripsi</th>
                        <th class="py-3 text-right">Nominal</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($transactions as $transaction)
                        @php($showRoute = $transaction->type === 'income' ? 'income.show' : 'expense.show')
                        <tr class="transition hover:bg-slate-50/75">
                            <td class="px-5 py-4 text-slate-500">
                                {{ $transactions->firstItem() + $loop->index }}
                            </td>
                            <td class="whitespace-nowrap py-4 text-slate-600">
                                {{ $transaction->transaction_date?->format('d-m-Y') ?: '—' }}
                            </td>
                            <td class="py-4">
                                <a
                                    href="{{ route($showRoute, $transaction) }}"
                                    class="font-semibold text-slate-900 hover:text-blue-600 hover:no-underline"
                                >
                                    {{ $transaction->transaction_number }}
                                </a>
                            </td>
                            <td class="py-4">
                                <x-badge :variant="$transaction->type === 'income' ? 'success' : 'danger'">
                                    {{ $transaction->type_label }}
                                </x-badge>
                            </td>
                            <td class="hidden py-4 text-slate-600 md:table-cell">{{ $transaction->category?->name ?: '—' }}</td>
                            <td class="hidden max-w-xs truncate py-4 text-slate-600 lg:table-cell">
                                {{ \Illuminate\Support\Str::limit($transaction->description, 60) }}
                            </td>
                            <td @class([
                                'whitespace-nowrap py-4 text-right font-semibold',
                                'text-emerald-700' => $transaction->type === 'income',
                                'text-red-600' => $transaction->type === 'expense',
                            ])>
                                {{ $transaction->type === 'income' ? '+' : '-' }}
                                Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <x-button
                                    variant="outline"
                                    size="sm"
                                    :href="route($showRoute, $transaction)"
                                    icon="eye"
                                >
                                    Detail
                                </x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-slate-200 bg-slate-50 font-semibold text-slate-900">
                        <td class="px-5 py-4" colspan="6">Total pemasukan - pengeluaran</td>
                        <td class="whitespace-nowrap py-4 text-right">
                            Rp {{ number_format($summary['income'] - $summary['expense'], 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-4"></td>
                    </tr>
                </tfoot>
            </x-table>

            <div class="border-t border-slate-100 px-5 py-4">
                <x-pagination :paginator="$transactions" />
            </div>
        @endif
    </x-card>

    <p class="mt-3 text-xs text-slate-500">
        Saldo akhir dihitung dari saldo awal ditambah total pemasukan dikurangi total pengeluaran sesuai filter.
        Transaksi berstatus dibatalkan tidak dihitung pada laporan ini.
    </p>
@endsection
