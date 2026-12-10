<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinancialReportSummarySheet implements Export, FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private readonly array $data) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $summary = $this->data['summary'];

        return [
            ['LAPORAN KEUANGAN SIKOR'],
            ['Sistem Informasi Kas Organisasi Mahasiswa'],
            [],
            ['Periode', $this->data['periodLabel']],
            ['Jenis laporan', $this->data['reportLabel']],
            ['Kategori', $this->data['categoryLabel']],
            [],
            ['Saldo awal', $summary['opening']],
            ['Total pemasukan', $summary['income']],
            ['Total pengeluaran', $summary['expense']],
            ['Saldo akhir', $summary['closing']],
            [],
            ['Jumlah transaksi', $summary['count'].' transaksi'],
            ['Dibuat pada', $this->data['generatedAt']->format('d-m-Y H:i')],
            ['Dibuat oleh', auth()->user()?->name ?? 'Sistem'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => '"Rp" #,##0',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            'A8:A11' => ['font' => ['bold' => true]],
        ];
    }
}
