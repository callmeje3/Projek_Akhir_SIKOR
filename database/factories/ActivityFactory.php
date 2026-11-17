<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Services\TransactionNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Lokasi yang realistis untuk kegiatan organisasi mahasiswa.
     */
    private const LOCATIONS = [
        'Aula Kampus', 'Gedung Serba Guna', 'Ruang Rapat Himpunan',
        'Lapangan Kampus', 'Perpustakaan Pusat', 'Kampus Utama',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $scenario = fake()->randomElement(['past', 'past', 'past', 'future', 'ongoing']);

        $startDate = match ($scenario) {
            'past' => CarbonImmutable::instance(fake()->dateTimeBetween('-6 months', '-7 days')),
            'future' => CarbonImmutable::instance(fake()->dateTimeBetween('+1 day', '+1 month')),
            'ongoing' => CarbonImmutable::now()->subDays(fake()->numberBetween(1, 2)),
        };

        $status = match ($scenario) {
            'past' => 'completed',
            'future' => 'planned',
            'ongoing' => 'ongoing',
        };

        $endDate = $startDate->addDays(fake()->numberBetween(0, 2));

        return [
            'name' => fake()->randomElement(['Seminar', 'Workshop', 'Pelatihan', 'Bakti Sosial', 'Konseling', 'Rapat Kerja']).' '.fake()->words(2, true),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'description' => fake()->paragraph(),
            'location' => fake()->randomElement(self::LOCATIONS),
            'status' => $status,
        ];
    }

    /**
     * State: kegiatan yang sudah selesai.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }
}
