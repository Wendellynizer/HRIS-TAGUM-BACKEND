<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('data/yregion.json');
        if (! file_exists($file)) {
            return;
        }

        $data = json_decode(file_get_contents($file), true);
        if (empty($data)) {
            return;
        }

        foreach (array_chunk($data, 100) as $chunk) {
            foreach ($chunk as $row) {
                DB::table('yregion')->updateOrInsert(['region_name' => $row['region_name']], $row);
            }
        }
    }
}
