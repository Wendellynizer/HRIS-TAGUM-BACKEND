<?php

namespace Tests\Feature\PersonalInfo;

use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorePersonalInfoTest extends TestCase
{
    use RefreshDatabase;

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

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $personalInfo->ControlNo,
            'Surname' => 'Test',
            'Firstname' => 'John',
        ]);

        $this->assertDatabaseCount('xChildren', 2);
        $this->assertDatabaseCount('xEducation', 1);
        $this->assertDatabaseCount('xExperience', 1);
        $this->assertDatabaseCount('xSkills', 2);

        $this->assertDatabaseCount('xOrganization', 0);
        $this->assertDatabaseCount('xTrainings', 0);
        $this->assertDatabaseCount('xReference', 0);
        $this->assertDatabaseCount('xNGO', 0);
        $this->assertDatabaseCount('xNonAcademic', 0);
        $this->assertDatabaseCount('xCivilService', 0);
    }
}
