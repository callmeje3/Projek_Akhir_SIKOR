@extends('layouts.app')

@section('title', 'Riwayat Uang Kas')

@section('content')
    <x-page-header
        title="Riwayat Uang Kas"
        :description="$member->full_name.' · '.$member->nim"
        eyebrow="Anggota"
    >
        <x-slot:actions>
            <x-button variant="outline" :href="route('cash-payments.index')">Kembali ke monitoring</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card
            label="Total pembayaran"
            :value="number_format($paymentCount, 0, ',', '.')"
            icon="document"
            tone="slate"
            hint="Seluruh pembayaran tercatat"
        />
        <x-stat-card
            label="Total terkumpul"
            :value="'Rp '.number_format($totalPaid, 0, ',', '.')"
            icon="income"
            tone="emerald"
            hint="Hanya transaksi aktif"
        />
        <x-stat-card
            label="Pembayaran terakhir"
            :value="$payments->first()?->paid_at?->format('d-m-Y') ?? '—'"
            icon="wallet"
            tone="blue"
            :hint="$payments->first()?->period_label ?? 'Belum ada pembayaran'"
        />
    </div>

    <x-card class="mt-5" title="Profil anggota" description="Data anggota yang terhubung dengan pembayaran kas.">
        <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $member->full_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">NIM</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $member->nim }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jabatan</dt>
                <dd class="mt-1 text-sm text-slate-700">{{ $member->position }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bergabung</dt>
                <dd class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-700">
                    {{ $member->join_date?->format('d-m-Y') ?? '—' }}
                    <x-badge :variant="$member->status === 'active' ? 'success' : 'neutral'" dot>
                        {{ $member->status_label }}
                    </x-badge>
                </dd>
            </div>
        </dl>
    </x-card>

    <x-card
        class="mt-5"
        title="Daftar pembayaran"
        description="Riwayat pembayaran uang kas anggota dari waktu ke waktu."
        padding="p-0"
    >
        @if ($payments->isEmpty())
            <x-empty-state
                icon="wallet"
                title="Belum ada pembayaran"
                description="Pembayaran uang kas anggota ini belum pernah dicatat."
            >
                <x-slot:actions>
                    <x-button :href="route('cash-payments.index')" icon="plus">Buka monitoring</x-button>
                </x-slot:actions>
            </x-empty-state>
        @else
            <x-table caption="Riwayat pembayaran uang kas {{ $member->full_name }}">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                        <th class="px-4 py-3 text-left">Periode</th>
                        <th class="whitespace-nowrap px-4 py-3 text-left">Nominal</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 text-left sm:table-cell">Tanggal bayar</th>
                        <th class="hidden px-4 py-3 text-left lg:table-cell">Catatan</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 text-left md:table-cell">Transaksi</th>
                        <th class="hidden whitespace-nowrap px-4 py-3 text-left xl:table-cell">Dicatat oleh</th>
                        <th class="whitespace-nowrap px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($payments as $payment)
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900">{{ $payment->period_label }}</p>
                                <p class="mt-1 text-xs text-slate-500 sm:hidden">
                                    {{ $payment->paid_at?->format('d-m-Y') }}
                                    @if ($payment->note)
                                        · {{ \Illuminate\Support\Str::limit($payment->note, 40) }}
                                    @endif
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">
                                Rp {{ number_format((float) ($payment->transaction?->status === 'active' ? $payment->transaction->amount : $payment->amount), 0, ',', '.') }}
                            </td>
                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-600 sm:table-cell">
                                {{ $payment->paid_at?->format('d-m-Y') ?? '—' }}
                            </td>
                            <td class="hidden max-w-[240px] px-4 py-3 text-slate-600 lg:table-cell">
                                @if ($payment->note)
                                    <span title="{{ $payment->note }}">
                                        {{ \Illuminate\Support\Str::limit($payment->note, 70) }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-4 py-3 md:table-cell">
                                @if ($payment->transaction)
                                    <a
                                        href="{{ route('income.show', $payment->transaction) }}"
                                        class="font-semibold text-blue-600 hover:text-blue-700 hover:no-underline"
                                    >
                                        {{ $payment->transaction->transaction_number }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-4 py-3 text-slate-600 xl:table-cell">
                                {{ $payment->user?->name ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($payment->transaction?->status === 'active')
                                    <x-badge variant="success" dot>Aktif</x-badge>
                                @elseif ($payment->transaction?->status === 'cancelled')
                                    <x-badge variant="danger" dot>Dibatalkan</x-badge>
                                @else
                                    <x-badge variant="neutral" dot>Tidak diketahui</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <x-button
                                    size="sm"
                                    variant="outline"
                                    icon="edit"
                                    :href="route('cash-payments.edit', $payment)"
                                >
                                    Edit
                                </x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="border-t border-slate-100 p-4">
                <x-pagination :paginator="$payments" />
            </div>
        @endif
    </x-card>
@endsection
