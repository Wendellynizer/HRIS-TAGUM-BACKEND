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

    // Share the default in-memory SQLite connection with prod_db so Service and PlantCode see the same tables.
    if (DB::getDriverName() === 'sqlite') {
        DB::connection('prod_db')->setPdo(DB::connection()->getPdo());
        DB::connection('prod_db')->setReadPdo(DB::connection()->getReadPdo());
    }

    foreach (PlantCodeType::cases() as $type) {
        $tableName = (new ($type->modelClass()))->getTable();
        Schema::connection('prod_db')->create($tableName, function (Blueprint $table) use ($type): void {
            $table->integer('PMID')->primary();
            foreach (['PlantCode', 'OffCode', 'Office', 'DivCode', 'Divisions', 'SecCode', 'Sections', 'FundCode', 'Funds', 'HRM', 'Mayor', 'Head1', 'Head2', 'DateIssued', 'DateIssued2', 'DatePrepared', 'Remarks'] as $column) {
                $table->string($column)->nullable();
            }
            if ($type !== PlantCodeType::Casual) {
                $table->string('Heading')->nullable();
            }
        });
    }

    Schema::create('xService', function (Blueprint $table): void {
        $table->integer('PMID')->primary();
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

    DB::connection('prod_db')->table('yFund')->insert(['Codes' => 'F02', 'Descriptions' => 'SPECIAL FUND']);
    DB::table('yOffice')->insert(['Codes' => '08816', 'Descriptions' => 'NEW OFFICE']);
    DB::connection('prod_db')->table('yDivision')->insert(['Codes' => '00002', 'Descriptions' => 'NEW DIV']);
    DB::connection('prod_db')->table('ySection')->insert(['Codes' => '00003', 'Descriptions' => 'NEW SEC']);
    DB::connection('prod_db')->table('yDesignation')->insert(['Codes' => 'D001', 'Descriptions' => 'CLERK I']);

    foreach (PlantCodeType::cases() as $index => $type) {
        $tableName = (new ($type->modelClass()))->getTable();
        $plantCode = "08816-00001-00001-05/19/2026-00" . ($index + 1);

        DB::connection('prod_db')->table($tableName)->insert([
            'PMID' => $index + 1,
            'PlantCode' => $plantCode,
            'OffCode' => '08816',
            'Office' => 'OLD OFFICE',
            'DivCode' => '00001',
            'Divisions' => 'OLD DIV',
            'SecCode' => '00001',
            'Sections' => 'OLD SEC',
            'FundCode' => 'F01',
            'Funds' => 'GENERAL FUND',
            'HRM' => 'Old HRM',
            'Mayor' => 'Old Mayor',
            'Head1' => 'Old Head',
            'DateIssued' => '2026-05-19 00:00:00',
            'DatePrepared' => '2026-05-18 00:00:00',
        ]);

        $month = 6 + $index;
        $fromDate = sprintf('2026-%02d-01', $month);
        $toDate = sprintf('2026-%02d-28', $month);

        DB::table('xService')->insert([
            'PMID' => ($index * 10) + 1,
            'ControlNo' => 'EMP-01',
            'FromDate' => $fromDate,
            'ToDate' => $toDate,
            'Status' => $type->value,
            'StatCode' => $type->statusCode(),
            'PlantCode' => $plantCode,
        ]);
    }

    // Prior service record for EMP-01 (can be closed via prior_pmid) and external batch for EMP-02
    DB::table('xService')->insert([
        [
            'PMID' => 100,
            'ControlNo' => 'EMP-01',
            'FromDate' => '2026-01-01',
            'ToDate' => '2026-08-15',
            'Status' => 'CASUAL',
            'StatCode' => '00002',
            'PlantCode' => 'PRIOR-001',
        ],
        [
            'PMID' => 200,
            'ControlNo' => 'EMP-02',
            'FromDate' => '2026-10-01',
            'ToDate' => '2026-10-31',
            'Status' => 'CASUAL',
            'StatCode' => '00002',
            'PlantCode' => 'OTHER-BATCH',
        ],
    ]);
});

function updatePayload(PlantCodeType $type, array $overrides = []): array
{
    $index = match ($type) {
        PlantCodeType::Casual => 1,
        PlantCodeType::Contractual => 2,
        PlantCodeType::Honorarium => 3,
    };
    $month = 5 + $index;
    $fromDate = sprintf('2026-%02d-01', $month);
    $toDate = sprintf('2026-%02d-28', $month);

    $payload = [
        'status' => $type->value,
        'plant_code' => "08816-00001-00001-05/19/2026-00{$index}",
        'office_code' => '08816',
        'division_code' => '00002',
        'section_code' => '00003',
        'fund_code' => 'F02',
        'hrm' => 'New HRM',
        'mayor' => 'New Mayor',
        'head' => 'New Head',
        'date_issued' => '2026-05-20',
        'date_prepared' => '2026-05-19',
        'appointments' => [
            [
                'control_no' => 'EMP-01',
                'designation' => 'CLERK I',
                'salary_grade' => '1',
                'step' => '1',
                'rate_day' => 500,
                'rate_monthly' => 11000,
                'rate_yearly' => 132000,
                'appointment_period' => [
                    'from' => $fromDate,
                    'to' => $toDate,
                ],
                'separation_date' => $fromDate,
                'separation_cause' => 'RENEWED',
                'renew' => 'RENEWAL',
                'prior_pmid' => 100,
            ],
        ],
    ];

    if ($type !== PlantCodeType::Casual) {
        $payload['charge'] = 'GENERAL';
    }

    if ($type === PlantCodeType::Contractual) {
        $payload['heading'] = 'CONTRACTUAL HEADING';
    }

    return array_replace_recursive($payload, $overrides);
}

test('appointment update replaces header and services and closes prior service record', function (PlantCodeType $type) {
    $index = match ($type) {
        PlantCodeType::Casual => 1,
        PlantCodeType::Contractual => 2,
        PlantCodeType::Honorarium => 3,
    };
    $oldPlantCode = "08816-00001-00001-05/19/2026-00{$index}";
    $newPlantCode = "08816-00002-00003-05/20/2026-09{$index}";
    $tableName = (new ($type->modelClass()))->getTable();

    $response = $this->postJson(
        route('appointments.update', ['plantCodeId' => $index]),
        updatePayload($type, ['plant_code' => $newPlantCode]),
    );

    $response->assertOk()
        ->assertJsonPath('data.plant_code', $newPlantCode)
        ->assertJsonPath('data.office', 'NEW OFFICE')
        ->assertJsonPath('data.department_head', 'New Head')
        ->assertJsonCount(1, 'data.services')
        ->assertJsonPath('data.services.0.control_no', 'EMP-01');

    if ($type === PlantCodeType::Contractual) {
        $response->assertJsonPath('data.heading', 'CONTRACTUAL HEADING');
    }

    expect(DB::connection('prod_db')->table($tableName)->where('PlantCode', $oldPlantCode)->count())->toBe(0)
        ->and(DB::connection('prod_db')->table($tableName)->where('PlantCode', $newPlantCode)->count())->toBe(1)
        ->and(DB::table('xService')->where('Status', $type->value)->where('PlantCode', $oldPlantCode)->count())->toBe(0);

    $inserted = DB::table('xService')->where('Status', $type->value)->where('PlantCode', $newPlantCode)->first();
    expect($inserted)->not->toBeNull()
        ->and($inserted->StatCode)->toBe($type->statusCode())
        ->and($inserted->BranCode)->toBe('00001')
        ->and($inserted->Branch)->toBe('LGU-TAGUM')
        ->and((int) $inserted->AppCode)->toBe(1)
        ->and($inserted->SepDate)->toBeNull()
        ->and($inserted->SepCause)->toBe('')
        ->and($inserted->Renew)->toBe('RENEWAL')
        ->and($inserted->Charges)->toBe($type === PlantCodeType::Casual ? 'GENERAL FUND' : 'GENERAL');

    $expectedPrevTo = match ($type) {
        PlantCodeType::Casual => '2026-05-31',
        PlantCodeType::Contractual => '2026-06-30',
        PlantCodeType::Honorarium => '2026-07-31',
    };
    $expectedSepDate = match ($type) {
        PlantCodeType::Casual => '2026-06-01',
        PlantCodeType::Contractual => '2026-07-01',
        PlantCodeType::Honorarium => '2026-08-01',
    };

    $prior = DB::table('xService')->where('PMID', 100)->first();
    expect($prior->ToDate)->toBe($expectedPrevTo)
        ->and($prior->SepDate)->toBe($expectedSepDate)
        ->and($prior->SepCause)->toBe('RENEWED');
})->with(PlantCodeType::cases());

test('appointment update rejects date overlap with other batches and rolls back', function () {
    $oldPlantCode = '08816-00001-00001-05/19/2026-001';

    $this->postJson(
        route('appointments.update', ['plantCodeId' => 1]),
        updatePayload(PlantCodeType::Casual, [
            'appointments' => [[
                'control_no' => 'EMP-02',
                'designation' => 'CLERK I',
                'salary_grade' => '1',
                'step' => '1',
                'rate_day' => 500,
                'rate_monthly' => 11000,
                'rate_yearly' => 132000,
                'appointment_period' => [
                    'from' => '2026-10-10',
                    'to' => '2026-10-20',
                ],
                'separation_date' => null,
                'separation_cause' => null,
                'renew' => 'ORIGINAL',
                'prior_pmid' => null,
            ]],
        ]),
    )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('appointments');

    expect(DB::connection('prod_db')->table('xCasual')->where('PlantCode', $oldPlantCode)->value('Office'))
        ->toBe('OLD OFFICE');
});

test('appointment update returns 404 when batch id is missing', function () {
    $this->postJson(
        route('appointments.update', ['plantCodeId' => 999]),
        updatePayload(PlantCodeType::Casual),
    )->assertNotFound();
});

test('appointment update rejects heading on non-contractual batches', function () {
    $this->postJson(
        route('appointments.update', ['plantCodeId' => 1]),
        updatePayload(PlantCodeType::Casual, ['heading' => 'NOT ALLOWED']),
    )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('heading');
});

test('appointment update validates status', function (array $overrides) {
    $payload = updatePayload(PlantCodeType::Casual);
    $payload = array_merge($payload, $overrides);

    $this->postJson(route('appointments.update', ['plantCodeId' => 1]), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
})->with([
    'missing status' => [['status' => null]],
    'invalid status' => [['status' => 'PERMANENT']],
]);

test('appointment index filters batch by plant_code', function () {
    $targetPlantCode = '08816-00001-00001-05/19/2026-001';

    $this->getJson(route('appointments.index', [
        'status' => PlantCodeType::Casual->value,
        'plant_code' => $targetPlantCode,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.plant_code', $targetPlantCode);
});

test('appointment update supports adding/removing employees and auto-closes prior service without plant_code or prior_pmid', function () {
    $existingPlantCode = '08816-00001-00001-05/19/2026-001';
    $payload = updatePayload(PlantCodeType::Casual, [
        'nature_of_appointment' => 'RENEWAL',
        'appointments' => [[
            'control_no' => 'EMP-02',
            'designation' => 'CLERK I',
            'salary_grade' => '3',
            'step' => '2',
            'rate_day' => 600,
            'rate_monthly' => 13200,
            'rate_yearly' => 158400,
            'appointment_period' => [
                'from' => '2026-11-01',
                'to' => '2026-11-30',
            ],
            'separation_date' => '2026-10-31',
            'separation_cause' => 'EXPIRATION OF APPOINTMENT',
            'renew' => null,
            'prior_pmid' => null,
        ]],
    ]);
    unset($payload['plant_code']);

    $response = $this->postJson(route('appointments.update', ['plantCodeId' => 1]), $payload);

    $response->assertOk()
        ->assertJsonPath('data.plant_code', $existingPlantCode)
        ->assertJsonCount(1, 'data.services')
        ->assertJsonPath('data.services.0.control_no', 'EMP-02');

    expect(DB::table('xService')->where('PlantCode', $existingPlantCode)->where('ControlNo', 'EMP-01')->count())->toBe(0);

    $inserted = DB::table('xService')->where('PlantCode', $existingPlantCode)->where('ControlNo', 'EMP-02')->first();
    expect($inserted)->not->toBeNull()
        ->and($inserted->Renew)->toBe('RENEWAL')
        ->and($inserted->Grades)->toBe('3')
        ->and($inserted->Steps)->toBe('2')
        ->and($inserted->Charges)->toBe('GENERAL FUND');

    $emp2Prior = DB::table('xService')->where('PlantCode', 'OTHER-BATCH')->where('ControlNo', 'EMP-02')->first();
    expect($emp2Prior->ToDate)->toBe('2026-10-30')
        ->and($emp2Prior->SepDate)->toBe('2026-10-31')
        ->and($emp2Prior->SepCause)->toBe('EXPIRATION OF APPOINTMENT');
});
