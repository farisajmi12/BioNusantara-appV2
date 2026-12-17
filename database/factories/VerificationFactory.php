<?php

namespace Database\Factories;

use App\Models\Observation;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Verification>
 */
class VerificationFactory extends Factory
{
    protected $model = Verification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'observation_id' => Observation::factory(),
            'expert_id' => User::factory(),
            'is_valid' => true,
            'notes' => fake()->sentence(),
        ];
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'is_valid' => false,
            'notes' => 'Foto tidak jelas, tidak dapat diverifikasi.',
        ]);
    }
}
