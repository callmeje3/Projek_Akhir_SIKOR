@extends('layouts.app')

@section('title', 'Edit Pembayaran Uang Kas')

@section('content')
    <x-page-header
        title="Edit Pembayaran Uang Kas"
        :description="$payment->member->full_name.' · '.$payment->period_label"
        eyebrow="Uang Kas"
    >
        <x-slot:actions>
            <x-button
                variant="outline"
                :href="route('cash-payments.history', $payment->member_id)"
            >
                Kembali ke riwayat
            </x-button>
        </x-slot:actions>
    </x-page-header>

    @if (! $hasObligation)
        <x-alert variant="warning" class="mb-5">
            Nominal uang kas {{ $periodLabel }} belum diatur. Atur nominal periode terlebih dahulu dari halaman
            monitoring agar status pembayaran dapat dihitung.
        </x-alert>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <x-card
            title="Form pembayaran"
            description="Perbaiki data pembayaran atau sesuaikan status pembayaran anggota."
        >
            <form
                method="POST"
                action="{{ route('cash-payments.update', $payment) }}"
                class="space-y-4"
            >
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select name="period_month" label="Bulan pembayaran" required>
                        @foreach ($months as $value => $label)
                            <option
                                value="{{ $value }}"
                                @selected((int) old('period_month', $payment->period_month) === $value)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-select name="period_year" label="Tahun pembayaran" required>
                        @foreach (collect($years)->push((int) old('period_year', $payment->period_year))->unique()->sortDesc() as $value)
                            <option
                                value="{{ $value }}"
                                @selected((int) old('period_year', $payment->period_year) === (int) $value)
                            >
                                {{ $value }}
                            </option>
                        @endforeach
                    </x-select>
                </div>

                <x-select name="member_id" label="Anggota" required>
                    @foreach ($members as $memberOption)
                        <option
                            value="{{ $memberOption->id }}"
                            @selected((string) old('member_id', $payment->member_id) === (string) $memberOption->id)
                        >
                            {{ $memberOption->full_name }} — {{ $memberOption->nim }}{{ $memberOption->status === 'active' ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </x-select>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input
                        name="amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        label="Nominal pembayaran (Rp)"
                        :value="$isActive ? $payment->transaction?->amount : $payment->amount"
                        :hint="$hasObligation && $requiredAmount !== null
                            ? 'Isi Rp '.number_format($requiredAmount, 0, ',', '.').' untuk melunasi periode ini; nominal tidak boleh melebihi sisa kewajiban.'
                            : 'Atur nominal periode terlebih dahulu sebelum menandai Sudah Bayar.'"
                        required
                    />

                    <x-input
                        name="paid_at"
                        type="date"
                        label="Tanggal pembayaran"
                        :value="$payment->paid_at?->format('Y-m-d')"
                        max="{{ now()->format('Y-m-d') }}"
                        required
                    />
                </div>

                <x-select
                    name="status"
                    label="Status pembayaran"
                    hint="Belum Bayar akan membatalkan transaksi pemasukan terkait tanpa menghapus riwayat."
                    required
                >
                    <option value="paid" @selected(old('status', $isActive ? 'paid' : 'unpaid') === 'paid')>
                        Sudah Bayar
                    </option>
                    <option value="unpaid" @selected(old('status', $isActive ? 'paid' : 'unpaid') === 'unpaid')>
                        Belum Bayar
                    </option>
                </x-select>

                <x-textarea
                    name="note"
                    label="Catatan (opsional)"
                    rows="3"
                    :value="$payment->note"
                    placeholder="Contoh: koreksi nama, pembayaran bertahap, atau titipan."
                />

                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    <x-button
                        variant="outline"
                        :href="route('cash-payments.history', $payment->member_id)"
                    >
                        Batal
                    </x-button>
                    <x-button type="submit" icon="check">Simpan perubahan</x-button>
                </div>
            </form>
        </x-card>

        <div class="space-y-5">
            <x-card title="Ringkasan periode" :description="$periodLabel">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Status periode</dt>
                        <dd>
                            @if ($periodStatus === 'paid')
                                <x-badge variant="success" dot>Sudah bayar</x-badge>
                            @elseif ($periodStatus === 'unpaid')
                                <x-badge variant="danger" dot>Belum bayar</x-badge>
                            @else
                                <x-badge variant="neutral" dot>Belum diatur</x-badge>
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Nominal kewajiban</dt>
                        <dd class="font-semibold text-slate-900">
                            {{ $obligation !== null ? 'Rp '.number_format($obligation, 0, ',', '.') : '—' }}
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Total pembayaran aktif</dt>
                        <dd class="font-semibold text-slate-900">
                            Rp {{ number_format($activePaid, 0, ',', '.') }}
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Sisa kewajiban</dt>
                        <dd class="font-semibold text-amber-700">
                            {{ $remaining !== null ? 'Rp '.number_format($remaining, 0, ',', '.') : '—' }}
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                        <dt class="text-slate-500">Nominal untuk Sudah Bayar</dt>
                        <dd class="font-semibold text-blue-700">
                            {{ $requiredAmount !== null ? 'Rp '.number_format($requiredAmount, 0, ',', '.') : '—' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Transaksi pemasukan</p>

                    @if ($payment->transaction)
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <a
                                href="{{ route('income.show', $payment->transaction) }}"
                                class="text-sm font-semibold text-blue-600 hover:text-blue-700 hover:no-underline"
                            >
                                {{ $payment->transaction->transaction_number }}
                            </a>

                            @if ($payment->transaction->status === 'active')
                                <x-badge variant="success" dot>Aktif</x-badge>
                            @elseif ($payment->transaction->status === 'cancelled')
                                <x-badge variant="danger" dot>Dibatalkan</x-badge>
                            @else
                                <x-badge variant="neutral" dot>{{ $payment->transaction->status_label }}</x-badge>
                            @endif
                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Rp {{ number_format((float) $payment->transaction->amount, 0, ',', '.') }}
                            · {{ $payment->transaction->transaction_date?->format('d-m-Y') }}
                        </p>
                    @else
                        <p class="mt-2 text-sm text-slate-500">Transaksi pemasukan tidak ditemukan.</p>
                    @endif
                </div>
            </x-card>

            <x-card title="Panduan perubahan status">
                <ul class="space-y-2 text-sm text-slate-600">
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                        <span>
                            <strong class="text-slate-800">Sudah Bayar</strong> memperbarui transaksi pemasukan
                            terkait atau mengaktifkannya kembali. Nominal harus menutup sisa kewajiban periode.
                        </span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-red-500"></span>
                        <span>
                            <strong class="text-slate-800">Belum Bayar</strong> membatalkan transaksi pemasukan
                            terkait. Riwayat pembayaran tetap tersimpan dan tidak membuat transaksi baru.
                        </span>
                    </li>
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-500"></span>
                        <span>
                            Perubahan anggota, bulan, tahun, nominal, atau tanggal langsung memperbarui ringkasan
                            dan laporan bulanan.
                        </span>
                    </li>
                </ul>
            </x-card>
        </div>
    </div>
@endsection
