<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FinancialReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private readonly array $data) {}

    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        return [
            new FinancialReportSummarySheet($this->data),
            new FinancialReportTransactionsSheet($this->data['transactions']),
        ];
    }
}
