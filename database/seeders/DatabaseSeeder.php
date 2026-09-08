<?php

namespace Database\Seeders;

// use App\Models\User;

use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // ! REMOVE ALL SEEDERS IN PRODUCTION!!!

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            BranchSeeder::class,
            BarangaySeeder::class,
            CivilServiceSeeder::class,
            EducationSeeder::class,
            MunicipalitySeeder::class,
            OfficeSeeder::class,
            ProvinceSeeder::class,
            RegionSeeder::class,
            SalarySeeder::class,
        ]);

        PersonalInfo::factory()->count(50)->withRelations()->create();

        // HrisUser::factory()->create([
        //     'firstname' => 'Gagam',
        //     'lastname' => 'Boy',
        //     'username' => 'admin',
        //     'password' => 'admin',
        //     'role' => UserType::SuperAdmin,
        // ]);
    }
}
