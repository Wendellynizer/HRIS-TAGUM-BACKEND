<?php

namespace Tests\Feature\PersonalInfo;

use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UpdatePersonalInfoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_updates_personal_info_fields(): void
    {
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'OriginalSurname',
            'firstname' => 'OriginalFirstname',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1990-01-01',
            'personal_addt' => [
                'email_add' => 'original@example.com',
                'mobile_no' => '09123456789',
                'rbarangay' => 'Barangay 1',
                'rcity' => 'City 1',
                'rprovince' => 'Province 1',
                'rzip' => '8100',
                'pbarangay' => 'Barangay 1',
                'pcity' => 'City 1',
                'pprovince' => 'Province 1',
                'pregion' => 'Region XI',
                'pzip' => '8100',
                'gender' => 'Male',
            ],
            'children' => [
                [
                    'child_name' => 'Child A',
                    'birthdate' => '2015-05-10',
                ],
            ],
        ]);

        $childA = $created->children()->first();
        $this->assertNotNull($childA);

        $updatePayload = [
            'surname' => 'UpdatedSurname',
            'civil_status' => 'Married',
            'spouse_name' => 'Spouse Name',
            'personal_addt' => [
                'email_add' => 'updated@example.com',
                'rbarangay' => 'Barangay 2',
                'rcity' => 'City 2',
                'rprovince' => 'Province 2',
                'rzip' => '8100',
                'pbarangay' => 'Barangay 2',
                'pcity' => 'City 2',
                'pprovince' => 'Province 2',
                'pregion' => 'Region XI',
                'pzip' => '8100',
                'gender' => 'Male',
            ],
            'children' => [
                'created' => [
                    [
                        'child_name' => 'Child B (New)',
                        'birthdate' => '2020-01-01',
                    ],
                ],
                'updated' => [
                    [
                        'pmid' => (string) $childA->PMID,
                        'child_name' => 'Child A (Updated)',
                        'birthdate' => '2015-05-10',
                    ],
                ],
                'deleted' => [],
            ],
        ];

        $updated = $service->update($created, $updatePayload);

        $this->assertSame('UpdatedSurname', $updated->Surname);
        $this->assertSame('Married', $updated->CivilStatus);
        $this->assertSame('Spouse Name', $updated->SpouseName);

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $created->ControlNo,
            'Surname' => 'UpdatedSurname',
            'CivilStatus' => 'Married',
        ]);

        $this->assertDatabaseHas('xPersonalAddt', [
            'ControlNo' => $created->ControlNo,
            'EmailAdd' => 'updated@example.com',
            'Rbarangay' => 'Barangay 2',
        ]);

        $this->assertDatabaseHas('xChildren', [
            'PMID' => $childA->PMID,
            'ControlNo' => $created->ControlNo,
            'ChildName' => 'Child A (Updated)',
        ]);

        $this->assertDatabaseHas('xChildren', [
            'ControlNo' => $created->ControlNo,
            'ChildName' => 'Child B (New)',
        ]);
    }

    public function test_it_deletes_children_on_update(): void
    {
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'DeleteTestSurname',
            'firstname' => 'Jane',
            'sex' => 'Female',
            'civil_status' => 'Single',
            'birthdate' => '1992-02-02',
            'children' => [
                [
                    'child_name' => 'Child To Delete',
                    'birthdate' => '2018-08-08',
                ],
            ],
        ]);

        $childToDelete = $created->children()->first();
        $this->assertNotNull($childToDelete);

        $service->update($created, [
            'children' => [
                'deleted' => [(string) $childToDelete->PMID],
            ],
        ]);

        $this->assertDatabaseMissing('xChildren', [
            'PMID' => $childToDelete->PMID,
        ]);
    }

    public function test_it_does_not_overwrite_existing_fields_when_null_is_passed(): void
    {
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'Dela Cruz',
            'firstname' => 'Juan',
            'middlename' => 'Santos',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1990-01-01',
            'personal_addt' => [
                'email_add' => 'juan@example.com',
                'mobile_no' => '09123456789',
                'rbarangay' => 'Barangay 1',
                'rcity' => 'City 1',
                'rprovince' => 'Province 1',
                'rzip' => '8100',
                'pbarangay' => 'Barangay 1',
                'pcity' => 'City 1',
                'pprovince' => 'Province 1',
                'pregion' => 'Region XI',
                'pzip' => '8100',
                'gender' => 'Male',
            ],
        ]);

        // Send payload where middlename and mobile_no are null
        $updated = $service->update($created, [
            'surname' => 'Dela Cruz Jr.',
            'middlename' => null,
            'personal_addt' => [
                'mobile_no' => null,
                'email_add' => 'juan.updated@example.com',
            ],
        ]);

        // Assert existing middlename and mobile_no are preserved (not overwritten with null)
        $this->assertSame('Santos', $updated->Middlename);
        $this->assertSame('Dela Cruz Jr.', $updated->Surname);
        $this->assertSame('09123456789', $updated->personalInfoAddition->CellphoneNo);
        $this->assertSame('juan.updated@example.com', $updated->personalInfoAddition->EmailAdd);

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $created->ControlNo,
            'Surname' => 'Dela Cruz Jr.',
            'Middlename' => 'Santos',
        ]);
    }

    public function test_it_updates_all_related_sections(): void
    {
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'AllRelationsSurname',
            'firstname' => 'John',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1990-01-01',
            'education' => [
                [
                    'school' => 'School A',
                    'degree' => 'BS IT',
                ],
            ],
            'civil_service' => [
                [
                    'service' => 'CS Sub-Professional',
                ],
            ],
            'experience' => [
                [
                    'position' => 'Junior Dev',
                    'company' => 'Company A',
                ],
            ],
            'ngo' => [
                [
                    'org_name' => 'NGO A',
                ],
            ],
            'non_academic' => [
                [
                    'non_academic_name' => 'Award A',
                ],
            ],
            'organization' => [
                [
                    'org_name' => 'Club A',
                ],
            ],
            'personal_diversity' => [
                'religion' => 'Catholic',
                'ethnicity' => 'Tagalog',
            ],
            'references' => [
                [
                    'name' => 'Ref A',
                    'tel_no' => '111',
                ],
            ],
            'skills_list' => [
                [
                    'skill_name' => 'PHP',
                ],
            ],
            'trainings' => [
                [
                    'training_name' => 'Laravel Boot Camp',
                ],
            ],
        ]);

        $edu = $created->educations()->first();
        $cs = $created->civilServices()->first();
        $exp = $created->workExperiences()->first();
        $ngo = $created->ngos()->first();
        $nonAcad = $created->nonAcademics()->first();
        $org = $created->organizations()->first();
        $ref = $created->references()->first();
        $skill = $created->skills()->first();
        $training = $created->trainings()->first();

        $updated = $service->update($created, [
            'education' => [
                'created' => [['school' => 'School B', 'degree' => 'MS IT']],
                'updated' => [['pmid' => (string) $edu->PMID, 'school' => 'School A Updated']],
            ],
            'civil_service' => [
                'created' => [['service' => 'CS Professional']],
                'updated' => [['pmid' => (string) $cs->PMID, 'service' => 'CS Sub-Professional Updated']],
            ],
            'experience' => [
                'created' => [['position' => 'Senior Dev', 'company' => 'Company B']],
                'updated' => [['id' => (string) $exp->ID, 'position' => 'Mid Dev']],
            ],
            'ngo' => [
                'created' => [['org_name' => 'NGO B']],
                'updated' => [['id' => (string) $ngo->ID, 'org_name' => 'NGO A Updated']],
            ],
            'non_academic' => [
                'created' => [['non_academic_name' => 'Award B']],
                'updated' => [['id' => (string) $nonAcad->ID, 'non_academic_name' => 'Award A Updated']],
            ],
            'organization' => [
                'created' => [['org_name' => 'Club B']],
                'updated' => [['id' => (string) $org->ID, 'org_name' => 'Club A Updated']],
            ],
            'personal_diversity' => [
                'religion' => 'Christian',
            ],
            'references' => [
                'created' => [['name' => 'Ref B', 'tel_no' => '222']],
                'updated' => [['pmid' => (string) $ref->PMID, 'name' => 'Ref A Updated']],
            ],
            'skills_list' => [
                'created' => [['skill_name' => 'Vue.js']],
                'updated' => [['id' => (string) $skill->ID, 'skill_name' => 'PHP 8.2']],
            ],
            'trainings' => [
                'created' => [['training_name' => 'Docker Workshop']],
                'updated' => [['pmid' => (string) $training->PMID, 'training_name' => 'Laravel Boot Camp Advanced']],
            ],
        ]);

        $this->assertDatabaseHas('xEducation', ['PMID' => $edu->PMID, 'School' => 'School A Updated']);
        $this->assertDatabaseHas('xEducation', ['ControlNo' => $created->ControlNo, 'School' => 'School B']);

        $this->assertDatabaseHas('xCivilService', ['PMID' => $cs->PMID, 'CivilServe' => 'CS Sub-Professional Updated']);
        $this->assertDatabaseHas('xCivilService', ['ControlNo' => $created->ControlNo, 'CivilServe' => 'CS Professional']);

        $this->assertDatabaseHas('xExperience', ['ID' => $exp->ID, 'WPosition' => 'Mid Dev']);
        $this->assertDatabaseHas('xExperience', ['CONTROLNO' => $created->ControlNo, 'WPosition' => 'Senior Dev']);

        $this->assertDatabaseHas('xNGO', ['ID' => $ngo->ID, 'OrgName' => 'NGO A Updated']);
        $this->assertDatabaseHas('xNGO', ['CONTROLNO' => $created->ControlNo, 'OrgName' => 'NGO B']);

        $this->assertDatabaseHas('xNonAcademic', ['ID' => $nonAcad->ID, 'NonAcademic' => 'Award A Updated']);
        $this->assertDatabaseHas('xNonAcademic', ['ControlNo' => $created->ControlNo, 'NonAcademic' => 'Award B']);

        $this->assertDatabaseHas('xOrganization', ['ID' => $org->ID, 'Organization' => 'Club A Updated']);
        $this->assertDatabaseHas('xOrganization', ['ControlNo' => $created->ControlNo, 'Organization' => 'Club B']);

        $this->assertDatabaseHas('xPersonalDiversity', ['controlno' => $created->ControlNo, 'Religion' => 'Christian']);

        $this->assertDatabaseHas('xReference', ['PMID' => $ref->PMID, 'Names' => 'Ref A Updated']);
        $this->assertDatabaseHas('xReference', ['ControlNo' => $created->ControlNo, 'Names' => 'Ref B']);

        $this->assertDatabaseHas('xSkills', ['ID' => $skill->ID, 'Skills' => 'PHP 8.2']);
        $this->assertDatabaseHas('xSkills', ['ControlNo' => $created->ControlNo, 'Skills' => 'Vue.js']);

        $this->assertDatabaseHas('xTrainings', ['PMID' => $training->PMID, 'Training' => 'Laravel Boot Camp Advanced']);
        $this->assertDatabaseHas('xTrainings', ['ControlNo' => $created->ControlNo, 'Training' => 'Docker Workshop']);
    }

    public function test_it_updates_personal_info_via_http_endpoint(): void
    {
        $service = app(PersonalInfoService::class);

        $created = $service->create([
            'surname' => 'HttpSurname',
            'firstname' => 'HttpFirstname',
            'sex' => 'Male',
            'civil_status' => 'Single',
            'birthdate' => '1990-01-01',
        ]);

        $response = $this->postJson(route('update', $created), [
            'surname' => 'HttpSurnameUpdated',
            'civil_status' => 'Married',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Personal information updated successfully.',
            ])
            ->assertJsonPath('data.surname', 'HttpSurnameUpdated')
            ->assertJsonPath('data.civil_status', 'Married');

        $this->assertDatabaseHas('xPersonal', [
            'ControlNo' => $created->ControlNo,
            'Surname' => 'HttpSurnameUpdated',
            'CivilStatus' => 'Married',
        ]);
    }
}
