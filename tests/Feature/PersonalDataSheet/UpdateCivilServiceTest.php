<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\EmployeeCivilService;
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
        'ControlNo' => 'CTRL-CS-01',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
    ]);
});

test('it can create, update, and delete civil service via endpoint', function () {
    $cs1 = EmployeeCivilService::create([
        'ControlNo' => $this->person->ControlNo,
        'Codes' => 'CS-PROF',
        'CivilServe' => 'Career Service Professional',
        'Dates' => '2015-10-18',
        'Place' => 'Davao City',
    ]);

    $cs2 = EmployeeCivilService::create([
        'ControlNo' => $this->person->ControlNo,
        'Codes' => 'CS-SUB',
        'CivilServe' => 'Career Service Subprofessional',
        'Dates' => '2013-05-12',
        'Place' => 'Tagum City',
    ]);

    $payload = [
        'created' => [
            [
                'code' => 'RA1080',
                'service' => 'RA 1080 (Board/Bar)',
                'dates' => '2018-04-25',
                'place' => 'Manila',
                'license_no' => 'LIC-12345',
            ],
        ],
        'updated' => [
            [
                'pmid' => $cs1->PMID,
                'place' => 'Tagum City (Updated)',
            ],
        ],
        'deleted' => [
            $cs2->PMID,
        ],
    ];

    $response = $this->postJson(route('civil_service.update', $this->person), $payload);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Civil service updated successfully.',
            'errors' => null,
        ])
        ->assertJsonStructure([
            'data' => [
                '*' => ['pmid', 'code', 'service', 'dates', 'place'],
            ],
        ]);

    $data = $response->json('data');
    expect($data)->toHaveCount(2);

    $this->assertDatabaseHas('xCivilService', [
        'PMID' => $cs1->PMID,
        'ControlNo' => $this->person->ControlNo,
        'Place' => 'Tagum City (Updated)',
    ]);

    $this->assertDatabaseHas('xCivilService', [
        'ControlNo' => $this->person->ControlNo,
        'Codes' => 'RA1080',
        'LNumber' => 'LIC-12345',
    ]);

    $this->assertDatabaseMissing('xCivilService', [
        'PMID' => $cs2->PMID,
    ]);
});

test('it returns 403 if updating civil service not belonging to person', function () {
    $other = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-CS-99',
        'Surname' => 'Foreign',
        'Firstname' => 'Person',
    ]);

    $foreignCs = EmployeeCivilService::create([
        'ControlNo' => $other->ControlNo,
        'Codes' => 'FOREIGN',
        'CivilServe' => 'Foreign Service',
        'Dates' => '2015-10-18',
        'Place' => 'Cebu City',
    ]);

    $response = $this->postJson(route('civil_service.update', $this->person), [
        'updated' => [
            [
                'pmid' => $foreignCs->PMID,
                'place' => 'Hacked Place',
            ],
        ],
    ]);

    $response->assertForbidden();
});
