<?php

namespace Database\Seeders;

use App\Models\PersonalInfo;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PersonalInfoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PersonalInfo::factory()->withRelations()->count(10)->create();
    }
}
