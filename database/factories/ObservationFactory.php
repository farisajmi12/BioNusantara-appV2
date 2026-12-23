<?php

namespace Database\Factories;

use App\Models\Observation;
use App\Models\Species;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Observation>
 */
class ObservationFactory extends Factory
{
    protected $model = Observation::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(['role_id' => 3]),
            'species_id' => Species::factory(),
            'category' => fake()->randomElement(['mamalia', 'burung', 'reptil', 'amfibi']),
            'species_name_ai' => fake()->words(2, true),
            'latitude' => fake()->latitude(-11, 6),
            'longitude' => fake()->longitude(95, 141),
            'ai_confidence' => fake()->randomFloat(2, 50, 99),
            'status' => 'pending',
            'notes' => fake()->sentence(),
            'observation_date' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'verified',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
        ]);
    }
}
