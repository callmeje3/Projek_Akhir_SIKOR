<?php

namespace Database\Factories;

use App\Models\CashPayment;
use App\Models\Category;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashPayment>
 */
class CashPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = CarbonImmutable::now();

        return [
            'member_id' => Member::factory(),
            'period_year' => (int) $date->format('Y'),
            'period_month' => (int) $date->format('n'),
            'amount' => 50000,
            'paid_at' => $date->format('Y-m-d'),
            'note' => null,
            'user_id' => User::factory(),
            'transaction_id' => function (array $attributes) use ($date): int {
                // user_id sengaja didefinisikan sebelum transaction_id agar
                // atribut ini sudah berisi ID saat closure dievaluasi.
                $category = Category::query()->firstOrCreate(
                    ['name' => 'Iuran Anggota', 'type' => 'income'],
                    ['description' => 'Iuran rutin bulanan anggota organisasi', 'is_active' => true],
                );

                return Transaction::query()->create([
                    'transaction_number' => 'TRX-IN-'.$date->format('Ymd').'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
                    'type' => 'income',
                    'transaction_date' => $attributes['paid_at'],
                    'amount' => $attributes['amount'],
                    'description' => 'Uang kas - '.($attributes['period_month'] ?? '').'/'.($attributes['period_year'] ?? ''),
                    'status' => 'active',
                    'category_id' => $category->getKey(),
                    'member_id' => $attributes['member_id'],
                    'user_id' => $attributes['user_id'],
                ])->getKey();
            },
        ];
    }
}
