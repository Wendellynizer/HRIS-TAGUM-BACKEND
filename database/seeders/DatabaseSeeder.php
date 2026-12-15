<?php

namespace Database\Seeders;

use App\Models\PersonalInfo;
use Dom\Document;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // TODO: Remove other seeders in production

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SalaryScheduleSeeder::class,
            DocumentCategorySeeder::class,
        ]);

        PersonalInfo::factory()->count(50)->withRelations()->create();

        $this->call(PDSUpdateSeeder::class);
        $this->call(ServiceSeeder::class);
    }
}
