<?php

use App\Enums\PlantCodeType;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach (['prod_db', 'lms_db'] as $connection) {
        config(["database.connections.{$connection}" => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);
        DB::purge($connection);
    }

    if (DB::getDriverName() === 'sqlite') {
        DB::connection('prod_db')->setPdo(DB::connection()->getPdo());
        DB::connection('prod_db')->setReadPdo(DB::connection()->getReadPdo());
    }

    foreach (PlantCodeType::cases() as $type) {
        $tableName = (new ($type->modelClass()))->getTable();
        Schema::connection('prod_db')->create($tableName, function (Blueprint $table) use ($type): void {
            $table->increments('PMID');
            foreach (['PlantCode', 'OffCode', 'Office', 'DivCode', 'Divisions', 'SecCode', 'Sections', 'FundCode', 'Funds', 'HRM', 'Mayor', 'Head1', 'Head2', 'DateIssued', 'DateIssued2', 'DatePrepared', 'Remarks'] as $column) {
                $table->string($column)->nullable();
            }
            if ($type !== PlantCodeType::Casual) {
                $table->string('Heading')->nullable();
            }
        });
    }

    Schema::create('xService', function (Blueprint $table): void {
        $table->increments('PMID');
        foreach ([
            'ControlNo', 'FromDate', 'ToDate', 'DesigCode', 'Designation', 'StatCode', 'Status',
            'OffCode', 'Office', 'BranCode', 'Branch', 'LVRemarks', 'RateDay', 'RateMon', 'RateYear',
            'SepDate', 'SepCause', 'DivCode', 'Divisions', 'SecCode', 'Sections', 'PlantCode',
            'Renew', 'Grades', 'Steps', 'Charges',
        ] as $column) {
            $table->string($column)->nullable();
        }
        $table->integer('AppCode')->nullable();
    });

    Schema::connection('prod_db')->create('xPersonal', function (Blueprint $table): void {
        $table->string('ControlNo')->primary();
        $table->string('Surname');
        $table->string('Firstname');
        $table->string('MIddlename')->nullable();
    });

    Schema::connection('prod_db')->create('libSignatoryBudget', function (Blueprint $table): void {
        $table->string('FName');
        $table->string('Position');
    });

    Schema::connection('lms_db')->create('tblDepartmentHeads', function (Blueprint $table): void {
        $table->string('office');
        $table->string('full_name');
        $table->string('designation');
    });

    foreach (['yFund', 'yDivision', 'ySection', 'yDesignation'] as $refTable) {
        Schema::connection('prod_db')->create($refTable, function (Blueprint $table): void {
            $table->increments('PMID');
            $table->string('Codes');
            $table->string('Descriptions');
        });
    }

    Schema::create('yOffice', function (Blueprint $table): void {
        $table->increments('PMID');
        $table->string('Codes');
        $table->string('Descriptions');
    });

    DB::connection('prod_db')->table('libSignatoryBudget')->insert([
        'FName' => 'Budget Officer',
        'Position' => 'City Budget Officer',
    ]);

    DB::connection('prod_db')->table('xPersonal')->insert([
        ['ControlNo' => 'EMP-01', 'Surname' => 'Dela Cruz', 'Firstname' => 'Juan', 'MIddlename' => 'A'],
        ['ControlNo' => 'EMP-02', 'Surname' => 'Santos', 'Firstname' => 'Maria', 'MIddlename' => null],
    ]);

    DB::connection('prod_db')->table('yFund')->insert(['Codes' => 'F01', 'Descriptions' => 'GENERAL FUND']);
    DB::table('yOffice')->insert(['Codes' => '08816', 'Descriptions' => 'OFFICE OF THE SANGGUNIANG PANLUNGSOD']);
    DB::connection('prod_db')->table('yDivision')->insert(['Codes' => '00001', 'Descriptions' => 'NONE']);
    DB::connection('prod_db')->table('ySection')->insert(['Codes' => '00001', 'Descriptions' => 'NONE']);
    DB::connection('prod_db')->table('yDesignation')->insert([
        ['Codes' => 'D001', 'Descriptions' => 'CLERK I'],
        ['Codes' => 'D002', 'Descriptions' => 'ADMIN AIDE I'],
    ]);
});

function createAppointmentPayload(array $appointments, array $overrides = []): array
{
    $payload = [
        'status' => PlantCodeType::Casual->value,
        'office_code' => '08816',
        'division_code' => '00001',
        'section_code' => '00001',
        'nature_of_appointment' => 'RENEWAL',
        'fund_code' => 'F01',
        'head' => 'Department Head',
        'hrm' => 'HRM Officer',
        'mayor' => 'City Mayor',
        'date_prepared' => '2026-07-01',
        'date_issued' => '2026-07-01',
        'appointments' => $appointments,
    ];

    return array_replace_recursive($payload, $overrides);
}

test('appointment create stores single casual appointment with GENERAL FUND default charges and closes prior service', function () {
    DB::table('xService')->insert([
        'PMID' => 100,
        'ControlNo' => 'EMP-01',
        'FromDate' => '2026-01-01',
        'ToDate' => '2026-06-30',
        'DesigCode' => 'D001',
        'Designation' => 'CLERK I',
        'StatCode' => '00002',
        'Status' => 'CASUAL',
        'PlantCode' => '08816-00001-00001-01/01/2026-001',
    ]);

    $response = $this->postJson(route('appointments.create'), createAppointmentPayload([
        [
            'control_no' => 'EMP-01',
            'designation' => 'CLERK I',
            'salary_grade' => '1',
            'step' => '2',
            'rate_day' => '550.00',
            'rate_monthly' => '12100.00',
            'rate_yearly' => '145200.00',
            'appointment_period' => ['from' => '2026-07-01', 'to' => '2026-12-31'],
            'separation_date' => '2026-06-30',
            'separation_cause' => 'EXPIRATION OF APPOINTMENT',
        ],
    ]));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonCount(1, 'data.0.services')
        ->assertJsonPath('data.0.services.0.control_no', 'EMP-01');

    $plantCode = $response->json('data.0.plant_code');

    expect(DB::connection('prod_db')->table('xCasual')->where('PlantCode', $plantCode)->count())->toBe(1);

    $createdService = DB::table('xService')
        ->where('PlantCode', $plantCode)
        ->where('ControlNo', 'EMP-01')
        ->first();

    expect($createdService)->not->toBeNull()
        ->and($createdService->Charges)->toBe('GENERAL FUND')
        ->and($createdService->Status)->toBe('CASUAL')
        ->and($createdService->StatCode)->toBe('00002')
        ->and($createdService->Renew)->toBe('RENEWAL');

    $prior = DB::table('xService')->where('PMID', 100)->first();
    expect($prior->ToDate)->toBe('2026-06-29 00:00:00')
        ->and($prior->SepDate)->toBe('2026-06-30 00:00:00')
        ->and($prior->SepCause)->toBe('EXPIRATION OF APPOINTMENT');
});

test('appointment create stores multiple casual appointments in bulk with GENERAL FUND default charges', function () {
    DB::table('xService')->insert([
        'PMID' => 101,
        'ControlNo' => 'EMP-01',
        'FromDate' => '2026-01-01',
        'ToDate' => '2026-06-30',
        'DesigCode' => 'D001',
        'Designation' => 'CLERK I',
        'StatCode' => '00002',
        'Status' => 'CASUAL',
        'PlantCode' => '08816-00001-00001-01/01/2026-001',
    ]);

    $response = $this->postJson(route('appointments.create'), createAppointmentPayload([
        [
            'control_no' => 'EMP-01',
            'designation' => 'CLERK I',
            'salary_grade' => '1',
            'step' => '2',
            'rate_day' => '550.00',
            'rate_monthly' => '12100.00',
            'rate_yearly' => '145200.00',
            'appointment_period' => ['from' => '2026-07-01', 'to' => '2026-12-31'],
            'separation_date' => '2026-06-30',
            'separation_cause' => 'EXPIRATION OF APPOINTMENT',
        ],
        [
            'control_no' => 'EMP-02',
            'designation' => 'ADMIN AIDE I',
            'salary_grade' => '2',
            'step' => '1',
            'rate_day' => '600.00',
            'rate_monthly' => '13200.00',
            'rate_yearly' => '158400.00',
            'appointment_period' => ['from' => '2026-07-01', 'to' => '2026-12-31'],
            'separation_date' => '2026-06-30',
            'separation_cause' => 'EXPIRATION OF APPOINTMENT',
        ],
    ]));

    $response->assertOk()
        ->assertJsonCount(2, 'data.0.services');

    $plantCode = $response->json('data.0.plant_code');
    $services = DB::table('xService')
        ->where('PlantCode', $plantCode)
        ->orderBy('ControlNo')
        ->get();

    expect($services)->toHaveCount(2)
        ->and($services[0]->ControlNo)->toBe('EMP-01')
        ->and($services[0]->Charges)->toBe('GENERAL FUND')
        ->and($services[0]->DesigCode)->toBe('D001')
        ->and($services[1]->ControlNo)->toBe('EMP-02')
        ->and($services[1]->Charges)->toBe('GENERAL FUND')
        ->and($services[1]->DesigCode)->toBe('D002');
});

test('appointment create preserves explicit charge for contractual and prohibits charge for casual', function () {
    $this->postJson(route('appointments.create'), createAppointmentPayload([
        [
            'control_no' => 'EMP-01',
            'designation' => 'CLERK I',
            'salary_grade' => '1',
            'step' => '1',
            'rate_day' => '500.00',
            'rate_monthly' => '11000.00',
            'rate_yearly' => '132000.00',
            'appointment_period' => ['from' => '2026-07-01', 'to' => '2026-12-31'],
            'separation_date' => '2026-06-30',
            'separation_cause' => 'NONE',
        ],
    ], ['charge' => 'SPECIAL FUND']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('charge');

    $response = $this->postJson(route('appointments.create'), createAppointmentPayload([
        [
            'control_no' => 'EMP-01',
            'designation' => 'CLERK I',
            'salary_grade' => '1',
            'step' => '1',
            'rate_day' => '500.00',
            'rate_monthly' => '11000.00',
            'rate_yearly' => '132000.00',
            'appointment_period' => ['from' => '2026-07-01', 'to' => '2026-12-31'],
            'separation_date' => '2026-06-30',
            'separation_cause' => 'NONE',
        ],
    ], [
        'status' => PlantCodeType::Contractual->value,
        'charge' => 'SPECIAL FUND',
    ]));

    $response->assertOk();
    $plantCode = $response->json('data.0.plant_code');

    $service = DB::table('xService')->where('PlantCode', $plantCode)->first();
    expect($service->Charges)->toBe('SPECIAL FUND')
        ->and($service->Renew)->toBe('NEW');
});
