<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\WorkExperience;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Sanctum::actingAs($this->user, ['*']);

    $this->person = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-WE-01',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
    ]);
});

test('it can create, update, and delete work experience via endpoint', function () {
    $we1 = WorkExperience::create([
        'CONTROLNO' => $this->person->ControlNo,
        'WFrom' => '2018-01-01',
        'WTo' => '2020-01-01',
        'WPosition' => 'Junior Programmer',
        'WCompany' => 'Company A',
        'WSalary' => 25000.00,
        'Status' => 'Permanent',
        'WGov' => 'NO',
    ]);

    $we2 = WorkExperience::create([
        'CONTROLNO' => $this->person->ControlNo,
        'WFrom' => '2016-01-01',
        'WTo' => '2017-12-31',
        'WPosition' => 'Intern',
        'WCompany' => 'Company B',
        'WSalary' => 10000.00,
        'Status' => 'Contractual',
        'WGov' => 'NO',
    ]);

    $payload = [
        'created' => [
            [
                'date_from' => '2020-02-01',
                'date_to' => '2023-05-01',
                'position' => 'Senior Developer',
                'company' => 'City Government',
                'salary' => 45000.00,
                'status' => 'Permanent',
                'is_government' => 'YES',
            ],
        ],
        'updated' => [
            [
                'id' => $we1->ID,
                'position' => 'Programmer II',
                'salary' => 30000.00,
            ],
        ],
        'deleted' => [
            $we2->ID,
        ],
    ];

    $response = $this->postJson(route('work_experience.update', $this->person), $payload);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Work experience updated successfully.',
            'errors' => null,
        ])
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'date_from', 'date_to', 'position', 'company', 'salary', 'status', 'is_government'],
            ],
        ]);

    $data = $response->json('data');
    expect($data)->toHaveCount(2);

    $this->assertDatabaseHas('xExperience', [
        'ID' => $we1->ID,
        'CONTROLNO' => $this->person->ControlNo,
        'WPosition' => 'Programmer II',
    ]);

    $this->assertDatabaseHas('xExperience', [
        'CONTROLNO' => $this->person->ControlNo,
        'WPosition' => 'Senior Developer',
        'WGov' => 'YES',
    ]);

    $this->assertDatabaseMissing('xExperience', [
        'ID' => $we2->ID,
    ]);
});

test('it returns 403 if updating work experience not belonging to person', function () {
    $other = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-WE-99',
        'Surname' => 'Foreign',
        'Firstname' => 'Person',
    ]);

    $foreignWe = WorkExperience::create([
        'CONTROLNO' => $other->ControlNo,
        'WFrom' => '2019-01-01',
        'WTo' => '2021-01-01',
        'WPosition' => 'Other Dev',
        'WCompany' => 'Other Corp',
        'WSalary' => 20000.00,
        'Status' => 'Permanent',
        'WGov' => 'NO',
    ]);

    $response = $this->postJson(route('work_experience.update', $this->person), [
        'updated' => [
            [
                'id' => $foreignWe->ID,
                'position' => 'Hacked Position',
            ],
        ],
    ]);

    $response->assertForbidden();
});
