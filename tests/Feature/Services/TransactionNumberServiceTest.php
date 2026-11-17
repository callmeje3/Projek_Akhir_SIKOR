<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionNumberService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_pertama_pemasukan_berformat_trx_in(): void
    {
        $nomor = TransactionNumberService::generate('income', Carbon::create(2026, 11, 17));

        $this->assertSame('TRX-IN-20261117-0001', $nomor);
    }

    public function test_nomor_pertama_pengeluaran_berformat_trx_ex(): void
    {
        $nomor = TransactionNumberService::generate('expense', Carbon::create(2026, 11, 17));

        $this->assertSame('TRX-EX-20261117-0001', $nomor);
    }

    public function test_nomor_menaik_ketika_sudah_ada_transaksi_pada_tanggal_yang_sama(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->income()->create();
        $date = Carbon::create(2026, 11, 17);

        Transaction::query()->create([
            'transaction_number' => 'TRX-IN-20261117-0001',
            'type' => 'income',
            'transaction_date' => $date->format('Y-m-d'),
            'amount' => 100_000,
            'description' => 'Transaksi pertama',
            'category_id' => $category->id,
            'user_id' => $user->id,
        ]);

        $nomor = TransactionNumberService::generate('income', $date);

        $this->assertSame('TRX-IN-20261117-0002', $nomor);
    }

    public function test_urutan_dihitung_terpisah_antara_tanggal_dan_jenis(): void
    {
        $user = User::factory()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        Transaction::query()->create([
            'transaction_number' => 'TRX-IN-20261117-0001',
            'type' => 'income',
            'transaction_date' => '2026-11-17',
            'amount' => 100_000,
            'description' => 'Pemasukan',
            'category_id' => $incomeCategory->id,
            'user_id' => $user->id,
        ]);

        Transaction::query()->create([
            'transaction_number' => 'TRX-EX-20261116-0001',
            'type' => 'expense',
            'transaction_date' => '2026-11-16',
            'amount' => 50_000,
            'description' => 'Pengeluaran kemarin',
            'category_id' => $expenseCategory->id,
            'user_id' => $user->id,
        ]);

        $this->assertSame('TRX-EX-20261117-0001', TransactionNumberService::generate('expense', Carbon::create(2026, 11, 17)));
    }
}
