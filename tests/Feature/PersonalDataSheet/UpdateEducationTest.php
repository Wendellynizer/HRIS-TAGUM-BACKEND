<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\EmployeeEducation;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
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
        'ControlNo' => 'CTRL-EDU-01',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
    ]);
});

test('it can create, update, and delete education via endpoint', function () {
    $edu1 = EmployeeEducation::create([
        'ControlNo' => $this->person->ControlNo,
        'Education' => 'COLLEGE',
        'School' => 'State University',
        'Codes' => 'C01',
        'Degree' => 'BS IT',
        'DateAttend' => '2010-2014',
        'Graduated' => 'YES',
    ]);

    $edu2 = EmployeeEducation::create([
        'ControlNo' => $this->person->ControlNo,
        'Education' => 'HIGH SCHOOL',
        'School' => 'High School A',
        'Codes' => 'H01',
        'Degree' => 'High School Diploma',
        'DateAttend' => '2006-2010',
        'Graduated' => 'YES',
    ]);

    $payload = [
        'created' => [
            [
                'education' => 'GRADUATE STUDIES',
                'school' => 'Graduate School B',
                'code' => 'G01',
                'degree' => 'MS IT',
                'date_attended' => '2015-2017',
                'graduated' => 'YES',
            ],
        ],
        'updated' => [
            [
                'pmid' => $edu1->PMID,
                'degree' => 'BS Computer Science',
            ],
        ],
        'deleted' => [
            $edu2->PMID,
        ],
    ];

    $response = $this->postJson(route('education.update', $this->person), $payload);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Education updated successfully.',
            'errors' => null,
        ])
        ->assertJsonStructure([
            'data' => [
                '*' => ['pmid', 'education', 'school', 'code', 'degree', 'date_attended', 'graduated'],
            ],
        ]);

    $data = $response->json('data');
    expect($data)->toHaveCount(2);

    $this->assertDatabaseHas('xEducation', [
        'PMID' => $edu1->PMID,
        'ControlNo' => $this->person->ControlNo,
        'Degree' => 'BS Computer Science',
    ]);

    $this->assertDatabaseHas('xEducation', [
        'ControlNo' => $this->person->ControlNo,
        'Degree' => 'MS IT',
    ]);

    $this->assertDatabaseMissing('xEducation', [
        'PMID' => $edu2->PMID,
    ]);
});

test('it returns 403 if updating education not belonging to person', function () {
    $other = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-EDU-99',
        'Surname' => 'Foreign',
        'Firstname' => 'Person',
    ]);

    $foreignEdu = EmployeeEducation::create([
        'ControlNo' => $other->ControlNo,
        'Education' => 'COLLEGE',
        'School' => 'Other University',
        'Codes' => 'C02',
        'Degree' => 'BS Nursing',
        'DateAttend' => '2010-2014',
        'Graduated' => 'YES',
    ]);

    $response = $this->postJson(route('education.update', $this->person), [
        'updated' => [
            [
                'pmid' => $foreignEdu->PMID,
                'degree' => 'Hacked Degree',
            ],
        ],
    ]);

    $response->assertForbidden();
});
