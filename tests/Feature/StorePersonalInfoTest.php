<?php

namespace Tests\Feature\PersonalInfo;

use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StorePersonalInfoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_creates_a_personal_data_sheet(): void
    {
        $data = [
            'surname' => 'Test',
            'firstname' => 'John',
            'middlename' => 'Demo',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1995-01-15',

            'children' => [
                [
                    'child_name' => 'Child One',
                    'birthdate' => '2020-01-01',
                ],
                [
                    'child_name' => 'Child Two',
                    'birthdate' => '2022-01-01',
                ],
            ],

            'education' => [
                [
                    'school' => 'Test University',
                    'degree' => 'Bachelor of Science',
                    'date_attended' => '2013-2017',
                ],
            ],

            'experience' => [
                [
                    'date_from' => '2020-01-01',
                    'date_to' => '2022-12-31',
                    'position' => 'Developer',
                    'company' => 'Test Company',
                ],
            ],

            'skills_list' => [
                [
                    'skill_name' => 'PHP',
                ],
                [
                    'skill_name' => 'Laravel',
                ],
            ],

            // Intentionally empty
            'organization' => [],
            'trainings' => [],
            'references' => [],
            'ngo' => [],
            'non_academic' => [],
            'civil_service' => [],
        ];

        $personalInfo = app(PersonalInfoService::class)->create($data);

        $this->assertInstanceOf(PersonalInfo::class, $personalInfo);
        $this->assertNotEmpty($personalInfo->ControlNo);

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $personalInfo->ControlNo,
            'Surname' => 'Test',
            'Firstname' => 'John',
        ]);

        $this->assertDatabaseHas('xChildren', [
            'ControlNo' => $personalInfo->ControlNo,
            'ChildName' => 'Child One',
        ]);
        $this->assertDatabaseHas('xChildren', [
            'ControlNo' => $personalInfo->ControlNo,
            'ChildName' => 'Child Two',
        ]);
        $this->assertDatabaseHas('xEducation', [
            'ControlNo' => $personalInfo->ControlNo,
            'School' => 'Test University',
        ]);
        $this->assertDatabaseHas('xExperience', [
            'ControlNo' => $personalInfo->ControlNo,
            'WCompany' => 'Test Company',
        ]);
        $this->assertDatabaseHas('xSkills', [
            'ControlNo' => $personalInfo->ControlNo,
            'Skills' => 'PHP',
        ]);
        $this->assertDatabaseHas('xSkills', [
            'ControlNo' => $personalInfo->ControlNo,
            'Skills' => 'Laravel',
        ]);

        // Verify next creation increments ControlNo
        $secondPersonalInfo = app(PersonalInfoService::class)->create($data);
        $this->assertNotSame($personalInfo->ControlNo, $secondPersonalInfo->ControlNo);
    }
}
