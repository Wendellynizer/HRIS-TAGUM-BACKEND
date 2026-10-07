<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Designation;
use App\Models\Division;
use App\Models\Office;
use App\Models\PersonalInfo;
use App\Models\Section;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $personals = PersonalInfo::select('ControlNo')->get();

        if ($personals->isEmpty()) {
            return;
        }
        $offices = Office::get(['Codes', 'Descriptions'])->toArray();
        $designations = [];
        try {
            $designations = Designation::get(['Codes', 'Descriptions'])->toArray();
        } catch (\Throwable $e) {
        }

        $branches = Branch::get(['Codes', 'Descriptions'])->toArray();

        $divisions = [];
        try {
            $divisions = Division::get(['Codes', 'Descriptions'])->toArray();
        } catch (\Throwable $e) {
        }

        $sections = [];
        try {
            $sections = Section::get(['Codes', 'Descriptions'])->toArray();
        } catch (\Throwable $e) {
        }

        $statuses = DB::table('xService')->whereNotNull('Status')->distinct()->pluck('Status')->toArray() ?: ['PERMANENT', 'CASUAL', 'CONTRACTUAL'];

        $rateDay = fake()->randomFloat(2, 500, 1000);

        $services = [];

        foreach ($personals as $person) {
            $office = !empty($offices) ? $offices[array_rand($offices)] : ['Codes' => '', 'Descriptions' => fake()->company()];
            $designation = !empty($designations) ? $designations[array_rand($designations)] : ['Codes' => '', 'Descriptions' => fake()->jobTitle()];
            $branch = !empty($branches) ? $branches[array_rand($branches)] : ['Codes' => '', 'Descriptions' => fake()->word()];
            $division = !empty($divisions) ? $divisions[array_rand($divisions)] : ['Codes' => '', 'Descriptions' => fake()->word()];
            $section = !empty($sections) ? $sections[array_rand($sections)] : ['Codes' => '', 'Descriptions' => fake()->word()];

            $services[] = [
                'ControlNo'   => $person->ControlNo,
                'FromDate'    => fake()->date('Y-m-d', '-5 years'),
                'ToDate'      => now()->addYear()->format('Y-m-d'),
                'DesigCode'   => $designation['Codes'],
                'Designation' => $designation['Descriptions'],
                'StatCode'    => '',
                'Status'      => !empty($statuses) ? $statuses[array_rand($statuses)] : fake()->randomElement(['PERMANENT', 'CASUAL', 'CONTRACTUAL']),
                'OffCode'     => $office['Codes'],
                'Office'      => $office['Descriptions'],
                'BranCode'    => $branch['Codes'],
                'Branch'      => $branch['Descriptions'],
                'LVRemarks'   => '',
                'RateDay'     => $rateDay,
                'RateMon'     => $rateDay * 22,
                'RateYear'    => $rateDay * 264,
                'SepDate'     => null,
                'SepCause'    => '',
                'AppCode'     => 1,
                'DivCode'     => $division['Codes'],
                'Divisions'   => $division['Descriptions'],
                'SecCode'     => $section['Codes'],
                'Sections'    => $section['Descriptions'],
                'PlantCode'   => '',
                'Renew'       => '',
                'Grades'      => '',
                'Steps'       => '',
                'Charges'     => '',
            ];
        }
        DB::table('xService')->delete();
        foreach (array_chunk($services, 500) as $chunk) {
            DB::table('xService')->insert($chunk);
        }
    }
}
