<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_menampilkan_statistik_aktual(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();

        Member::factory()->count(3)->active()->create();
        Member::factory()->create(['status' => 'inactive']);

        $this->makeTransaction($user, $incomeCategory, 'income', '2026-12-01', 500000);
        $this->makeTransaction($user, $expenseCategory, 'expense', '2026-12-02', 200000);
        $this->makeTransaction($user, $incomeCategory, 'income', '2026-12-03', 900000, cancelled: true);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('totals', fn (array $totals): bool => $totals['income'] === 500000.0
            && $totals['expense'] === 200000.0
            && $totals['saldo'] === 300000.0);
        $response->assertViewHas('transactionCount', 2);
        $response->assertViewHas('memberCount', 4);
        $response->assertViewHas('activeMemberCount', 3);
    }

    public function test_filter_periode_membatasi_statistik_dan_transaksi_terbaru(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        $this->makeTransaction($user, $category, 'income', '2026-01-15', 100000);
        $this->makeTransaction($user, $category, 'income', '2026-02-10', 250000);

        $response = $this->actingAs($user)->get(route('dashboard', [
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-28',
        ]));

        $response->assertOk();
        $response->assertViewHas('totals', fn (array $totals): bool => $totals['income'] === 250000.0
            && $totals['saldo'] === 250000.0);
        $response->assertViewHas('transactionCount', 1);
        $response->assertViewHas('latestTransactions', fn ($transactions): bool => $transactions->count() === 1);
        $response->assertSee('10-02-2026');
    }

    public function test_grafik_berisi_enam_bulan_dan_hanya_transaksi_aktif(): void
    {
        $user = User::factory()->bendahara()->create();
        $incomeCategory = Category::factory()->income()->create();
        $expenseCategory = Category::factory()->expense()->create();
        $now = CarbonImmutable::now();

        $this->makeTransaction($user, $incomeCategory, 'income', $now->format('Y-m-d'), 400000);
        $this->makeTransaction($user, $expenseCategory, 'expense', $now->format('Y-m-d'), 150000);
        $this->makeTransaction(
            $user,
            $incomeCategory,
            'income',
            $now->subMonths(7)->format('Y-m-d'),
            990000,
        );

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('chart', function (array $chart): bool {
            return count($chart['labels']) === 6
                && count($chart['income']) === 6
                && count($chart['expense']) === 6
                && array_sum($chart['income']) === 400000.0
                && array_sum($chart['expense']) === 150000.0;
        });
        $response->assertViewHas('hasChartData', true);
    }

    public function test_dashboard_menampilkan_sepuluh_transaksi_terbaru_dan_ringkasan_kegiatan(): void
    {
        $user = User::factory()->bendahara()->create();
        $category = Category::factory()->income()->create();

        foreach (range(1, 12) as $day) {
            $this->makeTransaction($user, $category, 'income', sprintf('2026-09-%02d', $day), 10000);
        }

        Activity::factory()->for($user)->create(['status' => 'planned']);
        Activity::factory()->for($user)->create(['status' => 'ongoing']);
        Activity::factory()->for($user)->create(['status' => 'completed']);
        Activity::factory()->for($user)->create(['status' => 'cancelled']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $this->assertCount(10, $response->viewData('latestTransactions'));
        $response->assertViewHas('activityCounts', fn (array $counts): bool => $counts === [
            'planned' => 1,
            'ongoing' => 1,
            'completed' => 1,
            'cancelled' => 1,
        ]);
        $response->assertViewHas('activityTotal', 4);
    }

    public function test_dashboard_menampilkan_empty_state_tanpa_data(): void
    {
        $user = User::factory()->bendahara()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('hasChartData', false);
        $response->assertSee('Belum ada transaksi');
        $response->assertSee('Belum ada data grafik');
    }

    public function test_filter_tanggal_tidak_valid_ditolak(): void
    {
        $user = User::factory()->bendahara()->create();

        $this->actingAs($user)
            ->get(route('dashboard', [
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
