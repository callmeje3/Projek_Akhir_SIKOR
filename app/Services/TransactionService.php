<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TransactionService
{
    /**
     * Menyimpan transaksi baru beserta nomor unik dan log 'created'.
     *
     * Aturan bisnis (docs/PRD.md):
     * - Nomor transaksi dibuat di dalam DB transaction.
     * - Pengeluaran tidak boleh membuat saldo negatif.
     * - Setiap perubahan transaksi dicatat di transaction_logs.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(string $type, array $data, User $user, ?UploadedFile $proof = null): Transaction
    {
        $this->ensureSupportedType($type);
        $proofPath = $proof?->store('transactions', 'public');

        try {
            return DB::transaction(function () use ($type, $data, $user, $proofPath): Transaction {
                $date = $this->date($data['transaction_date']);
                $category = $this->categoryForType((int) $data['category_id'], $type);

                $this->ensureExpenseDoesNotExceedBalance($type, (float) $data['amount']);

                $transaction = Transaction::query()->create([
                    'transaction_number' => $this->nextTransactionNumber($type, $date),
                    'type' => $type,
                    'transaction_date' => $date->format('Y-m-d'),
                    'amount' => $data['amount'],
                    'description' => $data['description'],
                    'proof_path' => $proofPath,
                    'status' => 'active',
                    'category_id' => $category->getKey(),
                    'member_id' => $data['member_id'] ?? null,
                    'activity_id' => $data['activity_id'] ?? null,
                    'user_id' => $user->getKey(),
                ]);

                $this->writeLog($transaction, $user, 'created', null, $this->snapshot($transaction));

                return $transaction;
            });
        } catch (Throwable $exception) {
            if ($proofPath !== null) {
                Storage::disk('public')->delete($proofPath);
            }

            throw $exception;
        }
    }

    /**
     * Memperbarui transaksi aktif dan mencatat snapshot sebelum/sesudah.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Transaction $transaction, array $data, User $user, ?UploadedFile $proof = null): Transaction
    {
        $newProofPath = $proof?->store('transactions', 'public');
        $oldProofPath = null;

        try {
            $updated = DB::transaction(function () use ($transaction, $data, $user, $newProofPath, &$oldProofPath): Transaction {
                $locked = Transaction::query()
                    ->whereKey($transaction->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'active') {
                    throw ValidationException::withMessages([
                        'transaction' => 'Transaksi yang dibatalkan tidak dapat diubah.',
                    ]);
                }

                $category = $this->categoryForType((int) $data['category_id'], $locked->type);

                $this->ensureExpenseDoesNotExceedBalance($locked->type, (float) $data['amount'], $locked);

                $oldProofPath = $locked->proof_path;
                $oldData = $this->snapshot($locked);

                $locked->fill([
                    'transaction_date' => $this->date($data['transaction_date'])->format('Y-m-d'),
                    'amount' => $data['amount'],
                    'description' => $data['description'],
                    'category_id' => $category->getKey(),
                    'member_id' => $data['member_id'] ?? null,
                    'activity_id' => $data['activity_id'] ?? null,
                    'proof_path' => $newProofPath ?? $locked->proof_path,
                ])->save();

                $this->writeLog($locked, $user, 'updated', $oldData, $this->snapshot($locked));

                return $locked->refresh();
            });
        } catch (Throwable $exception) {
            if ($newProofPath !== null) {
                Storage::disk('public')->delete($newProofPath);
            }

            throw $exception;
        }

        if ($newProofPath !== null && $oldProofPath !== null) {
            Storage::disk('public')->delete($oldProofPath);
        }

        return $updated;
    }

    /**
     * Membatalkan transaksi tanpa menghapus data (status cancelled).
     */
    public function cancel(Transaction $transaction, User $user, ?string $note = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $user, $note): Transaction {
            $locked = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'active') {
                throw ValidationException::withMessages([
                    'transaction' => 'Transaksi ini sudah dibatalkan.',
                ]);
            }

            $oldData = $this->snapshot($locked);

            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            $this->writeLog($locked, $user, 'cancelled', $oldData, $this->snapshot($locked), $note);

            return $locked->refresh();
        });
    }

    /**
     * Menghapus transaksi secara nyata beserta file buktinya.
     */
    public function delete(Transaction $transaction): void
    {
        $proofPath = $transaction->proof_path;

        DB::transaction(function () use ($transaction): void {
            $locked = Transaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->delete();
        });

        if ($proofPath !== null) {
            Storage::disk('public')->delete($proofPath);
        }
    }

    /**
     * Pastikan kategori yang dipilih sesuai dengan jenis transaksi (T-T04).
     */
    private function categoryForType(int $categoryId, string $type): Category
    {
        $category = Category::query()->find($categoryId);

        if ($category === null || $category->type !== $type) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori yang dipilih tidak sesuai dengan jenis transaksi.',
            ]);
        }

        return $category;
    }

    /**
     * Pengeluaran tidak boleh membuat saldo negatif (T-T05).
     *
     * Saat mengubah pengeluaran, nominal lama dikembalikan lebih dulu karena
     * saldo saat ini masih memuat nilai tersebut.
     */
    private function ensureExpenseDoesNotExceedBalance(string $type, float $amount, ?Transaction $current = null): void
    {
        if ($type !== 'expense') {
            return;
        }

        $balance = BalanceService::totals()['saldo'];

        if ($current !== null && $current->status === 'active') {
            $balance += (float) $current->amount;
        }

        if ($amount > $balance + 0.00001) {
            throw ValidationException::withMessages([
                'amount' => 'Saldo tidak mencukupi. Saldo tersedia Rp '.number_format($balance, 0, ',', '.').'.',
            ]);
        }
    }

    /**
     * Ambil nomor berikutnya di dalam DB transaction.
     *
     * lockForUpdate() dikerjakan pada query hitungan (bukan di file service
     * milik Anggota 1) agar dua request tidak mendapat nomor yang sama.
     * Perulangan menjaga nomor tetap unik jika ada transaksi yang dihapus
     * sehingga urutan harian memiliki celah.
     */
    private function nextTransactionNumber(string $type, CarbonImmutable $date): string
    {
        Transaction::query()
            ->where('type', $type)
            ->whereDate('transaction_date', $date->format('Y-m-d'))
            ->lockForUpdate()
            ->get(['id']);

        $number = TransactionNumberService::generate($type, $date);

        while (Transaction::query()->where('transaction_number', $number)->exists()) {
            $number = $this->incrementNumber($number);
        }

        return $number;
    }

    private function incrementNumber(string $number): string
    {
        return preg_replace_callback(
            '/(\d{4})$/',
            fn (array $matches): string => str_pad((string) ((int) $matches[1] + 1), 4, '0', STR_PAD_LEFT),
            $number,
        ) ?? $number;
    }

    /**
     * Simpan log perubahan transaksi.
     *
     * @param  array<string, mixed>|null  $oldData
     * @param  array<string, mixed>|null  $newData
     */
    private function writeLog(
        Transaction $transaction,
        User $user,
        string $action,
        ?array $oldData,
        ?array $newData,
        ?string $note = null,
    ): void {
        $transaction->logs()->create([
            'user_id' => $user->getKey(),
            'action' => $action,
            'old_data' => $oldData,
            'new_data' => $newData,
            'note' => $note,
        ]);
    }

    /**
     * Snapshot transaksi untuk transaction_logs.
     *
     * @return array<string, mixed>
     */
    private function snapshot(Transaction $transaction): array
    {
        return [
            'transaction_number' => $transaction->transaction_number,
            'type' => $transaction->type,
            'transaction_date' => $transaction->transaction_date?->format('Y-m-d'),
            'amount' => (string) $transaction->amount,
            'description' => $transaction->description,
            'category_id' => $transaction->category_id,
            'category_name' => $transaction->category?->name,
            'member_id' => $transaction->member_id,
            'member_name' => $transaction->member?->full_name,
            'activity_id' => $transaction->activity_id,
            'activity_name' => $transaction->activity?->name,
            'proof_path' => $transaction->proof_path,
            'status' => $transaction->status,
            'cancelled_at' => $transaction->cancelled_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function date(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfDay();
    }

    private function ensureSupportedType(string $type): void
    {
        if (! in_array($type, ['income', 'expense'], true)) {
            throw new \InvalidArgumentException('Jenis transaksi tidak valid.');
        }
    }
}
