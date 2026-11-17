<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Services\TransactionNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 *
 * FK (category_id, member_id, activity_id, user_id) disediakan oleh pemanggil.
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['income', 'expense']);
        $date = CarbonImmutable::instance(fake()->dateTimeBetween('-6 months', 'now'));

        return [
            'transaction_number' => TransactionNumberService::generate($type, $date),
            'type' => $type,
            'transaction_date' => $date->format('Y-m-d'),
            'amount' => $type === 'income'
                ? fake()->numberBetween(50, 2000) * 1000
                : fake()->numberBetween(25, 500) * 1000,
            'description' => fake()->sentence(),
            'status' => 'active',
        ];
    }

    /**
     * State: pemasukan.
     */
    public function income(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'income',
            'amount' => fake()->numberBetween(50, 2000) * 1000,
        ]);
    }

    /**
     * State: pengeluaran.
     */
    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'expense',
            'amount' => fake()->numberBetween(25, 500) * 1000,
        ]);
    }

    /**
     * State: transaksi dibatalkan (tidak masuk perhitungan saldo).
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);
    }
}
