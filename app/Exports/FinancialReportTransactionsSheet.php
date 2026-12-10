<?php

namespace App\Exports;

use App\Models\Transaction;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinancialReportTransactionsSheet implements Export, FromCollection, ShouldAutoSize, WithColumnFormatting, WithFreezePane, WithHeadings, WithMapping, WithStyles, WithTitle
{
    private int $rowNumber = 0;

    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    public function __construct(private readonly Collection $transactions) {}

    public function title(): string
    {
        return 'Transaksi';
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function collection(): Collection
    {
        return $this->transactions;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Nomor Transaksi',
            'Jenis',
            'Kategori',
            'Anggota',
            'Kegiatan',
            'Deskripsi',
            'Nominal (Rp)',
            'Status',
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function map($transaction): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $transaction->transaction_date,
            $transaction->transaction_number,
            $transaction->type_label,
            $transaction->category?->name ?? '—',
            $transaction->member?->full_name ?? '—',
            $transaction->activity?->name ?? '—',
            $transaction->description,
            (float) $transaction->amount,
            $transaction->status_label,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => 'dd-mm-yyyy',
            'I' => '#,##0',
        ];
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
    }
}
