<?php

namespace Database\Factories;

use App\Models\Salary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Salary>
 */
class SalaryFactory extends Factory
{
    protected $model = Salary::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'Grade' => (string) fake()->numberBetween(1, 33),
            'Step' => fake()->numberBetween(1, 8),
            'Rate' => fake()->randomFloat(2, 10000, 200000),
        ];
    }
}
