<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('data/yprovince.json');
        if (! file_exists($file)) {
            return;
        }

        $data = json_decode(file_get_contents($file), true);
        if (empty($data)) {
            return;
        }

        foreach (array_chunk($data, 100) as $chunk) {
            foreach ($chunk as $row) {
                DB::table('yprovince')->updateOrInsert(
                    ['province_name' => $row['province_name'], 'region_id' => $row['region_id']],
                    $row
                );
            }
        }
    }
}
