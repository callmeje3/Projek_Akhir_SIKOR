<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCashPaymentRequest;
use App\Http\Requests\UpdateCashPaymentRequest;
use App\Http\Requests\UpdateCashPeriodRequest;
use App\Models\CashPayment;
use App\Models\CashPeriod;
use App\Models\Member;
use App\Services\CashPaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\View\View;

class CashPaymentController extends Controller
{
    /**
     * Halaman monitoring status pembayaran uang kas anggota.
     */
    public function index(Request $request, CashPaymentService $service): View
    {
        $month = $this->filteredMonth($request->query('month'));
        $year = $this->filteredYear($request->query('year'));
        $status = $this->filteredStatus($request->query('status'));

        $data = $service->monitoring($year, $month);
        $rows = $status === null
            ? $data['rows']
            : $data['rows']->where('status', $status)->values();

        $perPage = 15;
        $page = Paginator::resolveCurrentPage('page');

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('cash-payments.index', array_merge($data, [
            'rows' => $paginator,
            'month' => $month,
            'year' => $year,
            'status' => $status,
            'months' => CashPeriod::MONTH_NAMES,
            'years' => $this->availableYears($year),
            'members' => Member::query()
                ->whereDate('join_date', '<=', $data['period_end']->format('Y-m-d'))
                ->orderBy('full_name')
                ->get(),
            'selectedMemberId' => $request->integer('member') ?: null,
            'openPaymentModal' => $request->boolean('open_payment'),
            'periodLabel' => $data['period_label'],
            'hasObligation' => $data['has_obligation'],
            'obligation' => $data['obligation'],
        ]));
    }

    /**
     * Catat pembayaran uang kas sekaligus membuat transaksi pemasukan.
     */
    public function store(StoreCashPaymentRequest $request, CashPaymentService $service): RedirectResponse
    {
        $payment = $service->record($request->validated(), $request->user());

        $this->recordActivity(
            $request,
            'created',
            'cash_payment',
            'Pembayaran uang kas '.$payment->period_label.' untuk '.$payment->member->full_name.' dicatat.',
        );

        return redirect()
            ->route('cash-payments.index', [
                'month' => $payment->period_month,
                'year' => $payment->period_year,
            ])
            ->with('success', 'Pembayaran uang kas berhasil dicatat dan masuk ke transaksi pemasukan.');
    }

    /**
     * Form edit satu pembayaran uang kas.
     */
    public function edit(CashPayment $cashPayment, CashPaymentService $service): View
    {
        $cashPayment->load(['member', 'transaction']);

        $context = $service->periodContext(
            (int) $cashPayment->member_id,
            (int) $cashPayment->period_year,
            (int) $cashPayment->period_month,
            (int) $cashPayment->getKey(),
        );

        return view('cash-payments.edit', [
            'payment' => $cashPayment,
            'members' => Member::query()->orderBy('full_name')->get(),
            'months' => CashPeriod::MONTH_NAMES,
            'years' => $this->availableYears((int) $cashPayment->period_year),
            'periodLabel' => $context['period_label'],
            'obligation' => $context['obligation'],
            'hasObligation' => $context['obligation'] !== null,
            'activePaid' => $context['active_paid'],
            'otherPaid' => $context['other_paid'],
            'remaining' => $context['remaining'],
            'requiredAmount' => $context['required_amount'],
            'periodStatus' => $context['status'],
            'isActive' => $cashPayment->transaction?->status === 'active',
        ]);
    }

    /**
     * Simpan perubahan pembayaran uang kas dan transaksi terkait.
     */
    public function update(
        UpdateCashPaymentRequest $request,
        CashPayment $cashPayment,
        CashPaymentService $service,
    ): RedirectResponse {
        $payment = $service->update($cashPayment, $request->validated(), $request->user());

        $context = $service->periodContext(
            (int) $payment->member_id,
            (int) $payment->period_year,
            (int) $payment->period_month,
        );

        $periodMessage = match ($context['status']) {
            'paid' => ' Periode ini sudah lunas.',
            'unpaid' => ' Periode ini masih Belum Bayar.',
            default => '',
        };

        $this->recordActivity(
            $request,
            'updated',
            'cash_payment',
            'Pembayaran uang kas '.$payment->period_label.' untuk '.$payment->member->full_name.' diperbarui.',
        );

        return redirect()
            ->route('cash-payments.history', $payment->member_id)
            ->with('success', 'Pembayaran uang kas '.$payment->period_label.' berhasil diperbarui.'.$periodMessage);
    }

    /**
     * Simpan atau ubah nominal kewajiban uang kas pada periode terpilih.
     */
    public function updatePeriod(UpdateCashPeriodRequest $request, CashPaymentService $service): RedirectResponse
    {
        $data = $request->validated();

        $period = $service->setPeriod(
            (int) $data['period_year'],
            (int) $data['period_month'],
            $data['period_amount'],
        );

        $this->recordActivity(
            $request,
            'updated',
            'cash_period',
            'Nominal uang kas '.$period->period_label.' diatur menjadi Rp '.number_format((float) $period->amount, 0, ',', '.').'.',
        );

        return redirect()
            ->route('cash-payments.index', [
                'month' => $period->month,
                'year' => $period->year,
            ])
            ->with('success', 'Nominal uang kas '.$period->period_label.' berhasil disimpan.');
    }

    /**
     * Riwayat seluruh pembayaran uang kas seorang anggota.
     */
    public function history(Member $member): View
    {
        $payments = CashPayment::query()
            ->where('member_id', $member->getKey())
            ->with(['transaction', 'user'])
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalPaid = (float) CashPayment::query()
            ->where('cash_payments.member_id', $member->getKey())
            ->join('transactions', 'transactions.id', '=', 'cash_payments.transaction_id')
            ->where('transactions.status', 'active')
            ->sum('transactions.amount');

        $paymentCount = CashPayment::query()
            ->where('member_id', $member->getKey())
            ->count();

        return view('cash-payments.history', [
            'member' => $member,
            'payments' => $payments,
            'totalPaid' => $totalPaid,
            'paymentCount' => $paymentCount,
        ]);
    }

    /**
     * Bulan dari query string, default bulan berjalan.
     */
    private function filteredMonth(mixed $value): int
    {
        return is_numeric($value) && (int) $value >= 1 && (int) $value <= 12
            ? (int) $value
            : (int) now()->month;
    }

    /**
     * Tahun dari query string, default tahun berjalan.
     */
    private function filteredYear(mixed $value): int
    {
        return is_numeric($value) && (int) $value >= 1900 && (int) $value <= 2100
            ? (int) $value
            : (int) now()->year;
    }

    /**
     * Filter status tabel: paid, unpaid, atau semua.
     */
    private function filteredStatus(mixed $value): ?string
    {
        return in_array($value, ['paid', 'unpaid'], true) ? $value : null;
    }

    /**
     * Daftar tahun yang bisa dipilih pada filter.
     *
     * Tahun bergabung anggota paling awal ikut dimasukkan agar pengurus
     * tetap dapat memilih periode lampau meski belum ada data kas.
     *
     * @return array<int, int>
     */
    private function availableYears(int $selectedYear): array
    {
        $currentYear = (int) now()->year;
        $earliestJoinDate = Member::query()->min('join_date');
        $firstMemberYear = $earliestJoinDate !== null
            ? (int) CarbonImmutable::parse((string) $earliestJoinDate)->format('Y')
            : $currentYear;

        return CashPeriod::query()
            ->select('year')
            ->distinct()
            ->pluck('year')
            ->merge(
                CashPayment::query()
                    ->select('period_year')
                    ->distinct()
                    ->pluck('period_year'),
            )
            ->merge(range(min($firstMemberYear, $currentYear), max($firstMemberYear, $currentYear)))
            ->map(fn (mixed $year): int => (int) $year)
            ->push($currentYear)
            ->push($selectedYear)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}
