<?php

namespace Database\Factories;

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HrisUser>
 */
class HrisUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // 'control_no' => fake()->unique()->numerify('######'),
            'firstname' => fake()->firstName(),
            'lastname' => fake()->lastName(),
            'username' => fake()->unique()->userName(),
            'password' => 'password123',
            'role' => UserType::Admin,
            'status' => UserStatus::Active,
            'user_position' => 'Staff',
        ];
    }
}
