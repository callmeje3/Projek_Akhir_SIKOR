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

    public function test_t_l01_filter_periode_tanggal(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $january = $this->makeTransaction($user, $category, 'income', '2026-01-15', 100000);
        $februaryIncome = $this->makeTransaction($user, $category, 'income', '2026-02-10', 250000);
        $februaryExpense = $this->makeTransaction(
            $user,
            Category::factory()->expense()->create(),
            'expense',
            '2026-02-20',
            50000,
        );

        $response = $this->actingAs($user)->get(route('reports.index', [
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-28',
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 250000.0
            && $summary['expense'] === 50000.0
            && $summary['opening'] === 100000.0
            && $summary['closing'] === 300000.0);
        $response->assertViewHas('transactions', fn ($transactions): bool => $transactions->total() === 2);
        $response->assertSee($februaryIncome->transaction_number);
        $response->assertSee($februaryExpense->transaction_number);
        $response->assertDontSee($january->transaction_number);
    }

    public function test_t_l02_filter_kategori(): void
    {
        $user = User::factory()->bendahara()->create();
        $iuran = Category::factory()->income()->create(['name' => 'Iuran Anggota']);
        $sponsor = Category::factory()->income()->create(['name' => 'Sponsor']);

        $iuranTransaction = $this->makeTransaction($user, $iuran, 'income', '2026-03-01', 75000);
        $sponsorTransaction = $this->makeTransaction($user, $sponsor, 'income', '2026-03-02', 500000);

        $response = $this->actingAs($user)->get(route('reports.index', [
            'category_id' => $iuran->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 75000.0
            && $summary['expense'] === 0.0
            && $summary['count'] === 1);
        $response->assertSee($iuranTransaction->transaction_number);
        $response->assertDontSee($sponsorTransaction->transaction_number);
    }

    public function test_t_l03_total_pemasukan_pengeluaran_dan_saldo_akhir(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        $this->makeTransaction($user, $incomeCategory, 'income', '2026-04-10', 400000);
        $this->makeTransaction($user, $incomeCategory, 'income', '2026-05-05', 600000);
        $this->makeTransaction($user, $expenseCategory, 'expense', '2026-05-15', 250000);
        $this->makeTransaction(
            $user,
            $incomeCategory,
            'income',
            '2026-05-20',
            900000,
            cancelled: true,
        );

        $response = $this->actingAs($user)->get(route('reports.index', [
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-31',
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 600000.0
            && $summary['expense'] === 250000.0
            && $summary['opening'] === 400000.0
            && $summary['closing'] === 750000.0
            && $summary['count'] === 2);
        $response->assertSee('Rp 750.000');
    }

    public function test_filter_jenis_laporan_pengeluaran(): void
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

        $response = $this->actingAs($user)->get(route('reports.index', ['type' => 'expense']));

        $response->assertOk();
        $response->assertSee('Laporan Pengeluaran');
        $response->assertViewHas('summary', fn (array $summary): bool => $summary['income'] === 0.0
            && $summary['expense'] === 120000.0);
        $response->assertSee($expense->transaction_number);
        $response->assertDontSee($income->transaction_number);
    }

    public function test_t_l04_halaman_cetak_menampilkan_laporan(): void
    {
        $user = User::factory()->bendahara()->create();
        $transaction = $this->makeTransaction(
            $user,
            Category::factory()->income()->create(),
            'income',
            '2026-07-01',
            175000,
        );

        $response = $this->actingAs($user)->get(route('reports.print'));

        $response->assertOk();
        $response->assertSee('Laporan Seluruh Transaksi');
        $response->assertSee('Saldo akhir');
        $response->assertSee($transaction->transaction_number);
        $response->assertSee('Rp 175.000');
        $response->assertSee('Cetak laporan');
    }

    public function test_t_l05_export_pdf_terbentuk(): void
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
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-31',
        ]));

        $response->assertOk();
        $response->assertDownload('laporan-keuangan-2026-08-01-2026-08-31.pdf');
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_t_l06_export_excel_terbentuk_dengan_header_dan_filter(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $included = $this->makeTransaction($user, $category, 'income', '2026-09-10', 310000);
        $excluded = $this->makeTransaction($user, $category, 'income', '2026-09-20', 410000);

        $response = $this->actingAs($user)->get(route('reports.excel', [
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-15',
        ]));

        $response->assertOk();
        $response->assertDownload('laporan-keuangan-2026-09-01-2026-09-15.xlsx');

        $spreadsheet = IOFactory::load($response->getFile()->getPathname());
        $summarySheet = $spreadsheet->getSheetByName('Ringkasan');
        $transactionSheet = $spreadsheet->getSheetByName('Transaksi');

        $this->assertNotNull($summarySheet);
        $this->assertNotNull($transactionSheet);
        $this->assertSame('Tanggal', $transactionSheet->getCell('B1')->getValue());
        $this->assertSame('Nominal (Rp)', $transactionSheet->getCell('I1')->getValue());
        $this->assertSame(2, $transactionSheet->getHighestDataRow());
        $this->assertSame($included->transaction_number, $transactionSheet->getCell('C2')->getValue());
        $this->assertSame(310000.0, (float) $transactionSheet->getCell('I2')->getValue());
        $this->assertNotSame($excluded->transaction_number, $transactionSheet->getCell('C2')->getValue());
    }

    public function test_filter_tanggal_tidak_valid_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)
            ->get(route('reports.index', [
                'date_from' => '2026-12-10',
                'date_to' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');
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
