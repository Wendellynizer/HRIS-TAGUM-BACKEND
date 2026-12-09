<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($admin, ['*']);
});

/**
 * Helper to create a base PersonalInfo model for testing.
 */
function createBasePersonalInfo(array $overrides = []): PersonalInfo
{
    $service = app(PersonalInfoService::class);

    $default = [
        'surname' => 'Dela Cruz',
        'firstname' => 'Juan',
        'middlename' => 'Santos',
        'sex' => 'Male',
        'civil_status' => 'Single',
        'birthdate' => '1990-01-01',
        'citizenship' => 'Filipino',
        'religion' => 'Catholic',
        'blood_type' => 'O+',
        'q1' => 'NO',
        'q11' => 'NO',
        'q2' => 'NO',
        'q22' => 'NO',
        'q3' => 'NO',
        'q4' => 'NO',
        'q5' => 'NO',
        'q6' => 'NO',
        'q7' => 'NO',
        'personal_addt' => [
            'email_add' => 'juan@example.com',
            'mobile_no' => '09123456789',
            'rbarangay' => 'Barangay 1',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
            'rzip' => '8100',
            'pbarangay' => 'Barangay 1',
            'pcity' => 'Tagum City',
            'pprovince' => 'Davao del Norte',
            'pregion' => 'Region XI',
            'pzip' => '8100',
            'gender' => 'Male',
        ],
    ];

    return $service->create(array_replace_recursive($default, $overrides));
}

/*
|--------------------------------------------------------------------------
| Scalar Fields Update Tests
|--------------------------------------------------------------------------
*/

test('it updates single scalar field while leaving others unchanged', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    $updated = $service->update($person, [
        'surname' => 'Reyes',
    ]);

    expect($updated->Surname)->toBe('Reyes');
    expect($updated->Firstname)->toBe('Juan');
    expect($updated->MIddlename)->toBe('Santos');

    $this->assertDatabaseHas('xPersonal', [
        'ControlNo' => $person->ControlNo,
        'Surname' => 'Reyes',
        'Firstname' => 'Juan',
        'MIddlename' => 'Santos',
    ]);
});

test('it updates multiple scalar fields and questionnaire flags', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    $updated = $service->update($person, [
        'surname' => 'UpdatedSurname',
        'civil_status' => 'Married',
        'spouse_surname' => 'Maria Santos',
        'spouse_occupation' => 'Engineer',
        'tin_no' => '123-456-789',
        'gsis_no' => 'GSIS-999',
        'pagibig_no' => 'PAG-888',
        'sss_no' => 'SSS-777',
        'phealth_no' => 'PH-666',
        'blood_type' => 'AB+',
        'heights' => 175.50,
        'weights' => 70.20,
        'q1' => 'YES',
        'r1' => 'Details for Q1',
        'q2' => 'YES',
        'r2' => 'Details for Q2',
    ]);

    expect($updated->Surname)->toBe('UpdatedSurname');
    expect($updated->CivilStatus)->toBe('Married');
    expect($updated->SpouseName)->toBe('Maria Santos');
    expect($updated->Occupation)->toBe('Engineer');
    expect($updated->TINNo)->toBe('123-456-789');
    expect($updated->BloodType)->toBe('AB+');
    expect($updated->Q1)->toBe('YES');
    expect($updated->R1)->toBe('Details for Q1');

    $this->assertDatabaseHas('xPersonal', [
        'ControlNo' => $person->ControlNo,
        'Surname' => 'UpdatedSurname',
        'CivilStatus' => 'Married',
        'SpouseName' => 'Maria Santos',
        'TINNo' => '123-456-789',
        'BloodType' => 'AB+',
        'Q1' => 'YES',
        'R1' => 'Details for Q1',
    ]);
});

test('it overwrites nullable scalar fields with null when null is explicitly passed in update payload', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    $updated = $service->update($person, [
        'surname' => 'NewSurname',
        'middlename' => null,
        'religion' => null,
        'blood_type' => null,
    ]);

    expect($updated->Surname)->toBe('NewSurname');
    expect($updated->MIddlename)->toBeNull();
    expect($updated->Religion)->toBeNull();
    expect($updated->BloodType)->toBeNull();

    $this->assertDatabaseHas('xPersonal', [
        'ControlNo' => $person->ControlNo,
        'Surname' => 'NewSurname',
        'MIddlename' => null,
        'Religion' => null,
        'BloodType' => null,
    ]);
});

/*
|--------------------------------------------------------------------------
| Personal Additional (xPersonalAddt) Update Tests
|--------------------------------------------------------------------------
*/

test('it updates personal additional contact and address fields', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    $updated = $service->update($person, [
        'personal_addt' => [
            'email_add' => 'updated.email@example.com',
            'mobile_no' => '09988776655',
            'rbarangay' => 'Barangay San Miguel',
            'rcity' => 'Tagum City Updated',
            'rprovince' => 'Davao del Norte Updated',
            'rzip' => '8101',
            'spouse_firstname' => 'Maria',
            'spouse_middlename' => 'Lopez',
            'spouse_employer' => 'City Hall',
            'ip' => 'YES',
            'ipr' => 'Mandaya',
            'pwd' => 'NO',
            'solo_p' => 'NO',
        ],
    ]);

    expect($updated->personalInfoAdditional->EmailAdd)->toBe('updated.email@example.com');
    expect($updated->personalInfoAdditional->CellphoneNo)->toBe('09988776655');
    expect($updated->personalInfoAdditional->Rbarangay)->toBe('Barangay San Miguel');
    expect($updated->personalInfoAdditional->Rcity)->toBe('Tagum City Updated');
    expect($updated->personalInfoAdditional->SpouseFirstname)->toBe('Maria');
    expect($updated->personalInfoAdditional->IP)->toBe('YES');
    expect($updated->personalInfoAdditional->IPR)->toBe('Mandaya');

    $this->assertDatabaseHas('xPersonalAddt', [
        'ControlNo' => $person->ControlNo,
        'EmailAdd' => 'updated.email@example.com',
        'CellphoneNo' => '09988776655',
        'Rbarangay' => 'Barangay San Miguel',
        'SpouseFirstname' => 'Maria',
        'IP' => 'YES',
        'IPR' => 'Mandaya',
    ]);
});

test('it overwrites nullable personal additional fields with null when null is explicitly passed', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    $updated = $service->update($person, [
        'personal_addt' => [
            'email_add' => 'brandnew@example.com',
            'mobile_no' => null,
            'localdetails' => null,
        ],
    ]);

    expect($updated->personalInfoAdditional->EmailAdd)->toBe('brandnew@example.com');
    expect($updated->personalInfoAdditional->CellphoneNo)->toBeNull();
    expect($updated->personalInfoAdditional->localdetails)->toBeNull();

    $this->assertDatabaseHas('xPersonalAddt', [
        'ControlNo' => $person->ControlNo,
        'EmailAdd' => 'brandnew@example.com',
        'CellphoneNo' => null,
        'localdetails' => null,
    ]);
});

/*
|--------------------------------------------------------------------------
| HasMany Relations CRUD Tests (All 10 Relations)
|--------------------------------------------------------------------------
*/

test('it performs created, updated, and deleted operations on NGO in single update', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'ngo' => [
            ['org_name' => 'Red Cross', 'no_hours' => 40, 'org_position' => 'Volunteer'],
            ['org_name' => 'Old NGO', 'no_hours' => 10, 'org_position' => 'Member'],
        ],
    ]);

    $ngo1 = $person->ngos()->where('OrgName', 'Red Cross')->first();
    $ngo2 = $person->ngos()->where('OrgName', 'Old NGO')->first();

    $service->update($person, [
        'ngo' => [
            'created' => [
                ['org_name' => 'Habitat for Humanity', 'no_hours' => 50, 'org_position' => 'Lead Builder'],
            ],
            'updated' => [
                ['id' => $ngo1->ID, 'no_hours' => 80],
            ],
            'deleted' => [
                $ngo2->ID,
            ],
        ],
    ]);

    $this->assertDatabaseHas('xNGO', [
        'ID' => $ngo1->ID,
        'CONTROLNO' => $person->ControlNo,
        'NoHours' => 80,
    ]);

    $this->assertDatabaseHas('xNGO', [
        'CONTROLNO' => $person->ControlNo,
        'OrgName' => 'Habitat for Humanity',
    ]);

    $this->assertDatabaseMissing('xNGO', [
        'ID' => $ngo2->ID,
    ]);
});

test('it performs created, updated, and deleted operations on non-academic recognitions in single update', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'non_academic' => [
            ['non_academic_name' => 'Best Employee 2022'],
            ['non_academic_name' => 'Leadership Award'],
        ],
    ]);

    $rec1 = $person->nonAcademics()->where('NonAcademic', 'Best Employee 2022')->first();
    $rec2 = $person->nonAcademics()->where('NonAcademic', 'Leadership Award')->first();

    $service->update($person, [
        'non_academic' => [
            'created' => [
                ['non_academic_name' => 'Innovation Award 2024'],
            ],
            'updated' => [
                ['id' => $rec1->ID, 'non_academic_name' => 'Best Employee of the Decade'],
            ],
            'deleted' => [
                $rec2->ID,
            ],
        ],
    ]);

    $this->assertDatabaseHas('xNonAcademic', [
        'ID' => $rec1->ID,
        'ControlNo' => $person->ControlNo,
        'NonAcademic' => 'Best Employee of the Decade',
    ]);

    $this->assertDatabaseHas('xNonAcademic', [
        'ControlNo' => $person->ControlNo,
        'NonAcademic' => 'Innovation Award 2024',
    ]);

    $this->assertDatabaseMissing('xNonAcademic', [
        'ID' => $rec2->ID,
    ]);
});

test('it performs created, updated, and deleted operations on organization memberships in single update', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'organization' => [
            ['org_name' => 'Rotary Club'],
            ['org_name' => 'Toastmasters'],
        ],
    ]);

    $org1 = $person->organizations()->where('Organization', 'Rotary Club')->first();
    $org2 = $person->organizations()->where('Organization', 'Toastmasters')->first();

    $service->update($person, [
        'organization' => [
            'created' => [
                ['org_name' => 'Philippine Computer Society'],
            ],
            'updated' => [
                ['id' => $org1->ID, 'org_name' => 'Rotary Club Tagum Chapter'],
            ],
            'deleted' => [
                $org2->ID,
            ],
        ],
    ]);

    $this->assertDatabaseHas('xOrganization', [
        'ID' => $org1->ID,
        'ControlNo' => $person->ControlNo,
        'Organization' => 'Rotary Club Tagum Chapter',
    ]);

    $this->assertDatabaseHas('xOrganization', [
        'ControlNo' => $person->ControlNo,
        'Organization' => 'Philippine Computer Society',
    ]);

    $this->assertDatabaseMissing('xOrganization', [
        'ID' => $org2->ID,
    ]);
});

test('it performs created, updated, and deleted operations on references in single update', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'references' => [
            ['name' => 'Dr. Jane Smith', 'address' => 'Davao City', 'tel_no' => '09111111111'],
            ['name' => 'Prof. John Doe', 'address' => 'Tagum City', 'tel_no' => '09222222222'],
        ],
    ]);

    $ref1 = $person->references()->where('Names', 'Dr. Jane Smith')->first();
    $ref2 = $person->references()->where('Names', 'Prof. John Doe')->first();

    $service->update($person, [
        'references' => [
            'created' => [
                ['name' => 'Atty. Michael Brown', 'address' => 'Manila', 'tel_no' => '09333333333'],
            ],
            'updated' => [
                ['pmid' => $ref1->PMID, 'name' => 'Dr. Jane Smith-Johnson', 'tel_no' => '09444444444'],
            ],
            'deleted' => [
                $ref2->PMID,
            ],
        ],
    ]);

    $this->assertDatabaseHas('xReference', [
        'PMID' => $ref1->PMID,
        'ControlNo' => $person->ControlNo,
        'Names' => 'Dr. Jane Smith-Johnson',
        'TelNo' => '09444444444',
    ]);

    $this->assertDatabaseHas('xReference', [
        'ControlNo' => $person->ControlNo,
        'Names' => 'Atty. Michael Brown',
    ]);

    $this->assertDatabaseMissing('xReference', [
        'PMID' => $ref2->PMID,
    ]);
});

test('it updates reference tel_no to null when blank/null is provided', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'references' => [
            ['name' => 'Dr. Jane Smith', 'address' => 'Davao City', 'tel_no' => '09111111111'],
        ],
    ]);

    $ref = $person->references()->first();
    expect($ref->TelNo)->toBe('09111111111');

    $service->update($person, [
        'references' => [
            'updated' => [
                ['pmid' => $ref->PMID, 'tel_no' => null],
            ],
        ],
    ]);

    $this->assertDatabaseHas('xReference', [
        'PMID' => $ref->PMID,
        'TelNo' => null,
    ]);
});

test('it performs created, updated, and deleted operations on skills via skills_list key', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'skills_list' => [
            ['skill_name' => 'PHP'],
            ['skill_name' => 'MySQL'],
        ],
    ]);

    $sk1 = $person->skills()->where('Skills', 'PHP')->first();
    $sk2 = $person->skills()->where('Skills', 'MySQL')->first();

    $service->update($person, [
        'skills_list' => [
            'created' => [
                ['skill_name' => 'Vue.js 3'],
            ],
            'updated' => [
                ['id' => $sk1->ID, 'skill_name' => 'PHP 8.2 & Modern Features'],
            ],
            'deleted' => [
                $sk2->ID,
            ],
        ],
    ]);

    $this->assertDatabaseHas('xSkills', [
        'ID' => $sk1->ID,
        'ControlNo' => $person->ControlNo,
        'Skills' => 'PHP 8.2 & Modern Features',
    ]);

    $this->assertDatabaseHas('xSkills', [
        'ControlNo' => $person->ControlNo,
        'Skills' => 'Vue.js 3',
    ]);

    $this->assertDatabaseMissing('xSkills', [
        'ID' => $sk2->ID,
    ]);
});

test('it performs created, updated, and deleted operations on skills via skills key', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'skills' => [
            ['skill_name' => 'Python'],
        ],
    ]);

    $sk1 = $person->skills()->where('Skills', 'Python')->first();

    $service->update($person, [
        'skills' => [
            'created' => [
                ['skill_name' => 'Docker'],
            ],
            'updated' => [
                ['id' => $sk1->ID, 'skill_name' => 'Python 3.12'],
            ],
            'deleted' => [],
        ],
    ]);

    $this->assertDatabaseHas('xSkills', [
        'ID' => $sk1->ID,
        'ControlNo' => $person->ControlNo,
        'Skills' => 'Python 3.12',
    ]);

    $this->assertDatabaseHas('xSkills', [
        'ControlNo' => $person->ControlNo,
        'Skills' => 'Docker',
    ]);
});

test('it performs created, updated, and deleted operations on trainings in single update', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'trainings' => [
            ['training_name' => 'Laravel Basic', 'num_hours' => 16, 'conductor' => 'Laracasts'],
            ['training_name' => 'Git Essentials', 'num_hours' => 8, 'conductor' => 'GitHub'],
        ],
    ]);

    $tr1 = $person->trainings()->where('Training', 'Laravel Basic')->first();
    $tr2 = $person->trainings()->where('Training', 'Git Essentials')->first();

    $service->update($person, [
        'trainings' => [
            'created' => [
                ['training_name' => 'Microservices Architecture', 'num_hours' => 40, 'conductor' => 'AWS'],
            ],
            'updated' => [
                ['pmid' => $tr1->PMID, 'training_name' => 'Laravel Advanced & Architecture', 'num_hours' => 32],
            ],
            'deleted' => [
                $tr2->PMID,
            ],
        ],
    ]);

    $this->assertDatabaseHas('xTrainings', [
        'PMID' => $tr1->PMID,
        'ControlNo' => $person->ControlNo,
        'Training' => 'Laravel Advanced & Architecture',
        'NumHours' => 32,
    ]);

    $this->assertDatabaseHas('xTrainings', [
        'ControlNo' => $person->ControlNo,
        'Training' => 'Microservices Architecture',
    ]);

    $this->assertDatabaseMissing('xTrainings', [
        'PMID' => $tr2->PMID,
    ]);
});

/*
|--------------------------------------------------------------------------
| Bulk Comprehensive Update (All 10 Relations + Scalar + Additional)
|--------------------------------------------------------------------------
*/

test('it updates scalar, additional, and all 10 relations in one single comprehensive transaction', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([

        'ngo' => [['org_name' => 'Old NGO']],
        'non_academic' => [['non_academic_name' => 'Old NonAcad']],
        'organization' => [['org_name' => 'Old Org']],
        'references' => [['name' => 'Old Ref', 'tel_no' => '123']],
        'skills_list' => [['skill_name' => 'Old Skill']],
        'trainings' => [['training_name' => 'Old Training']],
    ]);

    $ngo = $person->ngos()->first();
    $nonAcad = $person->nonAcademics()->first();
    $org = $person->organizations()->first();
    $ref = $person->references()->first();
    $skill = $person->skills()->first();
    $training = $person->trainings()->first();

    $updated = $service->update($person, [
        'surname' => 'ComprehensiveSurname',
        'personal_addt' => ['email_add' => 'comprehensive@example.com'],
        'ngo' => [
            'created' => [['org_name' => 'New NGO']],
            'updated' => [['id' => $ngo->ID, 'org_name' => 'Old NGO Updated']],
        ],
        'non_academic' => [
            'created' => [['non_academic_name' => 'New NonAcad']],
            'updated' => [['id' => $nonAcad->ID, 'non_academic_name' => 'Old NonAcad Updated']],
        ],
        'organization' => [
            'created' => [['org_name' => 'New Org']],
            'updated' => [['id' => $org->ID, 'org_name' => 'Old Org Updated']],
        ],
        'references' => [
            'created' => [['name' => 'New Ref', 'tel_no' => '999']],
            'updated' => [['pmid' => $ref->PMID, 'name' => 'Old Ref Updated']],
        ],
        'skills_list' => [
            'created' => [['skill_name' => 'New Skill']],
            'updated' => [['id' => $skill->ID, 'skill_name' => 'Old Skill Updated']],
        ],
        'trainings' => [
            'created' => [['training_name' => 'New Training']],
            'updated' => [['pmid' => $training->PMID, 'training_name' => 'Old Training Updated']],
        ],
    ]);

    expect($updated->Surname)->toBe('ComprehensiveSurname');
    expect($updated->personalInfoAdditional->EmailAdd)->toBe('comprehensive@example.com');
    expect($updated->ngos)->toHaveCount(2);
    expect($updated->nonAcademics)->toHaveCount(2);
    expect($updated->organizations)->toHaveCount(2);
    expect($updated->references)->toHaveCount(2);
    expect($updated->skills)->toHaveCount(2);
    expect($updated->trainings)->toHaveCount(2);

    $this->assertDatabaseHas('xPersonal', ['ControlNo' => $person->ControlNo, 'Surname' => 'ComprehensiveSurname']);

    $this->assertDatabaseHas('xTrainings', ['PMID' => $training->PMID, 'Training' => 'Old Training Updated']);
});

/*
|--------------------------------------------------------------------------
| Security & Cross-Profile Authorization (IDOR Protection)
|--------------------------------------------------------------------------
*/

test('it aborts with 403 when attempting to update a record belonging to another profile', function () {
    $service = app(PersonalInfoService::class);

    $victim = createBasePersonalInfo([
        'ngo' => [['org_name' => 'Victim NGO']],
    ]);
    $victimNgo = $victim->ngos()->first();

    $attacker = createBasePersonalInfo();

    expect(function () use ($service, $attacker, $victimNgo) {
        $service->update($attacker, [
            'ngo' => [
                'updated' => [
                    ['id' => $victimNgo->ID, 'org_name' => 'Hacked NGO'],
                ],
            ],
        ]);
    })->toThrow(HttpException::class);

    // Assert victim record is NOT modified
    $this->assertDatabaseHas('xNGO', [
        'ID' => $victimNgo->ID,
        'OrgName' => 'Victim NGO',
    ]);
});

test('it aborts with 403 when attempting to delete a record belonging to another profile', function () {
    $service = app(PersonalInfoService::class);

    $victim = createBasePersonalInfo([
        'ngo' => [['org_name' => 'Victim NGO To Keep']],
    ]);
    $victimNgo = $victim->ngos()->first();

    $attacker = createBasePersonalInfo();

    expect(function () use ($service, $attacker, $victimNgo) {
        $service->update($attacker, [
            'ngo' => [
                'deleted' => [$victimNgo->ID],
            ],
        ]);
    })->toThrow(HttpException::class);

    // Assert victim record is NOT deleted
    $this->assertDatabaseHas('xNGO', [
        'ID' => $victimNgo->ID,
        'OrgName' => 'Victim NGO To Keep',
    ]);
});

test('it aborts with 403 when updating non-existent record ID in HasMany', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    expect(function () use ($service, $person) {
        $service->update($person, [
            'ngo' => [
                'updated' => [
                    ['id' => 999999999, 'org_name' => 'Non Existent'],
                ],
            ],
        ]);
    })->toThrow(HttpException::class);
});

test('it aborts with 403 when deleting non-existent record ID in HasMany', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    expect(function () use ($service, $person) {
        $service->update($person, [
            'ngo' => [
                'deleted' => [999999999],
            ],
        ]);
    })->toThrow(HttpException::class);
});

test('it rolls back all modifications if 403 is thrown during HasMany synchronization', function () {
    $service = app(PersonalInfoService::class);

    $victim = createBasePersonalInfo([
        'ngo' => [['org_name' => 'Victim NGO']],
    ]);
    $victimNgo = $victim->ngos()->first();

    $attacker = createBasePersonalInfo();
    $originalSurname = $attacker->Surname;

    try {
        $service->update($attacker, [
            'surname' => 'ShouldBeRolledBackSurname',
            'ngo' => [
                'updated' => [
                    ['id' => $victimNgo->ID, 'org_name' => 'Hacked Name'],
                ],
            ],
        ]);
    } catch (HttpException $e) {
        // Exception expected
    }

    // Verify attacker surname was rolled back
    $this->assertDatabaseHas('xPersonal', [
        'ControlNo' => $attacker->ControlNo,
        'Surname' => $originalSurname,
    ]);

    $this->assertDatabaseMissing('xPersonal', [
        'ControlNo' => $attacker->ControlNo,
        'Surname' => 'ShouldBeRolledBackSurname',
    ]);
});

/*
|--------------------------------------------------------------------------
| Edge Cases & Payload Robustness Tests
|--------------------------------------------------------------------------
*/

test('it returns untouched model when empty payload is supplied', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo();

    $updated = $service->update($person, []);

    expect($updated->Surname)->toBe($person->Surname);
    expect($updated->ControlNo)->toBe($person->ControlNo);
});

test('it handles duplicate IDs in deleted array gracefully without throwing', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'ngo' => [['org_name' => 'NGO To Delete']],
    ]);
    $ngo = $person->ngos()->first();

    $service->update($person, [
        'ngo' => [
            'deleted' => [$ngo->ID, $ngo->ID],
        ],
    ]);

    $this->assertDatabaseMissing('xNGO', [
        'ID' => $ngo->ID,
    ]);
});

test('it skips updated items with only ID and no changed fields without error', function () {
    $service = app(PersonalInfoService::class);
    $person = createBasePersonalInfo([
        'ngo' => [['org_name' => 'NGO Untouched']],
    ]);
    $ngo = $person->ngos()->first();

    $service->update($person, [
        'ngo' => [
            'updated' => [
                ['id' => $ngo->ID],
            ],
        ],
    ]);

    $this->assertDatabaseHas('xNGO', [
        'ID' => $ngo->ID,
        'OrgName' => 'NGO Untouched',
    ]);
});

/*
|--------------------------------------------------------------------------
| HTTP Endpoint & API Integration Tests
|--------------------------------------------------------------------------
*/

test('it updates personal info via HTTP POST /api/pds/{personalInfo} and returns 200 JSON envelope', function () {
    $person = createBasePersonalInfo();

    $response = $this->postJson(route('update', $person), [
        'surname' => 'HttpUpdatedSurname',
        'civil_status' => 'Married',
        'personal_addt' => [
            'email_add' => 'http.test@example.com',
            'mobile_no' => '09991112222',
        ],
        'ngo' => [
            'created' => [
                ['org_name' => 'Http NGO', 'date_from' => '2023-01-01', 'date_to' => '2023-02-02', 'no_hours' => 10, 'org_position' => 'Member'],
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Personal information updated successfully.',
            'errors' => null,
        ])
        ->assertJsonPath('data.surname', 'HttpUpdatedSurname')
        ->assertJsonPath('data.civil_status', 'Married')
        ->assertJsonPath('data.personal_addt.email_add', 'http.test@example.com');

    $this->assertDatabaseHas('xPersonal', [
        'ControlNo' => $person->ControlNo,
        'Surname' => 'HttpUpdatedSurname',
        'CivilStatus' => 'Married',
    ]);

    $this->assertDatabaseHas('xNGO', [
        'ControlNo' => $person->ControlNo,
        'OrgName' => 'Http NGO',
    ]);
});

test('it returns 404 when updating non-existent personalInfo ID via HTTP', function () {
    $response = $this->postJson('/api/pds/99999999', [
        'surname' => 'Test',
    ]);

    $response->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| Validation & Type Safety Tests (422 Unprocessable Entity)
|--------------------------------------------------------------------------
*/

test('it fails validation when invalid questionnaire value is provided', function () {
    $person = createBasePersonalInfo();

    $response = $this->postJson(route('update', $person), [
        'q1' => 'INVALID_CHOICE',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['q1']);
});

test('it fails validation when surname exceeds maximum length of 100 characters', function () {
    $person = createBasePersonalInfo();

    $response = $this->postJson(route('update', $person), [
        'surname' => str_repeat('A', 101),
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['surname']);
});

test('it fails validation when email is poorly formatted', function () {
    $person = createBasePersonalInfo();

    $response = $this->postJson(route('update', $person), [
        'personal_addt' => [
            'email_add' => 'not-an-email',
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['personal_addt.email_add']);
});

test('it fails validation when demographic flag is not YES or NO', function () {
    $person = createBasePersonalInfo();

    $response = $this->postJson(route('update', $person), [
        'personal_addt' => [
            'ip' => 'MAYBE',
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['personal_addt.ip']);
});
