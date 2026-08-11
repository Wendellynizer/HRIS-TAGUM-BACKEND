<?php

namespace Database\Seeders;

// use App\Models\User;

use App\Models\HrisUser;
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
        // User::factory(10)->create();

        HrisUser::factory()->create([
            'firstname' => 'Gagagam',
            'lastname' => 'Boy',
            'email' => 'boy@gmail.com',
            'password' => 'password',
            'designation' => 'ADMINISTRATOR',
        ]);
    }
}
