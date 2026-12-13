<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pembayaran uang kas anggota yang terhubung ke transaksi pemasukan.
     *
     * Satu pembayaran selalu menghasilkan tepat satu transaksi income.
     * Pembayaran bertahap diperbolehkan; status periode dihitung dari
     * total pembayaran dibandingkan nominal cash_periods.
     */
    public function up(): void
    {
        Schema::create('cash_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->decimal('amount', 14, 2);
            $table->date('paid_at');
            $table->text('note')->nullable();
            $table->foreignId('transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['period_year', 'period_month']);
            $table->index('member_id');
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_payments');
    }
};
