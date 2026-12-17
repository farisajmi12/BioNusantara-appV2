<?php

namespace Database\Factories;

use App\Models\ExpertApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpertApplication>
 */
class ExpertApplicationFactory extends Factory
{
    protected $model = ExpertApplication::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'institution' => fake()->company(),
            'credential_path' => 'credentials/'.fake()->uuid().'.pdf',
            'bio' => fake()->paragraph(),
            'status' => 'pending',
            'rejection_reason' => null,
            'reviewed_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => 'approved',
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => 'rejected',
            'rejection_reason' => 'Kredensial tidak dapat diverifikasi.',
            'reviewed_at' => now(),
        ]);
    }
}
