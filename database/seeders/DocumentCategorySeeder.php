<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'key_name' => 'pds',
                'name' => 'Personal Data Sheet',
                'is_active' => true,
            ],
            [
                'key_name' => 'appointment',
                'name' => 'Appointment',
                'is_active' => true,
            ],
            [
                'key_name' => 'service_record',
                'name' => 'Service Record',
                'is_active' => true,
            ],
            [
                'key_name' => 'misc',
                'name' => 'Miscellaneous',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            DocumentCategory::firstOrCreate(
                ['key_name' => $category['key_name']],
                $category,
            );
        }
    }
}
