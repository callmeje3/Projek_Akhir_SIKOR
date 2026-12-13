<?php

namespace App\Models;

use Database\Factories\CashPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['member_id', 'period_year', 'period_month', 'amount', 'paid_at', 'note', 'transaction_id', 'user_id'])]
class CashPayment extends Model
{
    /** @use HasFactory<CashPaymentFactory> */
    use HasFactory;

    /**
     * Cast atribut pembayaran.
     */
    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'amount' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    /**
     * Anggota yang membayar.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Transaksi pemasukan yang dihasilkan pembayaran ini.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Pengguna yang mencatat pembayaran.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label periode pembayaran untuk tampilan.
     */
    public function getPeriodLabelAttribute(): string
    {
        return CashPeriod::MONTH_NAMES[$this->period_month].' '.$this->period_year;
    }
}
