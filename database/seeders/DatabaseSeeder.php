<?php

namespace Database\Seeders;

// use App\Models\User;

use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        PersonalInfo::factory()->count(50)->withRelations()->create();

        HrisUser::factory()->create([
            'firstname' => 'Gagagam',
            'lastname' => 'Boy',
            'email' => 'boy@gmail.com',
            'password' => 'password',
            'designation' => 'ADMINISTRATOR',
        ]);
    }
}
