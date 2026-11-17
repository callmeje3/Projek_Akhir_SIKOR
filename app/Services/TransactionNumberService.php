<?php

namespace App\Services;

use App\Models\Transaction;
use DateTimeInterface;

class TransactionNumberService
{
    /**
     * Membuat nomor transaksi unik dengan format:
     * TRX-{IN|EX}-YYYYMMDD-XXXX (contoh: TRX-IN-20261117-0001).
     *
     * PENTING: saat dipakai di operasi pengguna nyata, panggil di dalam
     * DB::transaction() agar hitungan tidak bentrok antar proses (FASE 7).
     */
    public static function generate(string $type, DateTimeInterface $date): string
    {
        $code = $type === 'income' ? 'IN' : 'EX';
        $prefix = sprintf('TRX-%s-%s-', $code, $date->format('Ymd'));

        $count = Transaction::query()
            ->where('type', $type)
            ->whereDate('transaction_date', $date->format('Y-m-d'))
            ->count();

        return $prefix.str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }
}
