<?php

namespace Database\Factories;

use App\Models\CashPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashPeriod>
 */
class CashPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => (int) now()->format('Y'),
            'month' => (int) now()->format('n'),
            'amount' => 50000,
        ];
    }

    /**
     * State: periode tertentu.
     */
    public function forPeriod(int $year, int $month): static
    {
        return $this->state(fn (array $attributes): array => [
            'year' => $year,
            'month' => $month,
        ]);
    }
}
