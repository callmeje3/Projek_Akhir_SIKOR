<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Keuangan {{ $periodLabel }} · SIKOR</title>
    <style>
        :root {
            color-scheme: light;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f1f5f9;
            color: #0f172a;
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.5;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            max-width: 1100px;
            margin: 24px auto 0;
            padding: 0 24px;
        }

        .toolbar a,
        .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            padding: 9px 16px;
            color: #0f172a;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar button {
            border-color: #2563eb;
            background: #2563eb;
            color: #ffffff;
        }

        .sheet {
            max-width: 1100px;
            margin: 16px auto 32px;
            border-radius: 16px;
            background: #ffffff;
            padding: 36px 40px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            border-bottom: 3px solid #1e293b;
            padding-bottom: 18px;
        }

        .brand h1 {
            margin: 0;
            font-size: 22px;
            letter-spacing: 0.14em;
        }

        .brand p {
            margin: 4px 0 0;
            color: #64748b;
            font-size: 12px;
        }

        .report-title {
            margin: 26px 0 2px;
            font-size: 19px;
        }

        .report-period {
            margin: 0;
            color: #475569;
        }

        .meta {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 28px;
            margin: 14px 0 20px;
            color: #475569;
            font-size: 12px;
        }

        .meta strong {
            color: #0f172a;
        }

        .summary {
            width: 100%;
            margin-bottom: 22px;
            border-collapse: separate;
            border-spacing: 10px 0;
            table-layout: fixed;
        }

        .summary td {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            vertical-align: top;
        }

        .summary .label {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .summary .value {
            margin-top: 4px;
            font-size: 16px;
            font-weight: 700;
        }

        .value.income {
            color: #047857;
        }

        .value.expense {
            color: #b91c1c;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data thead th {
            border-bottom: 2px solid #cbd5e1;
            background: #f1f5f9;
            padding: 9px 10px;
            color: #334155;
            font-size: 11px;
            letter-spacing: 0.04em;
            text-align: left;
            text-transform: uppercase;
        }

        table.data tbody td {
            border-bottom: 1px solid #e2e8f0;
            padding: 9px 10px;
            vertical-align: top;
        }

        table.data tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        table.data .number {
            text-align: right;
            white-space: nowrap;
        }

        table.data tfoot td {
            border-top: 2px solid #1e293b;
            padding: 11px 10px;
            font-weight: 700;
        }

        .badge {
            display: inline-block;
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 10px;
            font-weight: 700;
        }

        .badge.income {
            background: #d1fae5;
            color: #047857;
        }

        .badge.expense {
            background: #fee2e2;
            color: #b91c1c;
        }

        .empty {
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 26px;
            color: #64748b;
            text-align: center;
        }

        .signature {
            display: flex;
            justify-content: flex-end;
            margin-top: 36px;
            page-break-inside: avoid;
        }

        .signature div {
            min-width: 220px;
            text-align: center;
        }

        .signature .space {
            height: 56px;
        }

        .signature .name {
            border-top: 1px solid #334155;
            padding-top: 6px;
            font-weight: 700;
        }

        .footer-note {
            margin-top: 22px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            color: #94a3b8;
            font-size: 10px;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .toolbar {
                display: none;
            }

            .sheet {
                max-width: none;
                margin: 0;
                border-radius: 0;
                padding: 0;
                box-shadow: none;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('reports.index', request()->query()) }}">Kembali ke laporan</a>
        <button type="button" onclick="window.print()">Cetak laporan</button>
    </div>

    <main class="sheet">
        <header class="brand">
            <div>
                <h1>SIKOR</h1>
                <p>Sistem Informasi Kas Organisasi Mahasiswa</p>
            </div>
            <p>Dicetak {{ $generatedAt->format('d-m-Y H:i') }}</p>
        </header>

        <h2 class="report-title">Laporan Keuangan {{ $periodLabel }}</h2>
        <p class="report-period">Jenis laporan: {{ $reportLabel }}</p>

        <div class="meta">
            <span>Kategori: <strong>{{ $categoryLabel }}</strong></span>
            <span>Jumlah transaksi: <strong>{{ number_format($summary['count'], 0, ',', '.') }}</strong></span>
            <span>Oleh: <strong>{{ auth()->user()?->name ?? 'Sistem' }}</strong></span>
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
                <thead>
                    <tr>
                        <th style="width: 34px;">No</th>
                        <th style="width: 82px;">Tanggal</th>
                        <th style="width: 130px;">Nomor</th>
                        <th style="width: 82px;">Jenis</th>
                        <th style="width: 120px;">Kategori</th>
                        <th>Deskripsi</th>
                        <th style="width: 120px; text-align: right;">Nominal</th>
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
                        <td colspan="6" style="text-align: right;">Saldo akhir</td>
                        <td class="number">Rp {{ number_format($summary['closing'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <div class="signature">
            <div>
                <p>Dibuat oleh,</p>
                <div class="space"></div>
                <p class="name">{{ auth()->user()?->name ?? 'Sistem' }}</p>
            </div>
        </div>

        <p class="footer-note">
            Laporan dihasilkan otomatis oleh SIKOR. Hanya transaksi berstatus aktif yang dihitung.
            Saldo akhir = saldo awal + total pemasukan - total pengeluaran.
        </p>
    </main>
</body>
</html>
