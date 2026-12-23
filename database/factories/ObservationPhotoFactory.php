<?php

namespace Database\Factories;

use App\Models\Observation;
use App\Models\ObservationPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ObservationPhoto>
 */
class ObservationPhotoFactory extends Factory
{
    protected $model = ObservationPhoto::class;

    public function definition(): array
    {
        return [
            'observation_id' => Observation::factory(),
            'file_path' => 'observations/' . fake()->lexify('??????????') . '.jpg',
            'is_primary' => true,
        ];
    }
}
