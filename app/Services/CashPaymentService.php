<?php

namespace App\Services;

use App\Models\CashPayment;
use App\Models\CashPeriod;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashPaymentService
{
    /**
     * Kategori pemasukan yang dipakai untuk pembayaran uang kas.
     */
    private const INCOME_CATEGORY = 'Iuran Anggota';

    public function __construct(private readonly TransactionService $transactions) {}

    /**
     * Data monitoring status pembayaran seluruh anggota pada satu periode.
     *
     * Anggota yang baru bergabung setelah akhir periode tidak diikutkan,
     * sehingga tidak dianggap memiliki tunggakan sebelum menjadi anggota.
     *
     * @return array{
     *     period: CashPeriod|null,
     *     has_obligation: bool,
     *     obligation: float|null,
     *     rows: Collection<int, array{
     *         member: Member,
     *         paid: float,
     *         remaining: float|null,
     *         status: string,
     *         latest_payment: CashPayment|null,
     *         payments_count: int
     *     }>,
     *     summary: array{members: int, paid: int, unpaid: int, collected: float, uncollected: float|null},
     *     period_label: string,
     *     period_start: CarbonImmutable,
     *     period_end: CarbonImmutable
     * }
     */
    public function monitoring(int $year, int $month): array
    {
        $periodStart = CarbonImmutable::create($year, $month, 1)->startOfDay();
        $periodEnd = $periodStart->endOfMonth();
        $period = CashPeriod::query()
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        $obligation = $period !== null ? (float) $period->amount : null;

        $members = Member::query()
            ->whereDate('join_date', '<=', $periodEnd->format('Y-m-d'))
            ->orderBy('full_name')
            ->get();

        $payments = CashPayment::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->whereHas('transaction', fn (Builder $query): Builder => $query->where('status', 'active'))
            ->with('transaction')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $paymentsByMember = $payments->groupBy('member_id');

        $transactionAmount = fn (CashPayment $payment): float => (float) $payment->transaction->amount;

        $rows = $members->map(function (Member $member) use ($paymentsByMember, $obligation, $transactionAmount): array {
            /** @var Collection<int, CashPayment> $memberPayments */
            $memberPayments = $paymentsByMember->get($member->getKey(), collect());
            $paid = (float) $memberPayments->sum($transactionAmount);

            $status = 'unset';

            if ($obligation !== null) {
                $status = $paid + 0.00001 >= $obligation ? 'paid' : 'unpaid';
            }

            return [
                'member' => $member,
                'paid' => $paid,
                'remaining' => $obligation === null ? null : max($obligation - $paid, 0.0),
                'status' => $status,
                'latest_payment' => $memberPayments->first(),
                'payments_count' => $memberPayments->count(),
            ];
        });

        $summary = [
            'members' => $rows->count(),
            'paid' => $rows->where('status', 'paid')->count(),
            'unpaid' => $obligation === null ? 0 : $rows->where('status', 'unpaid')->count(),
            'collected' => (float) $payments->sum($transactionAmount),
            'uncollected' => $obligation === null
                ? null
                : (float) $rows->sum(fn (array $row): float => $row['remaining'] ?? 0.0),
        ];

        return [
            'period' => $period,
            'has_obligation' => $obligation !== null,
            'obligation' => $obligation,
            'rows' => $rows,
            'summary' => $summary,
            'period_label' => CashPeriod::MONTH_NAMES[$month].' '.$year,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ];
    }

    /**
     * Ringkasan kewajiban dan pembayaran aktif seorang anggota pada periode.
     *
     * `required_amount` adalah nominal yang harus diisi pada satu pembayaran
     * agar periode menjadi lunas setelah pembayaran lain diperhitungkan.
     *
     * @return array{
     *     period: CashPeriod|null,
     *     obligation: float|null,
     *     active_paid: float,
     *     other_paid: float,
     *     remaining: float|null,
     *     required_amount: float|null,
     *     status: string,
     *     period_label: string
     * }
     */
    public function periodContext(
        int $memberId,
        int $year,
        int $month,
        ?int $excludePaymentId = null,
    ): array {
        $period = CashPeriod::query()
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        $obligation = $period !== null ? (float) $period->amount : null;
        $activePaid = $this->activePaidTotal($memberId, $year, $month);
        $otherPaid = $excludePaymentId === null
            ? $activePaid
            : $this->activePaidTotal($memberId, $year, $month, $excludePaymentId);

        $remaining = $obligation === null ? null : max($obligation - $activePaid, 0.0);
        $requiredAmount = $obligation === null ? null : max($obligation - $otherPaid, 0.0);

        $status = 'unset';

        if ($obligation !== null) {
            $status = $activePaid + 0.00001 >= $obligation ? 'paid' : 'unpaid';
        }

        return [
            'period' => $period,
            'obligation' => $obligation,
            'active_paid' => $activePaid,
            'other_paid' => $otherPaid,
            'remaining' => $remaining,
            'required_amount' => $requiredAmount,
            'status' => $status,
            'period_label' => CashPeriod::MONTH_NAMES[$month].' '.$year,
        ];
    }

    /**
     * Catat pembayaran uang kas dan buat transaksi pemasukan secara atomik.
     *
     * Nominal yang sudah dibayar dihitung dari pembayaran dengan transaksi
     * aktif. Pembayaran tidak boleh melebihi sisa kewajiban periode.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $user): CashPayment
    {
        return DB::transaction(function () use ($data, $user): CashPayment {
            $year = (int) $data['period_year'];
            $month = (int) $data['period_month'];

            $period = CashPeriod::query()
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($period === null) {
                throw ValidationException::withMessages([
                    'period_month' => 'Nominal uang kas '.CashPeriod::MONTH_NAMES[$month].' '.$year.' belum diatur.',
                ]);
            }

            $member = Member::query()->findOrFail((int) $data['member_id']);
            $periodEnd = CarbonImmutable::create($year, $month, 1)->endOfMonth();

            if ($member->join_date !== null && $member->join_date->gt($periodEnd)) {
                throw ValidationException::withMessages([
                    'member_id' => $member->full_name.' belum terdaftar sebagai anggota pada periode '.$period->period_label.'.',
                ]);
            }

            $paid = (float) CashPayment::query()
                ->where('cash_payments.member_id', $member->getKey())
                ->where('cash_payments.period_year', $year)
                ->where('cash_payments.period_month', $month)
                ->join('transactions', 'transactions.id', '=', 'cash_payments.transaction_id')
                ->where('transactions.status', 'active')
                ->lockForUpdate()
                ->sum('transactions.amount');

            $obligation = (float) $period->amount;
            $remaining = max($obligation - $paid, 0.0);

            if ($remaining <= 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => $member->full_name.' sudah lunas untuk periode '.$period->period_label.'.',
                ]);
            }

            if ((float) $data['amount'] > $remaining + 0.00001) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa kewajiban Rp '.number_format($remaining, 0, ',', '.').' untuk '.$member->full_name.'.',
                ]);
            }

            $category = Category::query()->firstOrCreate(
                ['name' => self::INCOME_CATEGORY, 'type' => 'income'],
                ['description' => 'Iuran rutin bulanan anggota organisasi', 'is_active' => true],
            );

            $note = isset($data['note']) && trim((string) $data['note']) !== ''
                ? trim((string) $data['note'])
                : null;

            $description = 'Uang kas '.$period->period_label.' - '.$member->full_name;

            if ($note !== null) {
                $description .= ' - '.$note;
            }

            $transaction = $this->transactions->create('income', [
                'transaction_date' => $data['paid_at'],
                'amount' => $data['amount'],
                'description' => $description,
                'category_id' => $category->getKey(),
                'member_id' => $member->getKey(),
                'activity_id' => null,
            ], $user);

            return CashPayment::query()->create([
                'member_id' => $member->getKey(),
                'period_year' => $year,
                'period_month' => $month,
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'note' => $note,
                'transaction_id' => $transaction->getKey(),
                'user_id' => $user->getKey(),
            ])->load('member');
        });
    }

    /**
     * Perbarui pembayaran uang kas beserta transaksi pemasukan terkait.
     *
     * Status 'paid' mengharuskan nominal menutup sisa kewajiban periode di
     * luar pembayaran ini. Status 'unpaid' membatalkan transaksi pemasukan
     * tanpa menghapus riwayat pembayaran, sehingga saldo dan laporan tetap
     * benar dan tidak ada pencatatan ganda.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(CashPayment $payment, array $data, User $user): CashPayment
    {
        return DB::transaction(function () use ($payment, $data, $user): CashPayment {
            $lockedPayment = CashPayment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayment->load('transaction');

            $year = (int) $data['period_year'];
            $month = (int) $data['period_month'];
            $status = (string) $data['status'];

            $period = CashPeriod::query()
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($period === null) {
                throw ValidationException::withMessages([
                    'period_month' => 'Nominal uang kas '.CashPeriod::MONTH_NAMES[$month].' '.$year.' belum diatur.',
                ]);
            }

            $member = Member::query()->findOrFail((int) $data['member_id']);
            $periodEnd = CarbonImmutable::create($year, $month, 1)->endOfMonth();

            if ($member->join_date !== null && $member->join_date->gt($periodEnd)) {
                throw ValidationException::withMessages([
                    'member_id' => $member->full_name.' belum terdaftar sebagai anggota pada periode '.$period->period_label.'.',
                ]);
            }

            $transaction = $lockedPayment->transaction;

            if ($transaction === null) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi pemasukan untuk pembayaran ini tidak ditemukan.',
                ]);
            }

            $note = isset($data['note']) && trim((string) $data['note']) !== ''
                ? trim((string) $data['note'])
                : null;

            if ($status === 'paid') {
                $otherPaid = $this->activePaidTotal($member->getKey(), $year, $month, $lockedPayment->getKey());
                $requiredAmount = max((float) $period->amount - $otherPaid, 0.0);
                $wasActive = $transaction->status === 'active';
                $amountUnchanged = abs((float) $data['amount'] - (float) $transaction->amount) <= 0.00001;

                if ($requiredAmount <= 0.00001) {
                    throw ValidationException::withMessages([
                        'amount' => 'Periode '.$period->period_label.' sudah lunas oleh pembayaran lain.',
                    ]);
                }

                if ((float) $data['amount'] > $requiredAmount + 0.00001) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal melebihi sisa kewajiban Rp '.number_format($requiredAmount, 0, ',', '.').'.',
                    ]);
                }

                if ((! $wasActive || ! $amountUnchanged) && (float) $data['amount'] < $requiredAmount - 0.00001) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal belum mencapai kewajiban. Isi Rp '.number_format($requiredAmount, 0, ',', '.').' agar status menjadi Sudah Bayar.',
                    ]);
                }

                $category = Category::query()->firstOrCreate(
                    ['name' => self::INCOME_CATEGORY, 'type' => 'income'],
                    ['description' => 'Iuran rutin bulanan anggota organisasi', 'is_active' => true],
                );

                $description = 'Uang kas '.$period->period_label.' - '.$member->full_name;

                if ($note !== null) {
                    $description .= ' - '.$note;
                }

                if ($transaction->status === 'cancelled') {
                    $this->restoreTransaction($transaction, $user);
                }

                $this->transactions->update($transaction, [
                    'transaction_date' => $data['paid_at'],
                    'amount' => $data['amount'],
                    'description' => $description,
                    'category_id' => $category->getKey(),
                    'member_id' => $member->getKey(),
                    'activity_id' => null,
                ], $user);
            } elseif ($transaction->status === 'active') {
                $this->transactions->cancel(
                    $transaction,
                    $user,
                    'Dibatalkan melalui edit pembayaran uang kas.',
                );
            }

            $lockedPayment->fill([
                'member_id' => $member->getKey(),
                'period_year' => $year,
                'period_month' => $month,
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'note' => $note,
            ])->save();

            return $lockedPayment->refresh()->load(['member', 'transaction']);
        });
    }

    /**
     * Total transaksi pemasukan aktif untuk anggota dan periode.
     */
    private function activePaidTotal(
        int $memberId,
        int $year,
        int $month,
        ?int $excludePaymentId = null,
    ): float {
        return (float) CashPayment::query()
            ->where('cash_payments.member_id', $memberId)
            ->where('cash_payments.period_year', $year)
            ->where('cash_payments.period_month', $month)
            ->when(
                $excludePaymentId !== null,
                fn (Builder $query): Builder => $query->where('cash_payments.id', '!=', $excludePaymentId),
            )
            ->join('transactions', 'transactions.id', '=', 'cash_payments.transaction_id')
            ->where('transactions.status', 'active')
            ->sum('transactions.amount');
    }

    /**
     * Aktifkan kembali transaksi yang sebelumnya dibatalkan.
     */
    private function restoreTransaction(Transaction $transaction, User $user): void
    {
        $oldData = [
            'status' => $transaction->status,
            'cancelled_at' => $transaction->cancelled_at?->format('Y-m-d H:i:s'),
        ];

        $transaction->forceFill([
            'status' => 'active',
            'cancelled_at' => null,
        ])->save();

        $transaction->logs()->create([
            'user_id' => $user->getKey(),
            'action' => 'updated',
            'old_data' => $oldData,
            'new_data' => [
                'status' => 'active',
                'cancelled_at' => null,
            ],
            'note' => 'Transaksi diaktifkan kembali melalui edit pembayaran uang kas.',
        ]);
    }

    /**
     * Simpan nominal kewajiban uang kas untuk satu periode.
     */
    public function setPeriod(int $year, int $month, float|string $amount): CashPeriod
    {
        return CashPeriod::query()->updateOrCreate(
            ['year' => $year, 'month' => $month],
            ['amount' => $amount],
        );
    }
}
