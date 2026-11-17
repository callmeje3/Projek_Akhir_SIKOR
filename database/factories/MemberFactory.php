<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Jabatan yang realistis untuk organisasi mahasiswa.
     */
    private const POSITIONS = ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Koordinator Bidang', 'Anggota'];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'nim' => fake()->unique()->numerify('21########'),
            'phone' => fake()->numerify('08##########'),
            'position' => fake()->randomElement(self::POSITIONS),
            'join_date' => fake()->dateTimeBetween('-2 years', '-1 week')->format('Y-m-d'),
            'status' => fake()->randomElement(['active', 'active', 'active', 'inactive']),
        ];
    }

    /**
     * State: anggota aktif.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }
}
