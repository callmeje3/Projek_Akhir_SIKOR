@extends('layouts.app')

@section('title', 'Monitoring Uang Kas')

@section('content')
    <x-page-header
        title="Monitoring Uang Kas"
        description="Pantau status pembayaran uang kas seluruh anggota berdasarkan bulan dan tahun."
        eyebrow="Keuangan"
    >
        <x-slot:actions>
            <x-button icon="plus" data-modal-open="cash-payment-modal">Catat pembayaran</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-5 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
        <x-card title="Filter periode" description="Pilih bulan, tahun, dan status yang ingin ditampilkan.">
            <form
                method="GET"
                action="{{ route('cash-payments.index') }}"
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_110px_minmax(0,1fr)] lg:items-end"
            >
                <x-select name="month" label="Bulan" required>
                    @foreach ($months as $value => $label)
                        <option value="{{ $value }}" @selected($month === $value)>{{ $label }}</option>
                    @endforeach
                </x-select>

                <x-select name="year" label="Tahun" required>
                    @foreach ($years as $value)
                        <option value="{{ $value }}" @selected($year === $value)>{{ $value }}</option>
                    @endforeach
                </x-select>

                <x-select name="status" label="Status">
                    <option value="">Semua status</option>
                    <option value="paid" @selected($status === 'paid')>Sudah bayar</option>
                    <option value="unpaid" @selected($status === 'unpaid')>Belum bayar</option>
                </x-select>

                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-3">
                    <x-button type="submit" icon="search">Terapkan</x-button>
                    <x-button variant="outline" :href="route('cash-payments.index')">Reset</x-button>
                    <span class="ml-auto self-center text-xs text-slate-500">
                        Ringkasan mengikuti bulan dan tahun.
                    </span>
                </div>
            </form>
        </x-card>

        <x-card
            title="Nominal kas periode"
            description="Nominal ini menjadi acuan status lunas dan total kekurangan."
        >
            <form method="POST" action="{{ route('cash-payments.period.update') }}" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="period_month" value="{{ $month }}">
                <input type="hidden" name="period_year" value="{{ $year }}">

                <x-input
                    name="period_amount"
                    type="number"
                    min="0.01"
                    step="0.01"
                    label="Nominal kas per anggota (Rp)"
                    :value="$obligation"
                    hint="Belum ada nominal default; isi sesuai aturan organisasi."
                    required
                />

                <div class="flex flex-wrap items-center gap-2">
                    <x-button type="submit" variant="outline" icon="wallet">Simpan nominal</x-button>

                    @if ($period)
                        <x-badge variant="blue" dot>Nominal aktif</x-badge>
                    @else
                        <x-badge variant="warning" dot>Belum diatur</x-badge>
                    @endif
                </div>

                <p class="text-xs text-slate-500">
                    Berlaku untuk <span class="font-semibold text-slate-700">{{ $periodLabel }}</span>.
                    Pembayaran bertahap dihitung dari total pembayaran.
                </p>
            </form>
        </x-card>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat-card
            label="Total anggota"
            :value="number_format($summary['members'], 0, ',', '.')"
            icon="members"
            tone="slate"
            :hint="$periodLabel"
        />
        <x-stat-card
            label="Sudah bayar"
            :value="$hasObligation ? number_format($summary['paid'], 0, ',', '.') : '—'"
            icon="check"
            tone="emerald"
            :hint="$hasObligation ? 'Lunas pada periode ini' : 'Nominal belum diatur'"
        />
        <x-stat-card
            label="Belum bayar"
            :value="$hasObligation ? number_format($summary['unpaid'], 0, ',', '.') : '—'"
            icon="warning"
            tone="red"
            :hint="$hasObligation ? 'Termasuk pembayaran sebagian' : 'Nominal belum diatur'"
        />
        <x-stat-card
            label="Terkumpul"
            :value="'Rp '.number_format($summary['collected'], 0, ',', '.')"
            icon="income"
            tone="blue"
            :hint="'Pemasukan kas '.$periodLabel"
        />
        <x-stat-card
            label="Belum terkumpul"
            :value="$summary['uncollected'] !== null ? 'Rp '.number_format($summary['uncollected'], 0, ',', '.') : '—'"
            icon="wallet"
            tone="amber"
            :hint="$summary['uncollected'] !== null ? 'Sisa kewajiban periode ini' : 'Atur nominal kas terlebih dahulu'"
        />
    </div>

    <x-card
        class="mt-5"
        title="Status pembayaran anggota"
        :description="$periodLabel.' · '.$rows->total().' anggota sesuai filter.'"
        padding="p-0"
    >
        @if ($rows->isEmpty())
            <x-empty-state
                icon="members"
                title="Belum ada anggota yang cocok"
                description="Ubah filter status, atau pastikan anggota sudah terdaftar pada periode ini."
            />
        @else
            <x-table caption="Status pembayaran uang kas {{ $periodLabel }}">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                        <th class="px-4 py-3 text-left">Anggota</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 text-left md:table-cell">Nominal kas</th>
                        <th class="whitespace-nowrap px-4 py-3 text-left">Dibayar</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 text-left lg:table-cell">Periode</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 text-left sm:table-cell">Tanggal bayar</th>
                        <th class="whitespace-nowrap px-4 py-3 text-left">Status</th>
                        <th class="hidden px-4 py-3 text-left xl:table-cell">Catatan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $row)
                        @php
                            $member = $row['member'];
                            $latestPayment = $row['latest_payment'];
                        @endphp

                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a
                                    href="{{ route('cash-payments.history', $member) }}"
                                    class="font-semibold text-slate-900 hover:text-blue-600 hover:no-underline"
                                >
                                    {{ $member->full_name }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $member->nim }} · {{ $member->position }}
                                    @if ($member->status !== 'active')
                                        · Nonaktif
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-slate-500 md:hidden">
                                    Nominal:
                                    {{ $obligation !== null ? 'Rp '.number_format($obligation, 0, ',', '.') : 'belum diatur' }}
                                    · Dibayar: Rp {{ number_format($row['paid'], 0, ',', '.') }}
                                </p>
                                @if ($latestPayment)
                                    <p class="mt-1 text-xs text-slate-500 sm:hidden">
                                        {{ $latestPayment->paid_at?->format('d-m-Y') }}
                                        @if ($latestPayment->note)
                                            · {{ \Illuminate\Support\Str::limit($latestPayment->note, 45) }}
                                        @endif
                                    </p>
                                @endif
                            </td>

                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-600 md:table-cell">
                                {{ $obligation !== null ? 'Rp '.number_format($obligation, 0, ',', '.') : '—' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="font-semibold text-slate-900">
                                    Rp {{ number_format($row['paid'], 0, ',', '.') }}
                                </span>

                                @if ($row['payments_count'] > 1)
                                    <p class="text-xs text-slate-500">{{ $row['payments_count'] }} pembayaran</p>
                                @endif

                                @if ($row['status'] === 'unpaid' && $row['paid'] > 0 && $row['remaining'] !== null)
                                    <p class="text-xs text-amber-600">
                                        Sisa Rp {{ number_format($row['remaining'], 0, ',', '.') }}
                                    </p>
                                @endif
                            </td>

                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-600 lg:table-cell">
                                {{ $periodLabel }}
                            </td>

                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-600 sm:table-cell">
                                {{ $latestPayment?->paid_at?->format('d-m-Y') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($row['status'] === 'paid')
                                    <x-badge variant="success" dot>Sudah bayar</x-badge>
                                @elseif ($row['status'] === 'unpaid')
                                    <x-badge variant="danger" dot>Belum bayar</x-badge>
                                @else
                                    <x-badge variant="neutral" dot>Belum diatur</x-badge>
                                @endif
                            </td>

                            <td class="hidden max-w-[220px] px-4 py-3 text-slate-600 xl:table-cell">
                                @if ($latestPayment?->note)
                                    <span title="{{ $latestPayment->note }}">
                                        {{ \Illuminate\Support\Str::limit($latestPayment->note, 60) }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    @if ($latestPayment)
                                        <x-button
                                            size="sm"
                                            variant="outline"
                                            icon="edit"
                                            :href="route('cash-payments.edit', $latestPayment)"
                                        >
                                            Edit
                                        </x-button>
                                    @else
                                        <x-button
                                            size="sm"
                                            variant="outline"
                                            icon="edit"
                                            :href="route('cash-payments.index', [
                                                'month' => $month,
                                                'year' => $year,
                                                'member' => $member->id,
                                                'open_payment' => 1,
                                            ])"
                                        >
                                            Edit
                                        </x-button>
                                    @endif

                                    <x-button
                                        size="sm"
                                        variant="outline"
                                        :href="route('cash-payments.history', $member)"
                                    >
                                        Riwayat
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="border-t border-slate-100 p-4">
                <x-pagination :paginator="$rows" />
            </div>
        @endif
    </x-card>

    <x-modal
        id="cash-payment-modal"
        :title="$openPaymentModal && $selectedMemberId ? 'Edit status pembayaran' : 'Catat pembayaran uang kas'"
        :description="$openPaymentModal && $selectedMemberId
            ? 'Anggota dan periode sudah dipilih. Simpan pembayaran untuk mengubah status menjadi Sudah Bayar.'
            : 'Pembayaran akan otomatis masuk ke transaksi pemasukan kategori Iuran Anggota.'"
    >
        @if ($openPaymentModal && $selectedMemberId)
            <x-alert variant="info" class="mb-4">
                Isi nominal dan tanggal pembayaran. Setelah disimpan, anggota ini akan tercatat Sudah Bayar
                dan transaksi pemasukan dibuat otomatis.
            </x-alert>
        @endif

        @if (! $hasObligation)
            <x-alert variant="warning" class="mb-4">
                Nominal kas {{ $periodLabel }} belum diatur. Atur nominal periode terlebih dahulu agar status
                pembayaran dapat dihitung.
            </x-alert>
        @endif

        <form method="POST" action="{{ route('cash-payments.store') }}" class="space-y-4">
            @csrf

            <div class="grid gap-3 sm:grid-cols-2">
                <x-select name="period_month" label="Bulan pembayaran" required>
                    @foreach ($months as $value => $label)
                        <option value="{{ $value }}" @selected((int) old('period_month', $month) === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="period_year" label="Tahun pembayaran" required>
                    @foreach ($years as $value)
                        <option value="{{ $value }}" @selected((int) old('period_year', $year) === $value)>
                            {{ $value }}
                        </option>
                    @endforeach
                </x-select>
            </div>

            <x-select name="member_id" label="Anggota" placeholder="Pilih anggota" required>
                @foreach ($members as $memberOption)
                    <option value="{{ $memberOption->id }}" @selected((string) old('member_id', $selectedMemberId) === (string) $memberOption->id)>
                        {{ $memberOption->full_name }} — {{ $memberOption->nim }}{{ $memberOption->status === 'active' ? '' : ' (nonaktif)' }}
                    </option>
                @endforeach
            </x-select>

            <div class="grid gap-3 sm:grid-cols-2">
                <x-input
                    name="amount"
                    type="number"
                    min="0.01"
                    step="0.01"
                    label="Nominal pembayaran (Rp)"
                    :value="$obligation"
                    hint="Tidak boleh melebihi sisa kewajiban anggota pada periode tersebut."
                    required
                />

                <x-input
                    name="paid_at"
                    type="date"
                    label="Tanggal pembayaran"
                    :value="now()->format('Y-m-d')"
                    max="{{ now()->format('Y-m-d') }}"
                    required
                />
            </div>

            <x-textarea
                name="note"
                label="Catatan (opsional)"
                rows="3"
                placeholder="Contoh: pembayaran bertahap atau titipan."
            />

            <div class="flex flex-wrap justify-end gap-2">
                <x-button type="button" variant="outline" data-modal-close>Batal</x-button>
                <x-button type="submit" icon="check">Simpan pembayaran</x-button>
            </div>
        </form>
    </x-modal>
@endsection

@push('scripts')
    <script>
        @if ($openPaymentModal || $errors->hasAny(['member_id', 'amount', 'paid_at', 'note', 'period_month', 'period_year']))
            document.getElementById('cash-payment-modal')?.showModal();
        @endif
    </script>
@endpush
