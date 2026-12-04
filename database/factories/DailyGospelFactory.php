<?php

namespace Database\Factories;

use App\Models\DailyGospel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyGospel>
 */
class DailyGospelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => now()->subMinutes(fake()->numberBetween(0, 400_000))->toDateString(),
            'liturgical_title' => 'Tiempo Ordinario',
            'reference' => 'Evangelio según San Mateo 9,27-31.',
            'gospel_text' => fake()->paragraphs(2, true),
            'source' => 'evangelizo.org',
            'fetched_at' => now(),
        ];
    }
}
