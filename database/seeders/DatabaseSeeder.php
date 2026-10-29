<?php

namespace Database\Seeders;

// use App\Models\User;

use App\Models\PersonalInfo;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // ! REMOVE OTHER SEEDERS IN PRODUCTION!!!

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
            SalaryScheduleSeeder::class,
        ]);

        PersonalInfo::factory()->count(50)->withRelations()->create();

        $this->call(PDSUpdateSeeder::class);

        $this->call(ServiceSeeder::class);
    }
}
