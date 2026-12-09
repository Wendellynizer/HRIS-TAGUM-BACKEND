<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($admin, ['*']);
});

test('show returns all relations except personalDiversity and runs efficiently', function () {
    $service = app(PersonalInfoService::class);

    $person = $service->create([
        'surname' => 'EfficiencySurname',
        'firstname' => 'EfficiencyFirstname',
        'middlename' => 'EfficiencyMiddlename',
        'sex' => 'Male',
        'civil_status' => 'Single',
        'birthdate' => '1990-01-01',
        'personal_addt' => [
            'email_add' => 'efficiency@example.com',
            'gender' => 'Male',
        ],
        'ngo' => [
            ['org_name' => 'Red Cross', 'date_from' => '2019-01-01', 'date_to' => '2020-01-01'],
        ],
        'non_academic' => [
            ['non_academic_name' => 'Best Developer 2022'],
        ],
        'organization' => [
            ['org_name' => 'Laravel PH'],
        ],
        'references' => [
            ['name' => 'Jane Doe', 'address' => 'Tagum City', 'tel_no' => '09123456789'],
        ],
        'skills_list' => [
            ['skill_name' => 'PHP'],
            ['skill_name' => 'PostgreSQL'],
        ],
        'trainings' => [
            ['training_name' => 'Security Training', 'dates' => '2022-05', 'num_hours' => '40', 'conductor' => 'DICT'],
        ],
    ]);

    $person->children()->createMany([
        ['ChildName' => 'Child A', 'BirthDate' => '2018-01-01'],
        ['ChildName' => 'Child B', 'BirthDate' => '2020-01-01'],
    ]);

    $person->educations()->createMany([
        ['School' => 'University A', 'Degree' => 'BS IT', 'Codes' => 'COLLEGE'],
    ]);

    $person->civilServices()->createMany([
        ['CivilServe' => 'Career Service', 'Codes' => 'CS-PROF', 'Dates' => '2021-01-01'],
    ]);

    $person->workExperiences()->createMany([
        ['WPosition' => 'Senior Dev', 'WCompany' => 'Tech Corp', 'WFrom' => '2020-01-01', 'WTo' => '2023-01-01'],
    ]);

    // Create a dummy diversity record for this person to verify show does NOT load it
    $person->personalDiversity()->create([
        'Religion' => 'Catholic',
        'ethnicity' => 'Tagalog',
    ]);

    // Count and record executed queries
    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $startTime = microtime(true);
    $response = $this->getJson(route('show', $person));
    $durationMs = (microtime(true) - $startTime) * 1000;

    $response->assertOk();

    $data = $response->json('data');

    // 1. Verify scalar data
    expect($data['surname'])->toBe('EfficiencySurname');
    expect($data['firstname'])->toBe('EfficiencyFirstname');

    // 2. Verify all 12 relations are present
    expect($data)->toHaveKeys([
        'personal_addt',
        'pwd',
        'children',
        'education',
        'civil_service',
        'experience',
        'ngo',
        'non_academic',
        'organization',
        'references',
        'skills_list',
        'trainings',
    ]);

    expect($data['personal_addt']['email_add'])->toBe('efficiency@example.com');
    expect($data['children'])->toHaveCount(2);
    expect($data['education'])->toHaveCount(1);
    expect($data['civil_service'])->toHaveCount(1);
    expect($data['experience'])->toHaveCount(1);
    expect($data['ngo'])->toHaveCount(1);
    expect($data['non_academic'])->toHaveCount(1);
    expect($data['organization'])->toHaveCount(1);
    expect($data['references'])->toHaveCount(1);
    expect($data['skills_list'])->toHaveCount(2);
    expect($data['trainings'])->toHaveCount(1);

    // 3. Verify personalDiversity is NOT included in output
    expect($data)->not->toHaveKey('personal_diversity');
    expect($data)->not->toHaveKey('personalDiversity');

    // 4. Query Efficiency Assertion:
    // Exactly 13 queries: 1 (Route Model Binding xPersonal) + 12 (Eager loaded child tables)
    // No N+1 queries
    expect($queries)->toHaveCount(13);

    // 5. Verify duration is fast (< 200ms in testing environment)
    expect($durationMs)->toBeLessThan(200);
});
