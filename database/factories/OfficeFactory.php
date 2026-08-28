<?php

namespace Database\Factories;

use App\Models\Office;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<YOffice>
 */
class OfficeFactory extends Factory
{
    protected $model = Office::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'Codes' => fake()->numerify('#####'),
            'Descriptions' => fake()->company(),
            'Abbr' => fake()->lexify('???'),
            'NCode' => fake()->numerify('###'),
            'Active' => true,
        ];
    }
}
