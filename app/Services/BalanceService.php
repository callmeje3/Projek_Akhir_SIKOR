<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\CarbonInterface;

class BalanceService
{
    /**
     * Menghitung total pemasukan, pengeluaran, dan saldo.
     *
     * Aturan bisnis (docs/PRD.md no.1 & no.4):
     * - Saldo = SUM(income) - SUM(expense).
     * - Hanya transaksi status 'active' yang dihitung; transaksi
     *   'cancelled' otomatis keluar dari perhitungan.
     * - Saldo TIDAK disimpan di database, selalu dihitung dari data
     *   agar konsisten.
     *
     * Filter periode opsional (dipakai dashboard & laporan Anggota 4).
     */
    public static function totals(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $query = Transaction::query()->where('status', 'active');

        if ($from !== null) {
            $query->whereDate('transaction_date', '>=', $from->format('Y-m-d'));
        }

        if ($to !== null) {
            $query->whereDate('transaction_date', '<=', $to->format('Y-m-d'));
        }

        $totals = $query
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense")
            ->first();

        $income = (float) $totals->income;
        $expense = (float) $totals->expense;

        return [
            'income' => $income,
            'expense' => $expense,
            'saldo' => $income - $expense,
        ];
    }
}
