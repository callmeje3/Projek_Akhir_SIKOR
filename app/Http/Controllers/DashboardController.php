<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Activity;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\BalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Nama bulan singkat berbahasa Indonesia untuk label grafik.
     *
     * @var array<int, string>
     */
    private const MONTH_NAMES = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Tampilkan ringkasan keuangan, grafik, dan aktivitas organisasi.
     */
    public function index(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $from = $dateFrom !== null ? CarbonImmutable::parse($dateFrom)->startOfDay() : null;
        $to = $dateTo !== null ? CarbonImmutable::parse($dateTo)->endOfDay() : null;

        $totals = BalanceService::totals($from, $to);

        $transactionCount = Transaction::query()
            ->where('status', 'active')
            ->when($from !== null, fn (Builder $query) => $query->whereDate('transaction_date', '>=', $from->format('Y-m-d')))
            ->when($to !== null, fn (Builder $query) => $query->whereDate('transaction_date', '<=', $to->format('Y-m-d')))
            ->count();

        $latestTransactions = Transaction::query()
            ->with(['category', 'member', 'user'])
            ->where('status', 'active')
            ->when($from !== null, fn (Builder $query) => $query->whereDate('transaction_date', '>=', $from->format('Y-m-d')))
            ->when($to !== null, fn (Builder $query) => $query->whereDate('transaction_date', '<=', $to->format('Y-m-d')))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $activityCounts = array_fill_keys(['planned', 'ongoing', 'completed', 'cancelled'], 0);

        Activity::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->each(function (mixed $total, string $status) use (&$activityCounts): void {
                if (array_key_exists($status, $activityCounts)) {
                    $activityCounts[$status] = (int) $total;
                }
            });

        $latestActivities = Activity::query()
            ->withCount('transactions')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $chart = $this->monthlyChart();

        return view('dashboard.index', [
            'totals' => $totals,
            'memberCount' => Member::query()->count(),
            'activeMemberCount' => Member::query()->where('status', 'active')->count(),
            'transactionCount' => $transactionCount,
            'latestTransactions' => $latestTransactions,
            'activityCounts' => $activityCounts,
            'activityTotal' => array_sum($activityCounts),
            'latestActivities' => $latestActivities,
            'chart' => $chart,
            'hasChartData' => array_sum($chart['income']) + array_sum($chart['expense']) > 0,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'periodLabel' => $this->periodLabel($dateFrom, $dateTo),
            'isFiltered' => $dateFrom !== null || $dateTo !== null,
        ]);
    }

    /**
     * Label periode filter yang sedang aktif.
     */
    private function periodLabel(?string $dateFrom, ?string $dateTo): string
    {
        if ($dateFrom === null && $dateTo === null) {
            return 'Semua periode';
        }

        if ($dateFrom !== null && $dateTo !== null) {
            return $this->formatDate($dateFrom).' s.d. '.$this->formatDate($dateTo);
        }

        return $dateFrom !== null
            ? 'Sejak '.$this->formatDate($dateFrom)
            : 'Sampai '.$this->formatDate($dateTo);
    }

    /**
     * Format tanggal untuk tampilan.
     */
    private function formatDate(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d-m-Y');
    }

    /**
     * Agregat pemasukan dan pengeluaran enam bulan terakhir.
     *
     * @return array{labels: array<int, string>, income: array<int, float>, expense: array<int, float>}
     */
    private function monthlyChart(): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(5);

        $buckets = Transaction::query()
            ->where('status', 'active')
            ->whereDate('transaction_date', '>=', $start->format('Y-m-d'))
            ->get(['type', 'transaction_date', 'amount'])
            ->groupBy(fn (Transaction $transaction): string => $transaction->transaction_date->format('Y-m'))
            ->map(function ($transactions): array {
                return [
                    'income' => (float) $transactions->where('type', 'income')->sum('amount'),
                    'expense' => (float) $transactions->where('type', 'expense')->sum('amount'),
                ];
            });

        $labels = [];
        $income = [];
        $expense = [];

        for ($index = 0; $index < 6; $index++) {
            $month = $start->addMonths($index);
            $key = $month->format('Y-m');

            $labels[] = self::MONTH_NAMES[(int) $month->format('n')].' '.$month->format('Y');
            $income[] = $buckets[$key]['income'] ?? 0.0;
            $expense[] = $buckets[$key]['expense'] ?? 0.0;
        }

        return [
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
        ];
    }
}
