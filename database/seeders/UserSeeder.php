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
        // * Superadmin (Not an employee, just a user account)
        HrisUser::factory()->create([
            'control_no' => '',
            'firstname' => 'HRIS',
            'lastname' => 'Superadmin',
            'username' => config('SUPERADMIN_USERNAME'),
            'password' => config('SUPERADMIN_PASSWORD'),
            'role' => UserType::SuperAdmin,
            'user_position' => 'System Administrator',
        ]);
    }
}
