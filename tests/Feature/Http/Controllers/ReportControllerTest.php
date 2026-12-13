<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_dapat_mengakses_laporan(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_laporan_bulanan_menghitung_saldo_dan_hanya_transaksi_bulan_terpilih(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $january = $this->makeTransaction($user, $incomeCategory, 'income', '2026-01-15', 100000);
        $februaryIncome = $this->makeTransaction($user, $incomeCategory, 'income', '2026-02-10', 250000);
        $februaryExpense = $this->makeTransaction($user, $expenseCategory, 'expense', '2026-02-20', 50000);
        $cancelled = $this->makeTransaction(
            $user,
            $incomeCategory,
            'income',
            '2026-02-25',
            900000,
            cancelled: true,
        );
        $march = $this->makeTransaction($user, $expenseCategory, 'expense', '2026-03-05', 40000);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'month' => 2,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertViewHas('month', 2);
        $response->assertViewHas('year', 2026);
        $response->assertViewHas('periodLabel', 'Februari 2026');
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 250000.0
            && $summary['expense'] === 50000.0
            && $summary['opening'] === 100000.0
            && $summary['closing'] === 300000.0
            && $summary['count'] === 2);
        $response->assertViewHas('transactions', fn ($transactions): bool => $transactions->total() === 2);
        $response->assertSee('Laporan Keuangan Februari 2026');
        $response->assertSee($februaryIncome->transaction_number);
        $response->assertSee($februaryExpense->transaction_number);
        $response->assertDontSee($january->transaction_number);
        $response->assertDontSee($cancelled->transaction_number);
        $response->assertDontSee($march->transaction_number);
    }

    public function test_saldo_awal_dan_saldo_akhir_benar_untuk_beberapa_bulan(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->makeTransaction($user, $incomeCategory, 'income', '2026-01-10', 100000);
        $this->makeTransaction($user, $incomeCategory, 'income', '2026-02-10', 250000);
        $this->makeTransaction($user, $expenseCategory, 'expense', '2026-02-20', 50000);
        $this->makeTransaction($user, $expenseCategory, 'expense', '2026-03-05', 40000);

        $periods = [
            1 => ['opening' => 0.0, 'income' => 100000.0, 'expense' => 0.0, 'closing' => 100000.0],
            2 => ['opening' => 100000.0, 'income' => 250000.0, 'expense' => 50000.0, 'closing' => 300000.0],
            3 => ['opening' => 300000.0, 'income' => 0.0, 'expense' => 40000.0, 'closing' => 260000.0],
        ];

        foreach ($periods as $month => $expected) {
            $response = $this->actingAs($user)->get(route('reports.index', [
                'month' => $month,
                'year' => 2026,
            ]));

            $response->assertOk();
            $response->assertViewHas('summary', fn (array $summary): bool => $summary['opening'] === $expected['opening']
                && $summary['income'] === $expected['income']
                && $summary['expense'] === $expected['expense']
                && $summary['closing'] === $expected['closing']);
        }
    }

    public function test_filter_kategori_dalam_bulan_terpilih(): void
    {
        $user = User::factory()->bendahara()->create();
        $iuran = Category::factory()->income()->create(['name' => 'Iuran Anggota']);
        $sponsor = Category::factory()->income()->create(['name' => 'Sponsor']);

        $this->makeTransaction($user, $iuran, 'income', '2026-01-10', 100000);
        $iuranTransaction = $this->makeTransaction($user, $iuran, 'income', '2026-03-01', 75000);
        $sponsorTransaction = $this->makeTransaction($user, $sponsor, 'income', '2026-03-02', 500000);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'month' => 3,
            'year' => 2026,
            'category_id' => $iuran->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 75000.0
            && $summary['expense'] === 0.0
            && $summary['opening'] === 100000.0
            && $summary['closing'] === 175000.0
            && $summary['count'] === 1);
        $response->assertSee($iuranTransaction->transaction_number);
        $response->assertDontSee($sponsorTransaction->transaction_number);
    }

    public function test_filter_jenis_pengeluaran_dalam_bulan_terpilih(): void
    {
        $user = User::factory()->bendahara()->create();
        $income = $this->makeTransaction(
            $user,
            Category::factory()->income()->create(),
            'income',
            '2026-06-01',
            300000,
        );
        $expense = $this->makeTransaction(
            $user,
            Category::factory()->expense()->create(),
            'expense',
            '2026-06-02',
            120000,
        );

        $response = $this->actingAs($user)->get(route('reports.index', [
            'month' => 6,
            'year' => 2026,
            'type' => 'expense',
        ]));

        $response->assertOk();
        $response->assertSee('Laporan Pengeluaran');
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 0.0
            && $summary['expense'] === 120000.0);
        $response->assertSee($expense->transaction_number);
        $response->assertDontSee($income->transaction_number);
    }

    public function test_halaman_cetak_mengikuti_bulan_dan_tahun(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();

        $july = $this->makeTransaction($user, $incomeCategory, 'income', '2026-07-01', 175000);
        $august = $this->makeTransaction($user, $incomeCategory, 'income', '2026-08-01', 900000);

        $response = $this->actingAs($user)->get(route('reports.print', [
            'month' => 7,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertSee('Laporan Keuangan Juli 2026');
        $response->assertSee('Laporan Seluruh Transaksi');
        $response->assertSee('Saldo akhir');
        $response->assertSee($july->transaction_number);
        $response->assertDontSee($august->transaction_number);
        $response->assertSee('Rp 175.000');
        $response->assertSee('Cetak laporan');
    }

    public function test_export_pdf_mengikuti_bulan_dan_tahun(): void
    {
        $user = User::factory()->bendahara()->create();
        $this->makeTransaction(
            $user,
            Category::factory()->income()->create(),
            'income',
            '2026-08-01',
            225000,
        );

        $response = $this->actingAs($user)->get(route('reports.pdf', [
            'month' => 8,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertDownload('laporan-keuangan-2026-08.pdf');
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_export_excel_mengikuti_bulan_dan_tahun(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $included = $this->makeTransaction($user, $category, 'income', '2026-09-10', 310000);
        $excluded = $this->makeTransaction($user, $category, 'income', '2026-10-01', 410000);

        $response = $this->actingAs($user)->get(route('reports.excel', [
            'month' => 9,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertDownload('laporan-keuangan-2026-09.xlsx');

        $spreadsheet = IOFactory::load($response->getFile()->getPathname());
        $summarySheet = $spreadsheet->getSheetByName('Ringkasan');
        $transactionSheet = $spreadsheet->getSheetByName('Transaksi');

        $this->assertNotNull($summarySheet);
        $this->assertNotNull($transactionSheet);
        $this->assertSame(310000.0, (float) $summarySheet->getCell('B9')->getValue());
        $this->assertSame('Tanggal', $transactionSheet->getCell('B1')->getValue());
        $this->assertSame('Nominal (Rp)', $transactionSheet->getCell('I1')->getValue());
        $this->assertSame(2, $transactionSheet->getHighestDataRow());
        $this->assertSame($included->transaction_number, $transactionSheet->getCell('C2')->getValue());
        $this->assertSame(310000.0, (float) $transactionSheet->getCell('I2')->getValue());
        $this->assertNotSame($excluded->transaction_number, $transactionSheet->getCell('C2')->getValue());
    }

    public function test_pilihan_tahun_hanya_memuat_tahun_transaksi_aktif(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $this->makeTransaction($user, $category, 'income', '2025-01-10', 50000);
        $this->makeTransaction($user, $category, 'income', '2026-01-11', 70000);
        $this->makeTransaction($user, $category, 'income', '2024-01-12', 90000, cancelled: true);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'month' => 1,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertViewHas('years', fn (array $years): bool => $years === [2026, 2025]);
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['opening'] === 50000.0
            && $summary['income'] === 70000.0
            && $summary['closing'] === 120000.0);
    }

    public function test_tanpa_filter_memakai_bulan_transaksi_aktif_terbaru(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->makeTransaction($user, $incomeCategory, 'income', '2026-02-10', 100000);
        $this->makeTransaction($user, $expenseCategory, 'expense', '2026-03-05', 20000);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertViewHas('month', 3);
        $response->assertViewHas('year', 2026);
        $response->assertViewHas('periodLabel', 'Maret 2026');
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['opening'] === 100000.0
            && $summary['expense'] === 20000.0
            && $summary['closing'] === 80000.0);
    }

    public function test_bulan_tanpa_transaksi_menampilkan_pesan_kosong(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $this->makeTransaction($user, $category, 'income', '2026-01-10', 100000);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'month' => 4,
            'year' => 2026,
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['opening'] === 100000.0
            && $summary['income'] === 0.0
            && $summary['expense'] === 0.0
            && $summary['closing'] === 100000.0
            && $summary['count'] === 0);
        $response->assertViewHas('transactions', fn ($transactions): bool => $transactions->total() === 0);
        $response->assertSee('Belum ada transaksi pada periode ini');
    }

    public function test_laporan_tanpa_transaksi_tetap_dapat_dibuka(): void
    {
        $user = User::factory()->bendahara()->create();
        $now = CarbonImmutable::now();

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertViewHas('month', (int) $now->format('n'));
        $response->assertViewHas('year', (int) $now->format('Y'));
        $response->assertViewHas('years', fn (array $years): bool => in_array((int) $now->format('Y'), $years, true));
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['opening'] === 0.0
            && $summary['income'] === 0.0
            && $summary['expense'] === 0.0
            && $summary['closing'] === 0.0
            && $summary['count'] === 0);
        $response->assertSee('Belum ada transaksi pada periode ini');
    }

    public function test_bulan_dan_tahun_tidak_valid_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)
            ->get(route('reports.index', [
                'month' => 13,
                'year' => 2026,
            ]))
            ->assertSessionHasErrors('month');

        $this->actingAs($user)
            ->get(route('reports.index', [
                'month' => 2,
                'year' => 1800,
            ]))
            ->assertSessionHasErrors('year');
    }

    private function makeTransaction(
        User $user,
        Category $category,
        string $type,
        string $date,
        int $amount,
        bool $cancelled = false,
    ): Transaction {
        $factory = Transaction::factory()->for($user);

        $factory = $type === 'income' ? $factory->income() : $factory->expense();

        if ($cancelled) {
            $factory = $factory->cancelled();
        }

        return $factory->create([
            'transaction_number' => TransactionNumberService::generate($type, CarbonImmutable::parse($date)),
            'category_id' => $category->id,
            'amount' => $amount,
            'transaction_date' => $date,
        ]);
    }
}
