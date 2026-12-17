<?php

namespace Database\Factories;

use App\Models\Species;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Species>
 */
class SpeciesFactory extends Factory
{
    protected $model = Species::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scientific_name' => fake()->unique()->words(2, true),
            'common_name' => fake()->words(2, true),
            'category' => fake()->randomElement(['mamalia', 'burung', 'reptil', 'amfibi']),
            'description' => fake()->sentence(),
        ];
    }
}
