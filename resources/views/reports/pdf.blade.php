<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan {{ $periodLabel }} · SIKOR</title>
    <style>
        @page {
            margin: 26px 28px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1e293b;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9px;
            line-height: 1.45;
        }

        .brand {
            width: 100%;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 8px;
        }

        .brand td {
            vertical-align: bottom;
        }

        .brand .name {
            margin: 0;
            color: #0f172a;
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .brand .tagline {
            margin: 2px 0 0;
            color: #64748b;
            font-size: 8px;
        }

        .brand .printed {
            color: #64748b;
            font-size: 8px;
            text-align: right;
        }

        .title {
            margin: 18px 0 2px;
            color: #0f172a;
            font-size: 14px;
        }

        .period {
            margin: 0;
            color: #475569;
            font-size: 9px;
        }

        .meta {
            margin: 8px 0 14px;
            color: #475569;
            font-size: 8px;
        }

        .meta span {
            margin-right: 18px;
        }

        .summary {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: separate;
            border-spacing: 6px 0;
            table-layout: fixed;
        }

        .summary td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 7px 9px;
            vertical-align: top;
        }

        .summary .label {
            color: #64748b;
            font-size: 7px;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .summary .value {
            margin-top: 3px;
            color: #0f172a;
            font-size: 10px;
            font-weight: bold;
        }

        .summary .value.income {
            color: #047857;
        }

        .summary .value.expense {
            color: #b91c1c;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data thead th {
            border-bottom: 1.5px solid #94a3b8;
            background: #e2e8f0;
            padding: 6px 6px;
            color: #334155;
            font-size: 7px;
            letter-spacing: 0.4px;
            text-align: left;
            text-transform: uppercase;
        }

        table.data tbody td {
            border-bottom: 0.6px solid #e2e8f0;
            padding: 5px 6px;
            vertical-align: top;
        }

        table.data tfoot td {
            border-top: 1.5px solid #1e293b;
            padding: 6px 6px;
            font-weight: bold;
        }

        .number {
            text-align: right;
            white-space: nowrap;
        }

        .badge {
            padding: 1px 5px;
            font-size: 7px;
            font-weight: bold;
        }

        .badge.income {
            color: #047857;
        }

        .badge.expense {
            color: #b91c1c;
        }

        .empty {
            border: 1px dashed #cbd5e1;
            padding: 18px;
            color: #64748b;
            text-align: center;
        }

        .signature {
            width: 100%;
            margin-top: 24px;
            page-break-inside: avoid;
        }

        .signature td {
            vertical-align: top;
        }

        .signature .box {
            width: 190px;
            margin-left: auto;
            text-align: center;
        }

        .signature .space {
            height: 42px;
        }

        .signature .line {
            border-top: 0.8px solid #334155;
            padding-top: 4px;
            font-weight: bold;
        }

        .note {
            margin-top: 16px;
            border-top: 0.6px solid #e2e8f0;
            padding-top: 6px;
            color: #94a3b8;
            font-size: 7px;
        }
    </style>
</head>
<body>
    <table class="brand">
        <tr>
            <td>
                <p class="name">SIKOR</p>
                <p class="tagline">Sistem Informasi Kas Organisasi Mahasiswa</p>
            </td>
            <td class="printed">
                Dicetak {{ $generatedAt->format('d-m-Y H:i') }}<br>
                Oleh {{ auth()->user()?->name ?? 'Sistem' }}
            </td>
        </tr>
    </table>

    <h1 class="title">Laporan Keuangan {{ $periodLabel }}</h1>
    <p class="period">Jenis laporan: {{ $reportLabel }}</p>

    <div class="meta">
        <span>Kategori: <strong>{{ $categoryLabel }}</strong></span>
        <span>Jumlah transaksi: <strong>{{ number_format($summary['count'], 0, ',', '.') }}</strong></span>
    </div>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Saldo awal</div>
                <div class="value">Rp {{ number_format($summary['opening'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Total pemasukan</div>
                <div class="value income">Rp {{ number_format($summary['income'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Total pengeluaran</div>
                <div class="value expense">Rp {{ number_format($summary['expense'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Saldo akhir</div>
                <div class="value">Rp {{ number_format($summary['closing'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    @if ($transactions->isEmpty())
        <p class="empty">Belum ada transaksi pada periode ini untuk filter yang dipilih.</p>
    @else
        <table class="data">
            <colgroup>
                <col style="width: 4%;">
                <col style="width: 9%;">
                <col style="width: 15%;">
                <col style="width: 9%;">
                <col style="width: 14%;">
                <col>
                <col style="width: 13%;">
            </colgroup>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Nomor</th>
                    <th>Jenis</th>
                    <th>Kategori</th>
                    <th>Deskripsi</th>
                    <th class="number">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $transaction)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $transaction->transaction_date?->format('d-m-Y') ?: '—' }}</td>
                        <td>{{ $transaction->transaction_number }}</td>
                        <td>
                            <span @class(['badge', 'income' => $transaction->type === 'income', 'expense' => $transaction->type === 'expense'])>
                                {{ $transaction->type_label }}
                            </span>
                        </td>
                        <td>{{ $transaction->category?->name ?: '—' }}</td>
                        <td>{{ $transaction->description }}</td>
                        <td class="number">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="number">Saldo akhir</td>
                    <td class="number">Rp {{ number_format($summary['closing'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <table class="signature">
        <tr>
            <td></td>
            <td>
                <div class="box">
                    <p>Dibuat oleh,</p>
                    <div class="space"></div>
                    <p class="line">{{ auth()->user()?->name ?? 'Sistem' }}</p>
                </div>
            </td>
        </tr>
    </table>

    <p class="note">
        Laporan dihasilkan otomatis oleh SIKOR. Hanya transaksi berstatus aktif yang dihitung.
        Saldo akhir = saldo awal + total pemasukan - total pengeluaran.
    </p>
</body>
</html>
