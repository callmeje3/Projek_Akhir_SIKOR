<?php

namespace Database\Factories;

use App\Models\ActivityDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ActivityDocument>
 */
class ActivityDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['photo', 'photo', 'document']);

        return [
            'type' => $type,
            'title' => ($type === 'photo' ? 'Foto ' : 'Dokumen ').fake()->words(2, true),
            'file_path' => 'activities/'.Str::uuid().'.'.($type === 'photo' ? 'jpg' : 'pdf'),
            'file_size' => fake()->numberBetween(100_000, 2_000_000),
        ];
    }

    /**
     * State: foto kegiatan.
     */
    public function photo(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'photo',
            'file_path' => 'activities/'.Str::uuid().'.jpg',
        ]);
    }
}
