<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('data/ybarangay.json');
        if (! file_exists($file)) {
            return;
        }

        $data = json_decode(file_get_contents($file), true);
        if (empty($data)) {
            return;
        }

        DB::table('ybarangay')->truncate();

        foreach (array_chunk($data, 500) as $chunk) {
            DB::table('ybarangay')->insert($chunk);
        }
    }
}
