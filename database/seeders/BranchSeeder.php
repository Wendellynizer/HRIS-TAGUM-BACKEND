<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('data/yBranch.json');
        if (! file_exists($file)) {
            return;
        }

        $data = json_decode(file_get_contents($file), true);
        if (empty($data)) {
            return;
        }

        foreach (array_chunk($data, 100) as $chunk) {
            foreach ($chunk as $row) {
                DB::table('yBranch')->updateOrInsert(['Codes' => $row['Codes']], $row);
            }
        }
    }
}
