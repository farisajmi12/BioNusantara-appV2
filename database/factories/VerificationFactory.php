<?php

namespace Database\Factories;

use App\Models\Observation;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Verification>
 */
class VerificationFactory extends Factory
{
    protected $model = Verification::class;

    public function definition(): array
    {
        return [
            'observation_id' => Observation::factory(),
            'expert_id' => User::factory(['role_id' => 2]),
            'is_valid' => true,
            'notes' => fake()->sentence(),
        ];
    }
}
