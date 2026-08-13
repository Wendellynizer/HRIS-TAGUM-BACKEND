<?php

namespace Database\Factories;

use Illuminate\Support\Str;
use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Models\PersonalInfo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonalInfo>
 */
class PersonalInfoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ControlNo' => $this->faker->unique()->randomNumber(6),
            'Surname' => $this->faker->lastName(),
            'FirstName' => $this->faker->firstName(),
            'MiddleName' => $this->faker->lastName(),
            'Sex' => $this->faker->randomElement(Gender::cases())->value,
            'CivilStatus' => $this->faker->randomElement(CivilStatus::cases())->value,
            'MaidenName' => $this->faker->randomElement([$this->faker->lastName(), null]),
            'SpouseName' => $this->faker->randomElement([$this->faker->name(), null]),
            'Occupation' => Str::limit(fake()->jobTitle(), 50, ''),
            'Citizenship' => 'FILIPINO',
            'Religion' => 'ROMAN CATHOLIC',
            'BirthDate' => $this->faker->date(),
            'BirthPlace' => $this->faker->city(),
            'Heights' => $this->faker->randomFloat(2, 1.5, 2.0),
            'Weights' => $this->faker->randomFloat(2, 50, 100),
            'BloodType' => $this->faker->randomElement(['A', 'B', 'AB', 'O']),
            'Address' => $this->faker->address(),
            'TelNo' => $this->faker->phoneNumber(),
            'FatherName' => $this->faker->name('male'),
            'FatherBirth' => $this->faker->date(),
            'MotherName' => $this->faker->name('female'),
            'MotherBirth' => $this->faker->date(),
            'Skills' => $this->faker->words(3, true),
            'Qualifications' => $this->faker->words(3, true),
            'Q1' => $q1 = $this->faker->randomElement(['YES', 'NO']),
            'R1' => $q1 === 'YES' ? $this->faker->words(3, true) : null,

            'Q11' => $q11 = $this->faker->randomElement(['YES', 'NO']),
            'R11' => $q11 === 'YES' ? $this->faker->words(3, true) : null,

            'Q2' => $q2 = $this->faker->randomElement(['YES', 'NO']),
            'R2' => $q2 === 'YES' ? $this->faker->words(3, true) : null,

            'Q22' => $q22 = $this->faker->randomElement(['YES', 'NO']),

            'Q3' => $q3 = $this->faker->randomElement(['YES', 'NO']),
            'R3' => $q3 === 'YES' ? $this->faker->words(3, true) : null,

            'Q4' => $q4 = $this->faker->randomElement(['YES', 'NO']),
            'R4' => $q4 === 'YES' ? $this->faker->words(3, true) : null,

            'Q5' => $q5 = $this->faker->randomElement(['YES', 'NO']),
            'R5' => $q5 === 'YES' ? $this->faker->words(3, true) : null,

            'Q6' => $q6 = $this->faker->randomElement(['YES', 'NO']),
            'R6' => $q6 === 'YES' ? $this->faker->words(3, true) : null,

            'Q7' => $q7 = $this->faker->randomElement(['YES', 'NO']),
            'R7' => $q7 === 'YES' ? $this->faker->words(3, true) : null,
            'Tax' => $this->faker->randomFloat(2, 0, 10000),
            'IssuedAt' => $this->faker->date(),
            'IssuedOn' => $this->faker->date(),
        ];
    }
}
