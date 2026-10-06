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
            'control_no' => '000000',
            'firstname' => 'HRIS',
            'lastname' => 'Superadmin',
            'username' => 'superadmin',
            'password' => 'superadmin',
            'role' => UserType::SuperAdmin,
            'user_position' => 'System Administrator',
        ]);

        // * Admin
        // HrisUser::factory()->create([
        //     'control_no' => 'ADMIN-0001',
        //     'username' => 'admin',
        //     'password' => 'admin',
        //     'role' => UserType::Admin,
        //     'user_position' => 'HRMO I',
        // ]);
    }
}
