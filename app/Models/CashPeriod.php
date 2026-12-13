<?php

namespace App\Models;

use Database\Factories\CashPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['year', 'month', 'amount'])]
class CashPeriod extends Model
{
    /** @use HasFactory<CashPeriodFactory> */
    use HasFactory;

    /**
     * Nama bulan Indonesia yang dipakai konsisten di layar dan laporan.
     *
     * @var array<int, string>
     */
    public const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Cast atribut periode.
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Label periode untuk tampilan.
     */
    public function getPeriodLabelAttribute(): string
    {
        return self::MONTH_NAMES[$this->month].' '.$this->year;
    }
}
