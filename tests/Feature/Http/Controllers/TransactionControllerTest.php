<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionLog;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\TransactionNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_t_t01_pemasukan_valid_tersimpan_dengan_nomor_trx_in(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();
        $date = now()->format('Y-m-d');

        $response = $this->actingAs($user)->post(route('income.store'), $this->validData($category));

        $transaction = Transaction::query()->firstOrFail();

        $response->assertRedirect(route('income.show', $transaction));
        $this->assertSame('income', $transaction->type);
        $this->assertSame('TRX-IN-'.str_replace('-', '', $date).'-0001', $transaction->transaction_number);
        $this->assertSame('active', $transaction->status);
        $this->assertSame($user->id, $transaction->user_id);
        $this->assertDatabaseHas('transaction_logs', [
            'transaction_id' => $transaction->id,
            'user_id' => $user->id,
            'action' => 'created',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'transaction',
            'action' => 'created',
        ]);
    }

    public function test_t_t02_pengeluaran_valid_tersimpan_dengan_nomor_trx_ex(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();
        $date = now()->format('Y-m-d');

        $this->createTransaction($user, $incomeCategory, 'income', 1_000_000);

        $response = $this->actingAs($user)->post(route('expense.store'), $this->validData($expenseCategory, [
            'amount' => 250_000,
        ]));

        $expense = Transaction::query()->where('type', 'expense')->firstOrFail();

        $response->assertRedirect(route('expense.show', $expense));
        $this->assertSame('TRX-EX-'.str_replace('-', '', $date).'-0001', $expense->transaction_number);
        $this->assertSame('active', $expense->status);
        $this->assertDatabaseHas('transaction_logs', [
            'transaction_id' => $expense->id,
            'action' => 'created',
        ]);
        $this->assertSame(750_000.0, BalanceService::totals()['saldo']);
    }

    public function test_t_t03_nominal_nol_atau_negatif_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        foreach ([0, -25_000] as $amount) {
            $response = $this->actingAs($user)->post(route('income.store'), $this->validData($category, [
                'amount' => $amount,
            ]));

            $response->assertSessionHasErrors(['amount' => 'Nominal transaksi harus lebih dari nol.']);
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_t_t04_kategori_beda_jenis_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->actingAs($user)
            ->post(route('income.store'), $this->validData($expenseCategory))
            ->assertSessionHasErrors(['category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis transaksi.']);

        $this->actingAs($user)
            ->post(route('expense.store'), $this->validData($incomeCategory))
            ->assertSessionHasErrors(['category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis transaksi.']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_t_t05_pengeluaran_melebihi_saldo_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->createTransaction($user, $incomeCategory, 'income', 100_000);

        $this->actingAs($user)
            ->post(route('expense.store'), $this->validData($expenseCategory, ['amount' => 150_000]))
            ->assertSessionHasErrors(['amount' => 'Saldo tidak mencukupi. Saldo tersedia Rp 100.000.']);

        $this->assertSame(0, Transaction::query()->where('type', 'expense')->count());

        $this->actingAs($user)
            ->post(route('expense.store'), $this->validData($expenseCategory, ['amount' => 100_000]))
            ->assertRedirect();

        $this->assertSame(0.0, BalanceService::totals()['saldo']);
    }

    public function test_t_t06_edit_transaksi_mencatat_log_updated(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $this->actingAs($user)->post(route('income.store'), $this->validData($category, ['amount' => 250_000]));
        $transaction = Transaction::query()->firstOrFail();

        $response = $this->actingAs($user)->put(route('income.update', $transaction), $this->validData($category, [
            'amount' => 300_000,
            'description' => 'Iuran anggota setelah dikoreksi',
        ]));

        $response->assertRedirect(route('income.show', $transaction));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => 300_000,
            'description' => 'Iuran anggota setelah dikoreksi',
        ]);

        $log = TransactionLog::query()->where('action', 'updated')->firstOrFail();
        $this->assertSame('250000.00', $log->old_data['amount']);
        $this->assertSame('300000.00', $log->new_data['amount']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'transaction',
            'action' => 'updated',
        ]);
    }

    public function test_t_t07_pembatalan_mengembalikan_saldo_dan_mencatat_log(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->createTransaction($user, $incomeCategory, 'income', 500_000);
        $expense = $this->createTransaction($user, $expenseCategory, 'expense', 200_000);

        $this->assertSame(300_000.0, BalanceService::totals()['saldo']);

        $response = $this->actingAs($user)->post(route('expense.cancel', $expense), [
            'note' => 'Salah catat nominal',
        ]);

        $response->assertRedirect(route('expense.show', $expense));

        $expense->refresh();
        $this->assertSame('cancelled', $expense->status);
        $this->assertNotNull($expense->cancelled_at);
        $this->assertSame(500_000.0, BalanceService::totals()['saldo']);

        $log = TransactionLog::query()->where('action', 'cancelled')->firstOrFail();
        $this->assertSame('active', $log->old_data['status']);
        $this->assertSame('cancelled', $log->new_data['status']);
        $this->assertSame('Salah catat nominal', $log->note);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'transaction',
            'action' => 'cancelled',
        ]);
    }

    public function test_t_t08_saldo_sama_dengan_query_manual_dan_tampil_di_halaman(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->createTransaction($user, $incomeCategory, 'income', 1_000_000);
        $this->createTransaction($user, $expenseCategory, 'expense', 250_000);
        $this->createTransaction($user, $incomeCategory, 'income', 100_000, 'cancelled');
        $this->createTransaction($user, $expenseCategory, 'expense', 50_000, 'cancelled');

        $manual = Transaction::query()
            ->where('status', 'active')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount END), 0) AS income")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN amount END), 0) AS expense")
            ->first();

        $totals = BalanceService::totals();

        $this->assertEquals((float) $manual->income - (float) $manual->expense, $totals['saldo']);
        $this->assertSame(750_000.0, $totals['saldo']);
        $this->actingAs($user)
            ->get(route('income.index'))
            ->assertOk()
            ->assertSee('Rp 750.000');
    }

    public function test_t_t09_bukti_terlalu_besar_atau_format_salah_ditolak(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $tooLarge = UploadedFile::fake()->create('bukti.pdf', 2049, 'application/pdf');

        $this->actingAs($user)
            ->post(route('income.store'), $this->validData($category, ['proof' => $tooLarge]))
            ->assertSessionHasErrors(['proof' => 'Ukuran bukti transaksi maksimal 2 MB.']);

        $wrongFormat = UploadedFile::fake()->create('bukti.txt', 10, 'text/plain');

        $this->actingAs($user)
            ->post(route('income.store'), $this->validData($category, ['proof' => $wrongFormat]))
            ->assertSessionHasErrors(['proof' => 'Bukti transaksi harus berformat jpg, png, webp, atau pdf.']);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertCount(0, Storage::disk('public')->files('transactions'));
    }

    public function test_bukti_valid_disimpan_dan_tampil_di_detail(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();
        $proof = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $this->actingAs($user)->post(route('income.store'), $this->validData($category, ['proof' => $proof]));

        $transaction = Transaction::query()->firstOrFail();

        $this->assertNotNull($transaction->proof_path);
        Storage::disk('public')->assertExists($transaction->proof_path);

        $this->actingAs($user)
            ->get(route('income.show', $transaction))
            ->assertOk()
            ->assertSee('Lihat bukti (PDF)');
    }

    public function test_halaman_form_create_dan_edit_dapat_dibuka(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->actingAs($user)
            ->get(route('income.create'))
            ->assertOk()
            ->assertSee('Tambah pemasukan');

        $this->actingAs($user)
            ->get(route('expense.create'))
            ->assertOk()
            ->assertSee('Tambah pengeluaran');

        $transaction = $this->createTransaction($user, $incomeCategory, 'income', 100_000);

        $this->actingAs($user)
            ->get(route('income.edit', $transaction))
            ->assertOk()
            ->assertSee('Ubah pemasukan');
    }

    public function test_edit_dengan_bukti_baru_mengganti_file_lama(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();
        $oldProof = UploadedFile::fake()->create('bukti-lama.pdf', 100, 'application/pdf');

        $this->actingAs($user)->post(route('income.store'), $this->validData($category, ['proof' => $oldProof]));
        $transaction = Transaction::query()->firstOrFail();
        $oldPath = $transaction->proof_path;

        $newProof = UploadedFile::fake()->create('bukti-baru.pdf', 120, 'application/pdf');

        $this->actingAs($user)->put(route('income.update', $transaction), $this->validData($category, [
            'proof' => $newProof,
        ]));

        $transaction->refresh();

        $this->assertNotSame($oldPath, $transaction->proof_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($transaction->proof_path);
    }

    public function test_hapus_transaksi_menghapus_file_bukti_dan_riwayat(): void
    {
        Storage::fake('public');

        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();
        $proof = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $this->actingAs($user)->post(route('income.store'), $this->validData($category, ['proof' => $proof]));
        $transaction = Transaction::query()->firstOrFail();
        $proofPath = $transaction->proof_path;

        $response = $this->actingAs($user)->delete(route('income.destroy', $transaction));

        $response->assertRedirect(route('income.index'));
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
        $this->assertDatabaseMissing('transaction_logs', ['transaction_id' => $transaction->id]);
        Storage::disk('public')->assertMissing($proofPath);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'module' => 'transaction',
            'action' => 'deleted',
        ]);
    }

    public function test_filter_pencarian_tanggal_dan_kategori(): void
    {
        $user = User::factory()->bendahara()->create();
        $iuranCategory = Category::factory()->income()->create(['name' => 'Iuran Anggota']);
        $donasiCategory = Category::factory()->income()->create(['name' => 'Donasi Organisasi']);

        $this->createTransaction($user, $iuranCategory, 'income', 100_000, 'active', [
            'description' => 'Pembayaran iuran bulanan',
            'transaction_date' => now()->subDays(2)->format('Y-m-d'),
        ]);
        $this->createTransaction($user, $donasiCategory, 'income', 500_000, 'active', [
            'description' => 'Sumbangan donor alumni',
            'transaction_date' => now()->subDays(10)->format('Y-m-d'),
        ]);

        $this->actingAs($user)
            ->get(route('income.index', [
                'search' => 'iuran',
                'date_from' => now()->subDays(3)->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('Pembayaran iuran bulanan')
            ->assertDontSee('Sumbangan donor alumni');

        $this->actingAs($user)
            ->get(route('income.index', ['category_id' => $donasiCategory->id]))
            ->assertOk()
            ->assertSee('Sumbangan donor alumni')
            ->assertDontSee('Pembayaran iuran bulanan');
    }

    public function test_guest_ditolak_dan_jenis_transaksi_lain_tidak_ditemukan(): void
    {
        $this->get(route('income.index'))->assertRedirect(route('login'));

        $user = User::factory()->bendahara()->create();
        $expenseCategory = Category::factory()->expense()->create();
        $expense = $this->createTransaction($user, $expenseCategory, 'expense', 50_000);

        $this->actingAs($user)
            ->get(route('income.show', $expense))
            ->assertNotFound();
    }

    public function test_transaksi_dibatalkan_tidak_bisa_diubah(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();
        $transaction = $this->createTransaction($user, $category, 'income', 100_000, 'cancelled');

        $this->actingAs($user)
            ->get(route('income.edit', $transaction))
            ->assertRedirect(route('income.show', $transaction))
            ->assertSessionHasErrors(['transaction' => 'Transaksi yang dibatalkan tidak dapat diubah.']);

        $this->actingAs($user)
            ->put(route('income.update', $transaction), $this->validData($category, ['amount' => 200_000]))
            ->assertSessionHasErrors(['transaction' => 'Transaksi yang dibatalkan tidak dapat diubah.']);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => 100_000,
        ]);
    }

    public function test_update_pengeluaran_tidak_boleh_melebihi_saldo(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->createTransaction($user, $incomeCategory, 'income', 500_000);
        $expense = $this->createTransaction($user, $expenseCategory, 'expense', 200_000);

        $this->actingAs($user)
            ->put(route('expense.update', $expense), $this->validData($expenseCategory, ['amount' => 600_000]))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseHas('transactions', [
            'id' => $expense->id,
            'amount' => 200_000,
        ]);

        $this->actingAs($user)
            ->put(route('expense.update', $expense), $this->validData($expenseCategory, ['amount' => 500_000]))
            ->assertRedirect(route('expense.show', $expense));

        $this->assertSame(0.0, BalanceService::totals()['saldo']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(Category $category, array $overrides = []): array
    {
        return array_merge([
            'transaction_date' => now()->format('Y-m-d'),
            'amount' => 250_000,
            'description' => 'Transaksi uji',
            'category_id' => $category->id,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTransaction(
        User $user,
        Category $category,
        string $type,
        int $amount,
        string $status = 'active',
        array $overrides = [],
    ): Transaction {
        $date = CarbonImmutable::parse($overrides['transaction_date'] ?? now());

        return Transaction::query()->create(array_merge([
            'transaction_number' => TransactionNumberService::generate($type, $date),
            'type' => $type,
            'transaction_date' => $date->format('Y-m-d'),
            'amount' => $amount,
            'description' => 'Transaksi uji',
            'status' => $status,
            'cancelled_at' => $status === 'cancelled' ? now() : null,
            'category_id' => $category->id,
            'user_id' => $user->id,
        ], $overrides));
    }
}
