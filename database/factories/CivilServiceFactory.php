<?php

namespace Database\Factories;

use App\Models\CivilService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CivilService>
 */
class CivilServiceFactory extends Factory
{
    protected $model = CivilService::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'Codes' => fake()->numerify('#####'),
            'Descriptions' => fake()->jobTitle(),
        ];
    }
}
