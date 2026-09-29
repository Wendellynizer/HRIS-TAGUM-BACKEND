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
