<?php

namespace Database\Factories;

use App\Models\ExpertApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExpertApplication>
 */
class ExpertApplicationFactory extends Factory
{
    protected $model = ExpertApplication::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(['role_id' => 3]),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'institution' => fake()->company(),
            'credential_path' => 'credentials/' . fake()->lexify('????????') . '.pdf',
            'bio' => fake()->paragraph(),
            'status' => 'pending',
            'rejection_reason' => null,
            'reviewed_at' => null,
        ];
    }
}
