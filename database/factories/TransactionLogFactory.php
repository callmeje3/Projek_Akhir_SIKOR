<?php

namespace Database\Factories;

use App\Models\TransactionLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransactionLog>
 */
class TransactionLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $action = fake()->randomElement(['created', 'updated', 'cancelled']);

        return [
            'action' => $action,
            'old_data' => $action === 'created' ? null : [
                'amount' => fake()->numberBetween(25, 500) * 1000,
                'description' => fake()->sentence(),
            ],
            'new_data' => [
                'amount' => fake()->numberBetween(25, 500) * 1000,
                'description' => fake()->sentence(),
            ],
            'note' => $action === 'cancelled' ? 'Dibatalkan karena salah input' : null,
        ];
    }
}
