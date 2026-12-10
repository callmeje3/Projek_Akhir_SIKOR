@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-header
        title="Dashboard"
        description="Ringkasan keuangan dan aktivitas organisasi secara aktual."
        eyebrow="Ikhtisar"
    >
        <x-slot:actions>
            <x-button :href="route('reports.index')" variant="outline" icon="report">Buka laporan</x-button>
            <x-button :href="route('income.create')" icon="plus">Catat transaksi</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-5" padding="p-4">
        <form
            method="GET"
            action="{{ route('dashboard') }}"
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,200px)_minmax(0,200px)_auto] lg:items-end"
        >
            <x-input name="date_from" type="date" label="Dari tanggal" :value="$dateFrom" />
            <x-input name="date_to" type="date" label="Sampai tanggal" :value="$dateTo" />

            <div class="flex flex-wrap gap-2">
                <x-button type="submit" icon="search">Terapkan</x-button>
                <x-button variant="outline" :href="route('dashboard')">Reset</x-button>
            </div>
        </form>

        <p class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <x-badge :variant="$isFiltered ? 'blue' : 'neutral'" dot>{{ $periodLabel }}</x-badge>
            <span>Statistik mengikuti periode terpilih. Grafik selalu menampilkan enam bulan terakhir.</span>
        </p>
    </x-card>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card
            label="Total saldo"
            :value="'Rp '.number_format($totals['saldo'], 0, ',', '.')"
            icon="wallet"
            tone="blue"
            :hint="$periodLabel"
        />
        <x-stat-card
            label="Total pemasukan"
            :value="'Rp '.number_format($totals['income'], 0, ',', '.')"
            icon="income"
            tone="emerald"
            :hint="$periodLabel"
        />
        <x-stat-card
            label="Total pengeluaran"
            :value="'Rp '.number_format($totals['expense'], 0, ',', '.')"
            icon="expense"
            tone="red"
            :hint="$periodLabel"
        />
        <x-stat-card
            label="Jumlah anggota"
            :value="number_format($memberCount, 0, ',', '.')"
            icon="members"
            tone="slate"
            :hint="$activeMemberCount.' anggota aktif'"
        />
        <x-stat-card
            label="Jumlah transaksi"
            :value="number_format($transactionCount, 0, ',', '.')"
            icon="document"
            tone="amber"
            hint="Transaksi aktif pada periode ini"
        />
        <x-stat-card
            label="Kegiatan organisasi"
            :value="number_format($activityTotal, 0, ',', '.')"
            icon="activity"
            tone="blue"
            :hint="$activityCounts['ongoing'].' sedang berlangsung'"
        />
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <x-card class="xl:col-span-2" title="Pemasukan vs pengeluaran" description="Enam bulan terakhir">
            @if ($hasChartData)
                <div data-chart-wrapper class="relative h-72 sm:h-80">
                    <canvas
                        data-finance-chart
                        role="img"
                        aria-label="Grafik pemasukan dan pengeluaran enam bulan terakhir"
                    ></canvas>
                </div>

                <p data-chart-fallback class="hidden px-2 py-10 text-center text-sm text-slate-500">
                    Grafik tidak dapat dimuat. Data tetap tersedia pada tabel transaksi dan laporan.
                </p>
            @else
                <x-empty-state
                    icon="chart"
                    title="Belum ada data grafik"
                    description="Grafik akan muncul setelah ada transaksi pemasukan atau pengeluaran dalam enam bulan terakhir."
                />
            @endif
        </x-card>

        <x-card title="Ringkasan kegiatan" description="Status kegiatan organisasi">
            <x-slot:actions>
                <a href="{{ route('activities.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700 hover:no-underline">
                    Lihat semua
                </a>
            </x-slot:actions>

            <div class="grid grid-cols-2 gap-3">
                @foreach ([
                    ['status' => 'planned', 'label' => 'Direncanakan', 'variant' => 'info'],
                    ['status' => 'ongoing', 'label' => 'Sedang Berlangsung', 'variant' => 'warning'],
                    ['status' => 'completed', 'label' => 'Selesai', 'variant' => 'success'],
                    ['status' => 'cancelled', 'label' => 'Dibatalkan', 'variant' => 'danger'],
                ] as $item)
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                        <x-badge :variant="$item['variant']" dot>{{ $item['label'] }}</x-badge>
                        <p class="mt-2 text-xl font-bold tracking-tight text-slate-900">
                            {{ number_format($activityCounts[$item['status']], 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kegiatan terbaru</p>

                @if ($latestActivities->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada kegiatan yang dicatat.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach ($latestActivities as $activity)
                            <li class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a
                                        href="{{ route('activities.show', $activity) }}"
                                        class="block truncate text-sm font-semibold text-slate-900 hover:text-blue-600 hover:no-underline"
                                    >
                                        {{ $activity->name }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $activity->start_date?->format('d-m-Y') ?: '—' }}
                                        · {{ $activity->transactions_count }} transaksi
                                    </p>
                                </div>

                                <x-activity-status :status="$activity->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-card>
    </div>

    <x-card class="mt-5" title="Sepuluh transaksi terbaru" :description="$isFiltered ? 'Sesuai periode '.$periodLabel : 'Transaksi terakhir yang dicatat'" padding="p-0">
        <x-slot:actions>
            <x-button :href="route('reports.index', request()->only(['date_from', 'date_to']))" variant="outline" size="sm" icon="report">
                Lihat laporan
            </x-button>
        </x-slot:actions>

        @if ($latestTransactions->isEmpty())
            <x-empty-state
                icon="document"
                title="Belum ada transaksi"
                description="Statistik keuangan akan terisi setelah transaksi pemasukan atau pengeluaran pertama dicatat."
            >
                <x-slot:actions>
                    <x-button :href="route('income.create')" icon="plus">Catat pemasukan</x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <x-table caption="Sepuluh transaksi terbaru">
                <thead>
                    <tr class="bg-slate-50">
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="py-3">Nomor</th>
                        <th class="hidden py-3 md:table-cell">Kategori</th>
                        <th class="py-3">Jenis</th>
                        <th class="py-3 text-right">Nominal</th>
                        <th class="hidden px-5 py-3 text-right lg:table-cell">Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($latestTransactions as $transaction)
                        @php($showRoute = $transaction->type === 'income' ? 'income.show' : 'expense.show')
                        <tr class="transition hover:bg-slate-50/75">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">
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
                            <td class="hidden py-4 text-slate-600 md:table-cell">{{ $transaction->category?->name ?: '—' }}</td>
                            <td class="py-4">
                                <x-badge :variant="$transaction->type === 'income' ? 'success' : 'danger'">
                                    {{ $transaction->type_label }}
                                </x-badge>
                            </td>
                            <td class="whitespace-nowrap py-4 text-right font-semibold text-slate-900">
                                Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}
                            </td>
                            <td class="hidden px-5 py-4 text-right text-slate-500 lg:table-cell">
                                {{ $transaction->user?->name ?: '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-card>

    <script type="application/json" id="finance-chart-data">@json($chart)</script>
@endsection
