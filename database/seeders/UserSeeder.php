<?php

namespace Database\Seeders;

use App\Enums\User\UserType;
use App\Models\HrisUser;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // * Superadmin
        HrisUser::factory()->create([
            'firstname' => 'Gagam',
            'lastname' => 'Boy',
            'username' => 'superadmin',
            'password' => 'superadmin',
            'role' => UserType::SuperAdmin,
            'user_position' => 'HRMO IV',
        ]);

        // * Admin
        HrisUser::factory()->create([
            'firstname' => 'Sofia',
            'lastname' => 'The First',
            'username' => 'admin',
            'password' => 'admin',
            'role' => UserType::Admin,
            'user_position' => 'HRMO I',
        ]);
    }
}
