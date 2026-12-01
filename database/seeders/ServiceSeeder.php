<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Designation;
use App\Models\Division;
use App\Models\Office;
use App\Models\PersonalInfo;
use App\Models\SalarySchedule;
use App\Models\Section;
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

        $generalStatuses = ['PERMANENT', 'CASUAL', 'HONORARIUM', 'CONTRACTUAL'];
        $specialStatuses = [
            'ELECTIVE',
            'ELECTIVE',
            'CO-TERMINOUS',
            'CO-TERMINOUS',
            'APPOINTED',
            'APPOINTED',
        ];

        $salarySchedules = (new SalarySchedule)->getCurrentSalaraySchedule();
        if ($salarySchedules->isEmpty()) {
            $salarySchedules = SalarySchedule::orderByDesc('EffectivityDate')->orderByDesc('Tranche')->get();
        }

        $regularSchedules = $salarySchedules
            ->filter(fn($item) => $item->Status === 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY' || str_contains($item->Status, 'REGULAR'))
            ->values()
            ->toArray();

        $defaultRateDay = fake()->randomFloat(2, 500, 1000);

        $services = [];
        $specialIndex = 0;

        foreach ($personals as $person) {
            $office = ! empty($offices) ? $offices[array_rand($offices)] : ['Codes' => '', 'Descriptions' => fake()->company()];
            $designation = ! empty($designations) ? $designations[array_rand($designations)] : ['Codes' => '', 'Descriptions' => fake()->jobTitle()];
            $branch = ! empty($branches) ? $branches[array_rand($branches)] : ['Codes' => '', 'Descriptions' => fake()->word()];
            $division = ! empty($divisions) ? $divisions[array_rand($divisions)] : ['Codes' => '', 'Descriptions' => fake()->word()];
            $section = ! empty($sections) ? $sections[array_rand($sections)] : ['Codes' => '', 'Descriptions' => fake()->word()];

            if ($specialIndex < count($specialStatuses)) {
                $status = $specialStatuses[$specialIndex++];
            } else {
                $status = fake()->randomElement($generalStatuses);
            }

            $isRegularGroup = in_array($status, ['REGULAR', 'PERMANENT', 'ELECTIVE', 'CO-TERMINOUS', 'APPOINTED', 'TEMPORARY'], true);

            $grades = '';
            $steps = '';
            if ($isRegularGroup && ! empty($regularSchedules)) {
                $schedule = $regularSchedules[array_rand($regularSchedules)];
                $grades = (string) $schedule['Grade'];
                $steps = (string) $schedule['Steps'];
                $rateMon = (float) $schedule['Salary'];
                $rateYear = round($rateMon * 12, 2);
                $rateDay = round(($rateMon * 12) / 261, 2);
            } else {
                $rateDay = $defaultRateDay;
                $rateMon = round($rateDay * 22, 2);
                $rateYear = round($rateDay * 264, 2);
            }

            $services[] = [
                'ControlNo' => $person->ControlNo,
                'FromDate' => fake()->date('Y-m-d', '-5 years'),
                'ToDate' => now()->addYear()->format('Y-m-d'),
                'DesigCode' => $designation['Codes'],
                'Designation' => $designation['Descriptions'],
                'StatCode' => '',
                'Status' => $status,
                'OffCode' => $office['Codes'],
                'Office' => $office['Descriptions'],
                'BranCode' => $branch['Codes'],
                'Branch' => $branch['Descriptions'],
                'LVRemarks' => '',
                'RateDay' => $rateDay,
                'RateMon' => $rateMon,
                'RateYear' => $rateYear,
                'SepDate' => null,
                'SepCause' => '',
                'AppCode' => 1,
                'DivCode' => $division['Codes'],
                'Divisions' => $division['Descriptions'],
                'SecCode' => $section['Codes'],
                'Sections' => $section['Descriptions'],
                'PlantCode' => '',
                'Renew' => '',
                'Grades' => $grades,
                'Steps' => $steps,
                'Charges' => '',
            ];
        }

        DB::table('xService')->delete();
        foreach (array_chunk($services, 500) as $chunk) {
            DB::table('xService')->insert($chunk);
        }
    }
}
