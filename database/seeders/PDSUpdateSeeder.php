<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\CivilServiceUpdate;
use App\Models\PDSUpdate\EducationUpdate;
use App\Models\PDSUpdate\NonAcademicUpdate;
use App\Models\PDSUpdate\OrganizationUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PDSUpdate\PicUpdate;
use App\Models\PDSUpdate\ReferenceUpdate;
use App\Models\PDSUpdate\SkillUpdate;
use App\Models\PDSUpdate\TrainingUpdate;
use App\Models\PDSUpdate\VoluntaryUpdate;
use App\Models\PDSUpdate\WorkExperienceUpdate;
use App\Models\PersonalInfo;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PDSUpdateSeeder extends Seeder
{
    private const FIELD_LABELS = [
        'Rstreet' => 'Residential Street',
        'Rbarangay' => 'Residential Barangay',
        'Rcity' => 'Residential City',
        'Rprovince' => 'Residential Province',
        'Rregion' => 'Residential Region',
        'Rzip' => 'Residential Zip Code',
        'Pregion' => 'Permanent Region',
        'Pstreet' => 'Permanent Street',
        'Pbarangay' => 'Permanent Barangay',
        'Pcity' => 'Permanent City',
        'Pprovince' => 'Permanent Province',
        'Pzip' => 'Permanent Zip Code',
        'gender' => 'Gender',
        'Heights' => 'Height',
        'EmailAdd' => 'Email Address',
        'CellphoneNo' => 'Cellphone Number',
        'FatherName' => 'Father Surname',
        'FatherFirstname' => 'Father Firstname',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Factory::create();
        $employees = PersonalInfo::take(20)->get();

        $civilServices = DB::table('yCivilService')->get();
        $educations = DB::table('yEducation')->get();

        $sessionId = 1;

        foreach ($employees as $employee) {
            $controlNo = $employee->ControlNo;

            // 1. PersonalInfoUpdate
            $randomCol = $faker->randomElement(array_keys(self::FIELD_LABELS));
            PersonalInfoUpdate::create([
                'ControlNo' => $controlNo,
                'sessionId' => $sessionId++,
                'type' => 'Edit',
                'col' => $randomCol,
                'label' => self::FIELD_LABELS[$randomCol],
                'Dto' => $faker->word,
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 2. ChildUpdate
            ChildUpdate::create([
                'img' => '',
                'Controlno' => $controlNo,
                'ChildName' => $faker->name,
                'Birthdate' => $faker->date(),
                'type' => 'ADD',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 3. CivilServiceUpdate
            if ($civilServices->isNotEmpty()) {
                $randomCS = $civilServices->random();
                CivilServiceUpdate::create([
                    'img' => '',
                    'ControlNo' => $controlNo,
                    'Codes' => $randomCS->Codes,
                    'CivilServe' => $randomCS->Descriptions,
                    'Dates' => $faker->date(),
                    'Rates' => 85.5,
                    'Place' => $faker->city,
                    'Lnumber' => $faker->ean8,
                    'Ldate' => $faker->date(),
                    'status' => ApprovalStatus::Pending->value,
                    'RequestDate' => now(),
                    'remarks' => '',
                ]);
            }

            // 4. EducationUpdate
            if ($educations->isNotEmpty()) {
                $randomEd = $educations->random();
                EducationUpdate::create([
                    'img' => '',
                    'ControlNo' => $controlNo,
                    'codes' => $randomEd->Codes,
                    'Education' => 'College',
                    'School' => $faker->company.' University',
                    'Degree' => $randomEd->Descriptions,
                    'From' => '2010',
                    'To' => '2014',
                    'Graduated' => 'Y',
                    'status' => ApprovalStatus::Pending->value,
                    'RequestDate' => now(),
                    'remarks' => '',
                ]);
            }

            // 5. NonAcademicUpdate
            NonAcademicUpdate::create([
                'Img' => '',
                'Controlno' => $controlNo,
                'NonAcademic' => 'Leadership Award',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 6. OrganizationUpdate
            OrganizationUpdate::create([
                'Img' => '',
                'Controlno' => $controlNo,
                'Organization' => 'Red Cross',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 7. PicUpdate
            PicUpdate::create([
                'controlno' => $controlNo,
                'img' => 'avatar.jpg',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 8. ReferenceUpdate
            ReferenceUpdate::create([
                'img' => '',
                'Controlno' => $controlNo,
                'Name' => $faker->name,
                'Address' => $faker->address,
                'Telno' => $faker->numerify('(0##) ###-####'),
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 9. SkillUpdate
            SkillUpdate::create([
                'Img' => '',
                'Controlno' => $controlNo,
                'skill' => 'Programming',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 10. TrainingUpdate
            TrainingUpdate::create([
                'img' => '',
                'Controlno' => $controlNo,
                'Training' => 'Laravel Advanced',
                'Dates' => $faker->date(),
                'NumHours' => 40,
                'Conductor' => 'DICT',
                'Datefrom' => $faker->date(),
                'Dateto' => $faker->date(),
                'type' => 'Managerial',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 11. VoluntaryUpdate
            VoluntaryUpdate::create([
                'Img' => '',
                'controlno' => $controlNo,
                'Orgname' => 'Habitat for Humanity',
                'Datefrom' => $faker->date(),
                'Dateto' => $faker->date(),
                'Nohours' => 100,
                'Orgposition' => 'Volunteer',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);

            // 12. WorkExperienceUpdate
            WorkExperienceUpdate::create([
                'img' => '',
                'controlno' => $controlNo,
                'Wfrom' => $faker->date(),
                'Wto' => $faker->date(),
                'Wposition' => 'Software Engineer',
                'Wcompany' => $faker->company,
                'Wsalary' => 50000,
                'wstatus' => 'Permanent',
                'Wgov' => 'N',
                'status' => ApprovalStatus::Pending->value,
                'RequestDate' => now(),
                'remarks' => '',
            ]);
        }
    }
}
