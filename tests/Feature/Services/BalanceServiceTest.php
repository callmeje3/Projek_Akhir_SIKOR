<?php

namespace Tests\Feature\Services;

use App\Services\BalanceService;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private function buatTransaksi(string $type, float $amount, string $date, string $status = 'active'): Transaction
    {
        $category = Category::factory()->create(['type' => $type === 'income' ? 'income' : 'expense']);
        $user = User::factory()->create();

        $kode = $type === 'income' ? 'IN' : 'EX';

        return Transaction::query()->create([
            'transaction_number' => sprintf('TRX-%s-%s-%d', $kode, str_replace('-', '', $date), random_int(1, 9999)),
            'type' => $type,
            'transaction_date' => $date,
            'amount' => $amount,
            'description' => 'Transaksi uji saldo',
            'category_id' => $category->id,
            'user_id' => $user->id,
            'status' => $status,
            'cancelled_at' => $status === 'cancelled' ? now() : null,
        ]);
    }

    public function test_saldo_hanya_menghitung_transaksi_status_active(): void
    {
        $this->buatTransaksi('income', 1_000_000, '2026-11-17');
        $this->buatTransaksi('expense', 400_000, '2026-11-18');
        $this->buatTransaksi('income', 200_000, '2026-11-19', 'cancelled');
        $this->buatTransaksi('expense', 100_000, '2026-11-20', 'cancelled');

        $totals = BalanceService::totals();

        $this->assertEquals(1_000_000.0, $totals['income']);
        $this->assertEquals(400_000.0, $totals['expense']);
        $this->assertEquals(600_000.0, $totals['saldo']);
    }

    public function test_saldo_dapat_difilter_periode(): void
    {
        $this->buatTransaksi('income', 1_000_000, '2026-10-01');
        $this->buatTransaksi('income', 500_000, '2026-11-10');
        $this->buatTransaksi('expense', 300_000, '2026-11-15');

        $totals = BalanceService::totals(
            Carbon::create(2026, 11, 1)->startOfMonth(),
            Carbon::create(2026, 11, 30)->endOfMonth(),
        );

        $this->assertEquals(500_000.0, $totals['income']);
        $this->assertEquals(300_000.0, $totals['expense']);
        $this->assertEquals(200_000.0, $totals['saldo']);
    }

    public function test_database_tanpa_transaksi_menghasilkan_nol(): void
    {
        $totals = BalanceService::totals();

        $this->assertEquals(0.0, $totals['income']);
        $this->assertEquals(0.0, $totals['expense']);
        $this->assertEquals(0.0, $totals['saldo']);
    }

    public function test_saldo_service_sesuai_query_manual_dari_database(): void
    {
        $this->buatTransaksi('income', 2_000_000, '2026-11-01');
        $this->buatTransaksi('expense', 700_000, '2026-11-05');

        $manual = Transaction::query()
            ->where('status', 'active')
            ->selectRaw("COALESCE(SUM(CASE WHEN type='income' THEN amount END),0) AS t_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type='expense' THEN amount END),0) AS t_ex")
            ->first();

        $totals = BalanceService::totals();

        $this->assertEquals((float) $manual->t_in - (float) $manual->t_ex, $totals['saldo']);
    }
}
