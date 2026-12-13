<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\CashPayment;
use App\Models\CashPeriod;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BalanceService;
use App\Services\CashPaymentService;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CashPaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $year;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->bendahara()->create();
        $this->year = (int) now()->format('Y') - 1;
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_uang_kas(): void
    {
        $member = $this->makeMember('Anggota Tamu');

        $this->get(route('cash-payments.index'))->assertRedirect(route('login'));
        $this->post(route('cash-payments.store'), [])->assertRedirect(route('login'));
        $this->put(route('cash-payments.period.update'), [])->assertRedirect(route('login'));
        $this->get(route('cash-payments.history', $member))->assertRedirect(route('login'));
    }

    public function test_monitoring_hanya_menampilkan_anggota_yang_sudah_terdaftar_pada_periode(): void
    {
        $this->setPeriod();

        $this->makeMember('Andi Pratama', sprintf('%04d-01-15', $this->year));
        $this->makeMember('Siti Aminah', sprintf('%04d-02-10', $this->year));
        $this->makeMember('Budi Baru', sprintf('%04d-03-01', $this->year));

        $response = $this->actingAs($this->user)->get(route('cash-payments.index', [
            'month' => 2,
            'year' => $this->year,
        ]));

        $response->assertOk()
            ->assertSee('Monitoring Uang Kas')
            ->assertSee('Andi Pratama')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Baru');

        $rows = collect($response->viewData('rows')->items());

        $this->assertSame(
            ['Andi Pratama', 'Siti Aminah'],
            $rows->map(fn (array $row): string => $row['member']->full_name)->all(),
        );
        $this->assertSame(['unpaid', 'unpaid'], $rows->pluck('status')->all());
    }

    public function test_filter_tahun_mencakup_tahun_bergabung_anggota_terlama(): void
    {
        $this->makeMember('Anggota Lama', sprintf('%04d-05-01', $this->year));

        $response = $this->actingAs($this->user)->get(route('cash-payments.index'));

        $years = $response->viewData('years');

        $this->assertContains($this->year, $years);
        $this->assertContains((int) now()->year, $years);
    }

    public function test_ringkasan_mengikuti_periode_dan_total_pembayaran(): void
    {
        $this->setPeriod(50000);

        $lunas = $this->makeMember('Anggota Lunas');
        $sebagian = $this->makeMember('Anggota Sebagian');
        $belum = $this->makeMember('Anggota Belum');

        $this->postPayment($lunas, 50000, 2)->assertSessionHasNoErrors();
        $this->postPayment($sebagian, 20000, 2)->assertSessionHasNoErrors();

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);

        $this->assertSame(3, $data['summary']['members']);
        $this->assertSame(1, $data['summary']['paid']);
        $this->assertSame(2, $data['summary']['unpaid']);
        $this->assertSame(70000.0, $data['summary']['collected']);
        $this->assertSame(80000.0, $data['summary']['uncollected']);

        $statusFor = function (Member $member) use ($data): string {
            $row = $data['rows']->first(fn (array $row): bool => $row['member']->is($member));

            return $row['status'];
        };

        $this->assertSame('paid', $statusFor($lunas));
        $this->assertSame('unpaid', $statusFor($sebagian));
        $this->assertSame('unpaid', $statusFor($belum));
    }

    public function test_pembayaran_bulan_lain_tidak_menghitung_status_bulan_berjalan(): void
    {
        $this->setPeriod(50000, 1);
        $this->setPeriod(50000, 2);

        $member = $this->makeMember('Anggota Januari');

        $this->postPayment($member, 50000, 1)->assertSessionHasNoErrors();

        $januari = app(CashPaymentService::class)->monitoring($this->year, 1);
        $februari = app(CashPaymentService::class)->monitoring($this->year, 2);

        $this->assertSame('paid', $januari['rows']->first()['status']);
        $this->assertSame('unpaid', $februari['rows']->first()['status']);
        $this->assertSame(0.0, $februari['summary']['collected']);
    }

    public function test_filter_status_menampilkan_anggota_sesuai_status(): void
    {
        $this->setPeriod();

        $lunas = $this->makeMember('Anggota Lunas');
        $this->makeMember('Anggota Belum');

        $this->postPayment($lunas, 50000, 2)->assertSessionHasNoErrors();

        $paidResponse = $this->actingAs($this->user)->get(route('cash-payments.index', [
            'month' => 2,
            'year' => $this->year,
            'status' => 'paid',
        ]));

        $unpaidResponse = $this->actingAs($this->user)->get(route('cash-payments.index', [
            'month' => 2,
            'year' => $this->year,
            'status' => 'unpaid',
        ]));

        $this->assertSame(
            ['Anggota Lunas'],
            collect($paidResponse->viewData('rows')->items())
                ->map(fn (array $row): string => $row['member']->full_name)
                ->all(),
        );

        $this->assertSame(
            ['Anggota Belum'],
            collect($unpaidResponse->viewData('rows')->items())
                ->map(fn (array $row): string => $row['member']->full_name)
                ->all(),
        );
    }

    public function test_pembayaran_membuat_tepat_satu_transaksi_pemasukan(): void
    {
        $this->setPeriod(50000);

        $member = $this->makeMember('Anggota Bayar');

        $response = $this->postPayment($member, 50000, 2, sprintf('%04d-02-15', $this->year), 'Pembayaran tunai');

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertRedirect(route('cash-payments.index', ['month' => 2, 'year' => $this->year]));

        $transaction = Transaction::query()->sole();
        $payment = CashPayment::query()->sole();

        $this->assertSame('income', $transaction->type);
        $this->assertSame('active', $transaction->status);
        $this->assertSame($member->getKey(), $transaction->member_id);
        $this->assertSame($this->user->getKey(), $transaction->user_id);
        $this->assertSame('50000.00', $transaction->amount);
        $this->assertSame(sprintf('%04d-02-15', $this->year), $transaction->transaction_date?->format('Y-m-d'));
        $this->assertSame('Iuran Anggota', $transaction->category?->name);
        $this->assertStringContainsString('Uang kas Februari '.$this->year, $transaction->description);
        $this->assertStringContainsString('Pembayaran tunai', $transaction->description);

        $this->assertSame($transaction->getKey(), $payment->transaction_id);
        $this->assertSame($member->getKey(), $payment->member_id);
        $this->assertSame(2, $payment->period_month);
        $this->assertSame($this->year, $payment->period_year);
        $this->assertSame('50000.00', $payment->amount);
        $this->assertSame('Pembayaran tunai', $payment->note);
        $this->assertSame($this->user->getKey(), $payment->user_id);

        $this->assertDatabaseCount('transaction_logs', 1);

        $other = $this->makeMember('Anggota Lain');
        $this->postPayment($other, 50000, 2)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('transactions', 2);
        $this->assertSame(
            1,
            Category::query()->where('name', 'Iuran Anggota')->where('type', 'income')->count(),
        );
    }

    public function test_pembayaran_ditolak_jika_nominal_periode_belum_diatur(): void
    {
        $member = $this->makeMember('Anggota Baru');

        $response = $this->postPayment($member, 50000);

        $response->assertSessionHasErrors('period_month');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('cash_payments', 0);

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);

        $this->assertNull($data['obligation']);
        $this->assertFalse($data['has_obligation']);
        $this->assertSame(0, $data['summary']['unpaid']);
        $this->assertNull($data['summary']['uncollected']);
        $this->assertSame('unset', $data['rows']->first()['status']);
    }

    public function test_pembayaran_lunas_tidak_boleh_dicatat_dua_kali(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Lunas');

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $duplicate = $this->postPayment($member, 50000, 2);

        $duplicate->assertSessionHasErrors('amount');
        $this->assertStringContainsString('sudah lunas', session('errors')->first('amount'));

        $this->assertDatabaseCount('cash_payments', 1);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_pembayaran_bertahap_dihitung_dari_total_sampai_lunas(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Bertahap');

        $this->postPayment($member, 20000, 2)->assertSessionHasNoErrors();

        $afterFirst = app(CashPaymentService::class)->monitoring($this->year, 2);
        $firstRow = $afterFirst['rows']->first();

        $this->assertSame('unpaid', $firstRow['status']);
        $this->assertSame(20000.0, $firstRow['paid']);
        $this->assertSame(30000.0, $firstRow['remaining']);
        $this->assertSame(1, $firstRow['payments_count']);

        $this->postPayment($member, 30000, 2)->assertSessionHasNoErrors();

        $afterSecond = app(CashPaymentService::class)->monitoring($this->year, 2);
        $secondRow = $afterSecond['rows']->first();

        $this->assertSame('paid', $secondRow['status']);
        $this->assertSame(50000.0, $secondRow['paid']);
        $this->assertSame(0.0, $secondRow['remaining']);
        $this->assertSame(2, $secondRow['payments_count']);

        $this->assertSame(50000.0, (float) Transaction::query()->where('status', 'active')->sum('amount'));
        $this->assertDatabaseCount('cash_payments', 2);
    }

    public function test_pembayaran_melebihi_sisa_kewajiban_ditolak(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Lebih');

        $this->postPayment($member, 60000, 2)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('cash_payments', 0);

        $this->postPayment($member, 30000, 2)->assertSessionHasNoErrors();

        $this->postPayment($member, 25000, 2)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('cash_payments', 1);
    }

    public function test_anggota_tidak_boleh_membayar_periode_sebelum_bergabung(): void
    {
        $this->setPeriod();
        $member = $this->makeMember('Anggota Baru', sprintf('%04d-03-01', $this->year));

        $response = $this->postPayment($member, 50000, 2);

        $response->assertSessionHasErrors('member_id');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('cash_payments', 0);

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);

        $this->assertCount(0, $data['rows']);
    }

    public function test_transaksi_dibatalkan_tidak_lagi_dihitung_sebagai_pembayaran(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Batal');

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $transaction = Transaction::query()->sole();
        app(TransactionService::class)->cancel($transaction, $this->user);

        $afterCancel = app(CashPaymentService::class)->monitoring($this->year, 2);

        $this->assertSame('unpaid', $afterCancel['rows']->first()['status']);
        $this->assertSame(0.0, $afterCancel['summary']['collected']);
        $this->assertSame(50000.0, $afterCancel['summary']['uncollected']);
        $this->assertSame('cancelled', $transaction->refresh()->status);

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $this->assertSame(2, CashPayment::query()->count());
        $this->assertSame(2, Transaction::query()->count());
        $this->assertSame(1, Transaction::query()->where('status', 'active')->count());
        $this->assertSame('paid', app(CashPaymentService::class)->monitoring($this->year, 2)['rows']->first()['status']);
    }

    public function test_perubahan_nominal_transaksi_terhubung_mengikuti_nominal_aktual(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Edit');

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $transaction = Transaction::query()->sole();

        app(TransactionService::class)->update($transaction, [
            'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
            'amount' => 45000,
            'description' => $transaction->description,
            'category_id' => $transaction->category_id,
            'member_id' => $member->getKey(),
            'activity_id' => null,
        ], $this->user);

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);
        $row = $data['rows']->first();

        $this->assertSame(45000.0, $row['paid']);
        $this->assertSame(45000.0, $data['summary']['collected']);
        $this->assertSame(5000.0, $data['summary']['uncollected']);
        $this->assertSame('unpaid', $row['status']);
    }

    public function test_pembayaran_masuk_ke_laporan_bulanan_dan_dashboard(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Laporan');

        $this->postPayment($member, 50000, 2, sprintf('%04d-02-10', $this->year))->assertSessionHasNoErrors();

        $from = CarbonImmutable::create($this->year, 2, 1)->startOfDay();
        $to = $from->endOfMonth();

        $totals = BalanceService::totals($from, $to);

        $this->assertSame(50000.0, $totals['income']);
        $this->assertSame(0.0, $totals['expense']);
        $this->assertSame(50000.0, $totals['saldo']);

        $report = $this->actingAs($this->user)->get(route('reports.index', [
            'month' => 2,
            'year' => $this->year,
        ]));

        $report->assertOk()
            ->assertSee('Rp 50.000')
            ->assertSee('Uang kas Februari '.$this->year);

        $dashboard = $this->actingAs($this->user)->get(route('dashboard', [
            'date_from' => $from->format('Y-m-d'),
            'date_to' => $to->format('Y-m-d'),
        ]));

        $dashboard->assertOk()->assertSee('Rp 50.000');
    }

    public function test_riwayat_uang_kas_anggota_terhubung_dengan_transaksi(): void
    {
        $this->setPeriod(50000, 1);
        $this->setPeriod(50000, 2);

        $member = $this->makeMember('Anggota Riwayat');
        $other = $this->makeMember('Anggota Lain');

        $this->postPayment($member, 12345, 1, sprintf('%04d-01-10', $this->year), 'Cicilan pertama');
        $this->postPayment($member, 23456, 2, sprintf('%04d-02-10', $this->year), 'Cicilan kedua');
        $this->postPayment($other, 98765, 1, sprintf('%04d-01-10', $this->year));

        $response = $this->actingAs($this->user)->get(route('cash-payments.history', $member));

        $response->assertOk()
            ->assertSee('Riwayat Uang Kas')
            ->assertSee('Januari '.$this->year)
            ->assertSee('Februari '.$this->year)
            ->assertSee('Rp 12.345')
            ->assertSee('Rp 23.456')
            ->assertSee('Cicilan pertama')
            ->assertSee('Cicilan kedua')
            ->assertDontSee('Rp 98.765');
    }

    public function test_nominal_periode_dapat_dibuat_dan_diperbarui(): void
    {
        $create = $this->actingAs($this->user)->put(route('cash-payments.period.update'), [
            'period_month' => 2,
            'period_year' => $this->year,
            'period_amount' => 75000,
        ]);

        $create->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('cash_periods', [
            'year' => $this->year,
            'month' => 2,
            'amount' => 75000,
        ]);

        $update = $this->actingAs($this->user)->put(route('cash-payments.period.update'), [
            'period_month' => 2,
            'period_year' => $this->year,
            'period_amount' => 80000,
        ]);

        $update->assertSessionHasNoErrors();

        $this->assertDatabaseCount('cash_periods', 1);
        $this->assertDatabaseHas('cash_periods', [
            'year' => $this->year,
            'month' => 2,
            'amount' => 80000,
        ]);

        $invalid = $this->actingAs($this->user)->put(route('cash-payments.period.update'), [
            'period_month' => 2,
            'period_year' => $this->year,
            'period_amount' => 0,
        ]);

        $invalid->assertSessionHasErrors('period_amount');
        $this->assertDatabaseHas('cash_periods', [
            'year' => $this->year,
            'month' => 2,
            'amount' => 80000,
        ]);
    }

    public function test_tamu_tidak_dapat_mengedit_pembayaran_uang_kas(): void
    {
        $this->setPeriod();
        $member = $this->makeMember('Anggota Tamu');

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();
        $payment = CashPayment::query()->sole();

        $this->app['auth']->logout();
        $this->flushSession();

        $this->get(route('cash-payments.edit', $payment))->assertRedirect(route('login'));
        $this->put(route('cash-payments.update', $payment), [])->assertRedirect(route('login'));
    }

    public function test_halaman_edit_menampilkan_data_pembayaran(): void
    {
        $this->setPeriod();
        $member = $this->makeMember('Anggota Edit');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();

        $response = $this->actingAs($this->user)->get(route('cash-payments.edit', $payment));

        $response->assertOk()
            ->assertSee('Edit Pembayaran Uang Kas')
            ->assertSee('Anggota Edit')
            ->assertSee('Sudah Bayar')
            ->assertSee('Rp 50.000');

        $this->assertTrue($response->viewData('isActive'));
        $this->assertSame('paid', $response->viewData('periodStatus'));
    }

    public function test_edit_dapat_mengoreksi_anggota_periode_nominal_dan_tanggal(): void
    {
        $this->setPeriod(50000, 2);
        $this->setPeriod(50000, 3);

        $member = $this->makeMember('Anggota Awal');
        $replacement = $this->makeMember('Anggota Koreksi');

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();
        $payment = CashPayment::query()->sole();
        $transactionId = $payment->transaction_id;

        $response = $this->updatePayment($payment, [
            'member_id' => $replacement->getKey(),
            'period_month' => 3,
            'amount' => 50000,
            'paid_at' => sprintf('%04d-03-10', $this->year),
            'status' => 'paid',
            'note' => 'Koreksi data pembayaran',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertRedirect(route('cash-payments.history', $replacement));

        $payment->refresh();
        $transaction = Transaction::query()->sole();

        $this->assertSame($replacement->getKey(), $payment->member_id);
        $this->assertSame(3, $payment->period_month);
        $this->assertSame($this->year, $payment->period_year);
        $this->assertSame('50000.00', $payment->amount);
        $this->assertSame('Koreksi data pembayaran', $payment->note);
        $this->assertSame($transactionId, $payment->transaction_id);

        $this->assertSame($replacement->getKey(), $transaction->member_id);
        $this->assertSame('50000.00', $transaction->amount);
        $this->assertSame(sprintf('%04d-03-10', $this->year), $transaction->transaction_date?->format('Y-m-d'));
        $this->assertStringContainsString('Uang kas Maret '.$this->year, $transaction->description);
        $this->assertStringContainsString('Anggota Koreksi', $transaction->description);
        $this->assertSame('active', $transaction->status);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('cash_payments', 1);

        $february = app(CashPaymentService::class)->monitoring($this->year, 2);
        $march = app(CashPaymentService::class)->monitoring($this->year, 3);

        $this->assertSame(0.0, $february['summary']['collected']);
        $this->assertSame('paid', $march['rows']->firstWhere('member.id', $replacement->getKey())['status']);
        $this->assertSame(50000.0, $march['summary']['collected']);

        $marchReport = $this->actingAs($this->user)->get(route('reports.index', [
            'month' => 3,
            'year' => $this->year,
        ]));

        $marchReport->assertOk()
            ->assertSee('Uang kas Maret '.$this->year)
            ->assertSee('Rp 50.000');

        $februaryReport = $this->actingAs($this->user)->get(route('reports.index', [
            'month' => 2,
            'year' => $this->year,
        ]));

        $februaryReport->assertOk()->assertDontSee('Uang kas Februari '.$this->year);
    }

    public function test_edit_note_pembayaran_sebagian_tetap_menjaga_transaksi_aktif(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Sebagian');
        $this->postPayment($member, 20000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();

        $response = $this->updatePayment($payment, [
            'amount' => 20000,
            'status' => 'paid',
            'note' => 'Catatan diperbaiki',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertStringContainsString('masih Belum Bayar', session('success'));
        $this->assertSame('active', $payment->refresh()->transaction->status);
        $this->assertSame('Catatan diperbaiki', $payment->note);
        $this->assertDatabaseCount('cash_payments', 1);
        $this->assertDatabaseCount('transactions', 1);

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);
        $this->assertSame('unpaid', $data['rows']->first()['status']);
        $this->assertSame(20000.0, $data['summary']['collected']);
    }

    public function test_status_belum_bayar_membatalkan_transaksi_tanpa_menghapus_riwayat(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Batal');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();
        $transaction = $payment->transaction;

        $response = $this->updatePayment($payment, ['status' => 'unpaid']);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertStringContainsString('masih Belum Bayar', session('success'));

        $payment->refresh();
        $transaction->refresh();

        $this->assertSame('cancelled', $transaction->status);
        $this->assertNotNull($transaction->cancelled_at);
        $this->assertSame('50000.00', $payment->amount);
        $this->assertDatabaseCount('cash_payments', 1);
        $this->assertDatabaseCount('transactions', 1);

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);
        $this->assertSame('unpaid', $data['rows']->first()['status']);
        $this->assertSame(0.0, $data['summary']['collected']);
        $this->assertSame(50000.0, $data['summary']['uncollected']);

        $report = $this->actingAs($this->user)->get(route('reports.index', [
            'month' => 2,
            'year' => $this->year,
        ]));

        $report->assertOk()->assertDontSee('Uang kas Februari '.$this->year);
    }

    public function test_status_sudah_bayar_mengaktifkan_kembali_transaksi_yang_sama(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Aktif Kembali');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();
        $transactionId = $payment->transaction_id;

        $this->updatePayment($payment, ['status' => 'unpaid'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $payment->refresh()->transaction->status);

        $response = $this->updatePayment($payment, [
            'amount' => 50000,
            'status' => 'paid',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertStringContainsString('sudah lunas', session('success'));

        $payment->refresh();

        $this->assertSame($transactionId, $payment->transaction_id);
        $this->assertSame('active', $payment->transaction->status);
        $this->assertNull($payment->transaction->cancelled_at);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('cash_payments', 1);

        $data = app(CashPaymentService::class)->monitoring($this->year, 2);
        $this->assertSame('paid', $data['rows']->first()['status']);
        $this->assertSame(50000.0, $data['summary']['collected']);

        $report = $this->actingAs($this->user)->get(route('reports.index', [
            'month' => 2,
            'year' => $this->year,
        ]));

        $report->assertOk()->assertSee('Uang kas Februari '.$this->year);
    }

    public function test_status_sudah_bayar_dengan_nominal_kurang_ditolak(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Kurang');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();
        $this->updatePayment($payment, ['status' => 'unpaid'])->assertSessionHasNoErrors();

        $response = $this->updatePayment($payment, [
            'amount' => 20000,
            'status' => 'paid',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertStringContainsString('belum mencapai kewajiban', session('errors')->first('amount'));

        $this->assertSame('cancelled', $payment->refresh()->transaction->status);
        $this->assertSame('50000.00', $payment->transaction->amount);
    }

    public function test_edit_nominal_melebihi_kewajiban_ditolak(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Lebih');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();

        $response = $this->updatePayment($payment, [
            'amount' => 60000,
            'status' => 'paid',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertStringContainsString('melebihi sisa kewajiban', session('errors')->first('amount'));

        $this->assertSame('50000.00', $payment->refresh()->amount);
        $this->assertSame('50000.00', $payment->transaction->amount);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_edit_ditolak_jika_periode_sudah_lunas_oleh_pembayaran_lain(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Ganda');

        $this->postPayment($member, 20000, 2)->assertSessionHasNoErrors();
        $partial = CashPayment::query()->sole();

        $this->updatePayment($partial, ['status' => 'unpaid'])->assertSessionHasNoErrors();
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $response = $this->updatePayment($partial, [
            'amount' => 20000,
            'status' => 'paid',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertStringContainsString('sudah lunas oleh pembayaran lain', session('errors')->first('amount'));

        $this->assertSame('cancelled', $partial->refresh()->transaction->status);
        $this->assertSame(1, Transaction::query()->where('status', 'active')->count());
        $this->assertSame(50000.0, (float) Transaction::query()->where('status', 'active')->sum('amount'));
    }

    public function test_edit_ditolak_jika_anggota_belum_bergabung_atau_periode_belum_diatur(): void
    {
        $this->setPeriod(50000, 2);
        $member = $this->makeMember('Anggota Awal');
        $newMember = $this->makeMember('Anggota Baru', sprintf('%04d-03-01', $this->year));

        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();
        $payment = CashPayment::query()->sole();

        $notJoined = $this->updatePayment($payment, [
            'member_id' => $newMember->getKey(),
            'status' => 'unpaid',
        ]);

        $notJoined->assertSessionHasErrors('member_id');

        $noPeriod = $this->updatePayment($payment, [
            'period_month' => 4,
            'status' => 'unpaid',
        ]);

        $noPeriod->assertSessionHasErrors('period_month');

        $this->assertSame($member->getKey(), $payment->refresh()->member_id);
        $this->assertSame(2, $payment->period_month);
        $this->assertSame('active', $payment->transaction->status);
    }

    public function test_edit_menolak_status_dan_nominal_tidak_valid(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Validasi');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();

        $response = $this->updatePayment($payment, [
            'amount' => 0,
            'status' => 'unknown',
        ]);

        $response->assertSessionHasErrors(['amount', 'status']);

        $this->assertSame('50000.00', $payment->refresh()->amount);
        $this->assertSame('active', $payment->transaction->status);
    }

    public function test_tombol_edit_tersedia_di_monitoring_dan_riwayat(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Tombol Edit');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();

        $monitoring = $this->actingAs($this->user)->get(route('cash-payments.index', [
            'month' => 2,
            'year' => $this->year,
        ]));

        $monitoring->assertOk()->assertSee(route('cash-payments.edit', $payment), false);

        $history = $this->actingAs($this->user)->get(route('cash-payments.history', $member));

        $history->assertOk()->assertSee(route('cash-payments.edit', $payment), false);
    }

    public function test_tombol_edit_tersedia_untuk_anggota_yang_belum_memiliki_pembayaran(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Belum Bayar');

        $url = route('cash-payments.index', [
            'month' => 2,
            'year' => $this->year,
            'member' => $member->getKey(),
            'open_payment' => 1,
        ]);

        $response = $this->actingAs($this->user)->get($url);

        $response->assertOk()
            ->assertSee('Edit')
            ->assertSee('member='.$member->getKey(), false)
            ->assertSee('open_payment=1', false)
            ->assertSee('cash-payment-modal', false)
            ->assertSee('showModal', false);

        $this->assertTrue($response->viewData('openPaymentModal'));
        $this->assertSame($member->getKey(), $response->viewData('selectedMemberId'));
        $this->assertSame(
            'unpaid',
            $response->viewData('rows')->firstWhere('member.id', $member->getKey())['status'],
        );
    }

    public function test_edit_mencatat_aktivitas_pengguna(): void
    {
        $this->setPeriod(50000);
        $member = $this->makeMember('Anggota Log');
        $this->postPayment($member, 50000, 2)->assertSessionHasNoErrors();

        $payment = CashPayment::query()->sole();

        $this->updatePayment($payment, ['note' => 'Catatan log'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->user->getKey(),
            'action' => 'updated',
            'module' => 'cash_payment',
        ]);
    }

    private function setPeriod(float $amount = 50000, int $month = 2): CashPeriod
    {
        return CashPeriod::factory()
            ->forPeriod($this->year, $month)
            ->create(['amount' => $amount]);
    }

    private function makeMember(string $name, ?string $joinDate = null, string $status = 'active'): Member
    {
        return Member::factory()->create([
            'full_name' => $name,
            'join_date' => $joinDate ?? sprintf('%04d-01-05', $this->year),
            'status' => $status,
        ]);
    }

    private function postPayment(
        Member $member,
        float $amount,
        int $month = 2,
        ?string $paidAt = null,
        string $note = '',
    ): TestResponse {
        return $this->actingAs($this->user)->post(route('cash-payments.store'), [
            'member_id' => $member->getKey(),
            'period_month' => $month,
            'period_year' => $this->year,
            'amount' => $amount,
            'paid_at' => $paidAt ?? sprintf('%04d-%02d-10', $this->year, $month),
            'note' => $note,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function updatePayment(CashPayment $payment, array $overrides = []): TestResponse
    {
        return $this->actingAs($this->user)->put(route('cash-payments.update', $payment), array_merge([
            'member_id' => $payment->member_id,
            'period_month' => $payment->period_month,
            'period_year' => $payment->period_year,
            'amount' => (float) ($payment->transaction?->amount ?? $payment->amount),
            'paid_at' => $payment->paid_at?->format('Y-m-d') ?? sprintf('%04d-%02d-10', $this->year, $payment->period_month),
            'status' => $payment->transaction?->status === 'active' ? 'paid' : 'unpaid',
            'note' => $payment->note,
        ], $overrides));
    }
}
