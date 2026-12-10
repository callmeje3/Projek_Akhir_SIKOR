<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    /**
     * Query transaksi aktif sesuai filter laporan.
     *
     * @param  array{date_from?: string|null, date_to?: string|null, type?: string|null, category_id?: int|string|null}  $filters
     */
    public function query(array $filters): Builder
    {
        return Transaction::query()
            ->with(['category', 'member', 'activity', 'user'])
            ->where('status', 'active')
            ->when($filters['type'] ?? null, function (Builder $query, string $type): void {
                $query->where('type', $type);
            })
            ->when($filters['category_id'] ?? null, function (Builder $query, int|string $categoryId): void {
                $query->where('category_id', (int) $categoryId);
            })
            ->when($filters['date_from'] ?? null, function (Builder $query, string $date): void {
                $query->whereDate('transaction_date', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function (Builder $query, string $date): void {
                $query->whereDate('transaction_date', '<=', $date);
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }

    /**
     * Ringkasan laporan: pemasukan, pengeluaran, saldo awal, dan saldo akhir.
     *
     * Saldo awal dihitung dari seluruh transaksi aktif sebelum tanggal mulai,
     * sedangkan saldo akhir memakai rumus saldo awal + pemasukan - pengeluaran
     * sesuai filter yang dipilih.
     *
     * @param  array{date_from?: string|null, date_to?: string|null, type?: string|null, category_id?: int|string|null}  $filters
     * @return array{income: float, expense: float, opening: float, closing: float, count: int}
     */
    public function summary(array $filters): array
    {
        $base = $this->query($filters);

        $income = (float) (clone $base)->where('type', 'income')->sum('amount');
        $expense = (float) (clone $base)->where('type', 'expense')->sum('amount');
        $count = (clone $base)->count();

        $opening = 0.0;

        if (! empty($filters['date_from'])) {
            $opening = BalanceService::totals(
                null,
                CarbonImmutable::parse($filters['date_from'])->subDay(),
            )['saldo'];
        }

        return [
            'income' => $income,
            'expense' => $expense,
            'opening' => $opening,
            'closing' => $opening + $income - $expense,
            'count' => $count,
        ];
    }
}
