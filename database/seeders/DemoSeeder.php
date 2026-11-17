<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityDocument;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\TransactionLog;
use App\Models\User;
use App\Services\TransactionNumberService;
use Illuminate\Support\Carbon;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Jumlah nominal sesuai konteks kategori (Rupiah).
     */
    private const CATEGORY_AMOUNTS = [
        'Iuran Anggota' => [50_000, 100_000],
        'Sumbangan' => [500_000, 2_000_000],
        'Dana Bantuan' => [1_000_000, 3_000_000],
        'Pendapatan Kegiatan' => [1_000_000, 3_000_000],
        'Konsumsi' => [100_000, 300_000],
        'Transportasi' => [50_000, 150_000],
        'Perlengkapan' => [100_000, 500_000],
        'Operasional' => [50_000, 100_000],
        'Dokumentasi' => [100_000, 200_000],
    ];

    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $bendahara = User::query()->where('role', 'user')->first();
        $users = [$admin, $bendahara];

        // ---------- 1. Anggota ----------
        $members = Member::factory()->count(10)->create();

        // ---------- 2. Kegiatan + dokumentasi ----------
        $activities = Activity::factory()
            ->count(3)
            ->create(['user_id' => $admin->id]);

        foreach ($activities as $activity) {
            ActivityDocument::factory()
                ->count(fake()->numberBetween(1, 3))
                ->create([
                    'activity_id' => $activity->id,
                    'uploaded_by' => $admin->id,
                ]);
        }

        // ---------- 3. Transaksi (urut kronologis 6 bulan terakhir) ----------
        $incomeCategories = Category::query()->where('type', 'income')->get();
        $expenseCategories = Category::query()->where('type', 'expense')->get();

        $startDate = Carbon::now()->subMonths(6)->startOfMonth();
        $totalDays = 175;
        $jumlahTransaksi = 60;
        $saldo = 0;

        for ($i = 0; $i < $jumlahTransaksi; $i++) {
            $date = $startDate->copy()
                ->addDays(intdiv($i * $totalDays, $jumlahTransaksi))
                ->addDays(fake()->numberBetween(0, 2));

            $isIncome = fake()->randomFloat(2, 0, 1) < 0.6;
            $type = $isIncome ? 'income' : 'expense';
            $category = fake()->randomElement($isIncome ? $incomeCategories : $expenseCategories);
            [$min, $max] = self::CATEGORY_AMOUNTS[$category->name];
            $amount = fake()->numberBetween($min, $max);

            // Aturan bisnis: pengeluaran tidak boleh membuat saldo negatif.
            if (!$isIncome && $amount > $saldo) {
                $type = 'income';
                $category = fake()->randomElement($incomeCategories);
                [$min, $max] = self::CATEGORY_AMOUNTS[$category->name];
                $amount = fake()->numberBetween($min, $max);
                $isIncome = true;
            }

            $memberId = null;
            $activityId = null;

            if ($category->name === 'Iuran Anggota') {
                $memberId = fake()->randomElement($members->where('status', 'active')->all())->id;
            } elseif ($category->name === 'Pendapatan Kegiatan') {
                $activityId = fake()->randomElement($activities)->id;
            } elseif (!$isIncome && fake()->boolean(40)) {
                $activityId = fake()->randomElement($activities)->id;
            }

            $transaction = Transaction::query()->create([
                'transaction_number' => TransactionNumberService::generate($type, $date),
                'type' => $type,
                'transaction_date' => $date->format('Y-m-d'),
                'amount' => $amount,
                'description' => $this->description($category->name, $memberId ? Member::find($memberId)->full_name : null),
                'category_id' => $category->id,
                'member_id' => $memberId,
                'activity_id' => $activityId,
                'user_id' => fake()->randomElement($users)->id,
                'status' => 'active',
            ]);

            TransactionLog::query()->create([
                'transaction_id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'action' => 'created',
                'new_data' => $this->snapshot($transaction),
            ]);

            $saldo += $isIncome ? $amount : -$amount;
        }

        // ---------- 4. Pembatalan transaksi (demo mekanisme cancel) ----------
        $toCancel = Transaction::query()
            ->where('status', 'active')
            ->inRandomOrder()
            ->limit(4)
            ->get();

        foreach ($toCancel as $transaction) {
            if ($transaction->type === 'income' && $transaction->amount > $saldo) {
                continue;
            }

            $transaction->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            TransactionLog::query()->create([
                'transaction_id' => $transaction->id,
                'user_id' => $admin->id,
                'action' => 'cancelled',
                'old_data' => $this->snapshot($transaction),
                'new_data' => array_merge($this->snapshot($transaction), ['status' => 'cancelled']),
                'note' => 'Data demo: dibatalkan untuk uji mekanisme pembatalan',
            ]);

            $saldo += $transaction->type === 'income' ? -$transaction->amount : $transaction->amount;
        }

        // ---------- 5. Log aktivitas contoh ----------
        $logs = [
            ['user_id' => $admin->id, 'action' => 'login', 'module' => 'auth', 'description' => 'Administrator SIKOR berhasil login'],
            ['user_id' => $bendahara->id, 'action' => 'login', 'module' => 'auth', 'description' => 'Bendahara SIKOR berhasil login'],
            ['user_id' => $admin->id, 'action' => 'created', 'module' => 'member', 'description' => 'Menambahkan data anggota baru'],
            ['user_id' => $bendahara->id, 'action' => 'updated', 'module' => 'category', 'description' => 'Memperbarui kategori Operasional'],
            ['user_id' => $bendahara->id, 'action' => 'created', 'module' => 'transaction', 'description' => 'Mencatat transaksi pemasukan baru'],
            ['user_id' => $admin->id, 'action' => 'created', 'module' => 'activity', 'description' => 'Mengunggah dokumentasi kegiatan'],
            ['user_id' => null, 'action' => 'login_failed', 'module' => 'auth', 'description' => 'Percobaan login gagal (email tidak terdaftar)'],
        ];

        foreach ($logs as $log) {
            ActivityLog::query()->create($log + ['ip_address' => '127.0.0.1']);
        }
    }

    /**
     * Deskripsi transaksi sesuai kategori.
     */
    private function description(string $categoryName, ?string $memberName): string
    {
        return match ($categoryName) {
            'Iuran Anggota' => 'Iuran bulanan '.$memberName,
            'Sumbangan' => 'Sumbangan alumni untuk program organisasi',
            'Dana Bantuan' => 'Dana bantuan dari fakultas',
            'Pendapatan Kegiatan' => 'Pendapatan pendaftaran kegiatan',
            'Konsumsi' => 'Konsumsi rapat dan kegiatan',
            'Transportasi' => 'Transportasi menuju lokasi kegiatan',
            'Perlengkapan' => 'Pembelian perlengkapan kegiatan',
            'Operasional' => 'Kebutuhan operasional organisasi',
            'Dokumentasi' => 'Cetak dan dokumentasi kegiatan',
            default => 'Transaksi kas organisasi',
        };
    }

    /**
     * Snapshot ringkas transaksi untuk disimpan di transaction_logs.
     */
    private function snapshot(Transaction $transaction): array
    {
        return [
            'transaction_number' => $transaction->transaction_number,
            'type' => $transaction->type,
            'amount' => $transaction->amount,
            'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
            'description' => $transaction->description,
            'status' => $transaction->status,
        ];
    }
}
