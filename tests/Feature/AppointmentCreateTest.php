<?php

use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Draft;
use App\Models\HrisUser;
use App\Models\PlantCodeItem\CasualPlantCode;
use App\Models\Service;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Sanctum::actingAs($this->user, ['*']);
});

test('it validates required fields for appointment creation', function () {
    $response = $this->postJson(route('appointments.create'), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([
            'status',
            'office',
            'division',
            'section',
            'fund',
            'date_prepared',
            'date_issued',
            'appointments',
            'hrm',
            'mayor',
        ]);
});

test('it can bulk create service records and update previous service record', function () {
    $controlNo = '000001';

    // Create a previous service record
    $previous = Service::create([
        'ControlNo' => $controlNo,
        'FromDate' => '2025-01-01',
        'ToDate' => '2025-12-31',
        'DesigCode' => '00171',
        'Designation' => 'ADMINISTRATIVE AIDE I',
        'StatCode' => '',
        'Status' => 'CASUAL',
        'OffCode' => '08816',
        'Office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
        'BranCode' => '00001',
        'Branch' => 'LGU-TAGUM',
        'LVRemarks' => '',
        'RateDay' => '500.00',
        'RateMon' => '11000.00',
        'RateYear' => '132000.00',
        'SepDate' => null,
        'SepCause' => null,
        'AppCode' => 1,
        'DivCode' => '00000',
        'Divisions' => 'NONE',
        'SecCode' => '00000',
        'Sections' => 'NONE',
        'PlantCode' => '08816-00000-00000-01/01/2025-001',
        'Renew' => '',
        'Grades' => '1',
        'Steps' => '1',
        'Charges' => null,
    ]);

    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Test Appointment Draft',
        'payload' => ['step' => 1],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $payload = [
        'draft_id' => $draft->id,
        'status' => PlantCodeType::Casual->value,
        'office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
        'division' => 'NONE',
        'section' => 'NONE',
        'fund' => 'GENERAL FUND',
        'hrm' => 'JANYLENE A. PALERMO',
        'mayor' => 'REY T. UY',
        'head' => 'TEST HEAD',
        'date_prepared' => '2026-01-01',
        'date_issued' => '2026-01-02',
        'appointments' => [
            [
                'control_no' => $controlNo,
                'designation' => 'ADMINISTRATIVE AIDE I',
                'salary_grade' => '1',
                'step' => '2',
                'rate_day' => '550.00',
                'rate_monthly' => '12100.00',
                'rate_yearly' => '145200.00',
                'appointment_period' => [
                    'from' => '2026-01-01',
                    'to' => '2026-06-30',
                ],
                'separation_date' => '2025-12-31',
                'separation_cause' => 'EXPIRATION OF APPOINTMENT',
            ],
        ],
    ];

    $response = $this->postJson(route('appointments.create'), $payload);

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'plant_code',
                    'office',
                    'division',
                    'section',
                    'funds',
                    'services',
                ],
            ],
        ]);

    $responseData = $response->json('data.0');
    $createdPlantCode = $responseData['plant_code'];

    // Verify parent plant code created
    $this->assertDatabaseHas('xCasual', [
        'PlantCode' => $createdPlantCode,
        'Office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
        'HRM' => 'JANYLENE A. PALERMO',
        'Mayor' => 'REY T. UY',
    ], 'prod_db');

    // Verify previous service record updated: ToDate = day before separation_date
    $previous->refresh();
    expect($previous->ToDate->format('Y-m-d'))->toBe('2025-12-30')
        ->and($previous->SepDate->format('Y-m-d'))->toBe('2025-12-31')
        ->and($previous->SepCause)->toBe('EXPIRATION OF APPOINTMENT');

    // Verify new service record created
    $this->assertDatabaseHas('xService', [
        'ControlNo' => $controlNo,
        'PlantCode' => $createdPlantCode,
        'FromDate' => '2026-01-01',
        'ToDate' => '2026-06-30',
        'SepDate' => null,
        'RateDay' => 550.00,
    ]);

    // Verify draft deleted
    $this->assertDatabaseMissing('tblHrisDraft', [
        'id' => $draft->id,
    ]);
});

test('it can handle multiple appointments with and without previous service records', function () {
    $existingEmp = '000001';
    $newEmp = '999999';

    $prevExisting = Service::create([
        'ControlNo' => $existingEmp,
        'FromDate' => '2025-01-01',
        'ToDate' => '2025-12-31',
        'DesigCode' => '00171',
        'Designation' => 'ADMINISTRATIVE AIDE I',
        'StatCode' => '',
        'Status' => 'CASUAL',
        'OffCode' => '08816',
        'Office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
        'BranCode' => '00001',
        'Branch' => 'LGU-TAGUM',
        'LVRemarks' => '',
        'RateDay' => '500.00',
        'RateMon' => '11000.00',
        'RateYear' => '132000.00',
        'SepDate' => null,
        'SepCause' => null,
        'AppCode' => 1,
        'DivCode' => '00000',
        'Divisions' => 'NONE',
        'SecCode' => '00000',
        'Sections' => 'NONE',
        'PlantCode' => '08816-00000-00000-01/01/2025-001',
        'Renew' => '',
        'Grades' => '1',
        'Steps' => '1',
        'Charges' => null,
    ]);

    $payload = [
        'status' => PlantCodeType::Casual->value,
        'office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
        'division' => 'NONE',
        'section' => 'NONE',
        'fund' => 'GENERAL FUND',
        'hrm' => 'JANYLENE A. PALERMO',
        'mayor' => 'REY T. UY',
        'date_prepared' => '2026-07-01',
        'date_issued' => '2026-07-01',
        'appointments' => [
            [
                'control_no' => $existingEmp,
                'designation' => 'ADMINISTRATIVE AIDE I',
                'salary_grade' => '1',
                'step' => '2',
                'rate_day' => '550.00',
                'rate_monthly' => '12100.00',
                'rate_yearly' => '145200.00',
                'appointment_period' => [
                    'from' => '2026-07-01',
                    'to' => '2026-12-31',
                ],
                'separation_date' => '2026-06-30',
                'separation_cause' => 'EXPIRATION OF APPOINTMENT',
            ],
            [
                'control_no' => $newEmp,
                'designation' => 'ADMINISTRATIVE AIDE I',
                'salary_grade' => '1',
                'step' => '1',
                'rate_day' => '500.00',
                'rate_monthly' => '11000.00',
                'rate_yearly' => '132000.00',
                'appointment_period' => [
                    'from' => '2026-07-01',
                    'to' => '2026-12-31',
                ],
                'separation_date' => '2026-06-30',
                'separation_cause' => 'EXPIRATION OF APPOINTMENT',
            ],
        ],
    ];

    $response = $this->postJson(route('appointments.create'), $payload);
    $response->assertOk();

    $prevExisting->refresh();
    expect($prevExisting->ToDate->format('Y-m-d'))->toBe('2026-06-29');

    $this->assertDatabaseHas('xService', ['ControlNo' => $existingEmp, 'FromDate' => '2026-07-01']);
    $this->assertDatabaseHas('xService', ['ControlNo' => $newEmp, 'FromDate' => '2026-07-01']);
});

test('it can list plant codes via index', function () {
    $response = $this->getJson(route('appointments.index', [
        'status' => PlantCodeType::Casual->value,
        'office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
    ]));

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'plant_code',
                    'office',
                    'division',
                    'section',
                    'funds',
                    'services',
                ],
            ],
        ]);
});

test('it can show a single plant code by id or plant code string', function () {
    $casual = CasualPlantCode::where('Office', 'OFFICE OF THE SANGGUNIANG PANLUNGSOD')->first();
    if (!$casual) {
        $casual = CasualPlantCode::create([
            'PlantCode' => '08816-00000-00000-01/01/2026-999',
            'OffCode' => '08816',
            'Office' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD',
            'DivCode' => '00000',
            'Divisions' => 'NONE',
            'SecCode' => '00000',
            'Sections' => 'NONE',
            'FundCode' => '00001',
            'Funds' => 'GENERAL FUND',
            'HRM' => 'JANYLENE A. PALERMO',
            'Mayor' => 'REY T. UY',
            'Head1' => '',
            'Head2' => '',
            'DateIssued' => '2026-01-01',
            'DateIssued2' => '2026-01-01',
            'DatePrepared' => '2026-01-01',
            'Remarks' => '',
        ]);
    }

    $response = $this->getJson(route('appointments.show', [
        'plantCodeId' => $casual->PMID,
        'status' => PlantCodeType::Casual->value,
    ]));

    $response->assertOk()
        ->assertJsonPath('data.id', (string) $casual->PMID)
        ->assertJsonPath('data.plant_code', $casual->PlantCode);
});
