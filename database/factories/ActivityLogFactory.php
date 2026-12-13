<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $action = fake()->randomElement(['login', 'created', 'updated', 'cancelled', 'deleted']);

        return [
            'action' => $action,
            'module' => match ($action) {
                'login' => 'auth',
                default => fake()->randomElement(['transaction', 'member', 'category', 'activity']),
            },
            'description' => fake()->sentence(),
            'ip_address' => fake()->ipv4(),
        ];
    }
}
