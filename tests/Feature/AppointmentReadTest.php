<?php

use App\Enums\PlantCodeType;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach (['prod_db', 'lms_db'] as $connection) {
        config(["database.connections.{$connection}" => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge($connection);
    }

    foreach (PlantCodeType::cases() as $type) {
        Schema::connection('prod_db')->create((new ($type->modelClass()))->getTable(), function (Blueprint $table): void {
            $table->integer('PMID')->primary();
            foreach (['PlantCode', 'OffCode', 'Office', 'DivCode', 'Divisions', 'SecCode', 'Sections', 'Funds', 'Head1', 'HRM', 'Mayor', 'DateIssued', 'DateIssued2', 'DatePrepared', 'Heading', 'Remarks'] as $column) {
                $table->string($column)->nullable();
            }
        });
    }

    Schema::connection('prod_db')->create('xService', function (Blueprint $table): void {
        $table->integer('PMID')->primary();
        foreach (['PlantCode', 'ControlNo', 'Status', 'Charges', 'Designation', 'Grades', 'Renew', 'FromDate', 'ToDate', 'RateDay', 'RateMon'] as $column) {
            $table->string($column)->nullable();
        }
    });

    Schema::connection('prod_db')->create('xPersonal', function (Blueprint $table): void {
        $table->string('ControlNo')->primary();
        $table->string('Surname');
        $table->string('Firstname');
        $table->string('Middlename')->nullable();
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

    DB::connection('prod_db')->table('libSignatoryBudget')->insert([
        'FName' => 'Budget Officer', 'Position' => 'City Budget Officer',
    ]);

    foreach (PlantCodeType::cases() as $type) {
        foreach ([1, 2, 3] as $id) {
            DB::connection('prod_db')->table((new ($type->modelClass()))->getTable())->insert([
                'PMID' => $id,
                'PlantCode' => "{$type->value}-{$id}",
                'OffCode' => $id === 3 ? 'OTHER' : 'OFF',
                'Office' => $id === 3 ? 'Other Office' : 'Test Office',
                'DivCode' => $id === 2 ? 'DIV2' : 'DIV1',
                'Divisions' => $id === 2 ? 'Division Two' : 'Division One',
                'SecCode' => $id === 2 ? 'SEC2' : 'SEC1',
                'Sections' => $id === 2 ? 'Section Two' : 'Section One',
                'Funds' => 'General Fund',
                'Head1' => 'Appointment Head',
            ]);
        }
    }

    DB::connection('prod_db')->table('xPersonal')->insert([
        ['ControlNo' => 'A', 'Surname' => 'Zulu', 'Firstname' => 'Zoe', 'Middlename' => 'Rose'],
        ['ControlNo' => 'B', 'Surname' => 'Alpha', 'Firstname' => 'Amy', 'Middlename' => null],
    ]);

    $serviceId = 0;
    foreach (PlantCodeType::cases() as $type) {
        foreach ([null, '', '0', 'GENERAL'] as $charge) {
            DB::connection('prod_db')->table('xService')->insert([
                'PMID' => ++$serviceId,
                'PlantCode' => "{$type->value}-1",
                'ControlNo' => $charge === 'GENERAL' ? 'A' : 'B',
                'Status' => $type->value,
                'Charges' => $charge,
                'FromDate' => '2026-01-01',
                'ToDate' => '2026-06-30',
                'RateDay' => '500.00',
                'RateMon' => '11000.00',
            ]);
        }
    }
});

test('appointment index selects status and orders newest first', function (PlantCodeType $type) {
    $this->getJson(route('appointments.index', ['status' => $type->value]))
        ->assertOk()
        ->assertJsonPath('data.*.id', [3, 2, 1])
        ->assertJsonPath('data.*.plant_code', ["{$type->value}-3", "{$type->value}-2", "{$type->value}-1"]);
})->with(PlantCodeType::cases());

test('appointment index filters placement by code or description', function (array $filters, array $ids) {
    $this->getJson(route('appointments.index', ['status' => 'CASUAL', ...$filters]))
        ->assertOk()->assertJsonPath('data.*.id', $ids);
})->with([
    'office code' => [['office' => 'OFF'], [2, 1]],
    'office name' => [['office' => 'Test Office'], [2, 1]],
    'division code' => [['division' => 'DIV2'], [2]],
    'division name' => [['division' => 'Division Two'], [2]],
    'section code' => [['section' => 'SEC2'], [2]],
    'section name' => [['section' => 'Section Two'], [2]],
    'combined' => [['office' => 'OFF', 'division' => 'DIV1', 'section' => 'SEC1'], [1]],
    'conflicting' => [['office' => 'OTHER', 'division' => 'DIV2'], []],
    'no matches' => [['office' => 'Missing'], []],
]);

test('appointment show returns requested status with sorted services', function (PlantCodeType $type) {
    $this->getJson(route('appointments.show', ['plantCodeId' => 1, 'status' => $type->value]))
        ->assertOk()
        ->assertJsonPath('data.id', 1)
        ->assertJsonPath('data.plant_code', "{$type->value}-1")
        ->assertJsonPath('data.department_head', 'Appointment Head')
        ->assertJsonCount(4, 'data.services')
        ->assertJsonPath('data.services.*.fullname1', ['Alpha, Amy ', 'Alpha, Amy ', 'Alpha, Amy ', 'Zulu, Zoe Rose'])
        ->assertJsonPath('data.services.0.period_from_raw', '2026-01-01')
        ->assertJsonPath('data.services.0.period_to_raw', '2026-06-30');
})->with(PlantCodeType::cases());

test('appointment show supports records without services', function (PlantCodeType $type) {
    $this->getJson(route('appointments.show', ['plantCodeId' => 2, 'status' => $type->value]))
        ->assertOk()->assertJsonPath('data.services', []);
})->with(PlantCodeType::cases());

test('appointment show returns not found for missing IDs', function (PlantCodeType $type) {
    $this->getJson(route('appointments.show', ['plantCodeId' => 999, 'status' => $type->value]))
        ->assertNotFound();
})->with(PlantCodeType::cases());

test('appointment reads validate status and charge', function (string $endpoint, array $query, string $field) {
    $this->getJson(route($endpoint, ['plantCodeId' => 1, ...$query]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['appointments.index', 'appointments.show'])->with([
    'missing status' => [[], 'status'],
    'invalid status' => [['status' => 'PERMANENT'], 'status'],
    'array status' => [['status' => ['CASUAL']], 'status'],
    'casual charge' => [['status' => 'CASUAL', 'charge' => 'GENERAL'], 'charge'],
    'array charge' => [['status' => 'CONTRACTUAL', 'charge' => ['GENERAL']], 'charge'],
]);

test('appointment index validates placement filters', function (string $field) {
    $this->getJson(route('appointments.index', ['status' => 'CASUAL', $field => ['invalid']]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['office', 'division', 'section']);

test('appointment reads filter services by charge', function (string $endpoint, PlantCodeType $type) {
    $path = $endpoint === 'appointments.index' ? 'data.0' : 'data';
    $response = $this->getJson(route($endpoint, [
        'plantCodeId' => 1, 'status' => $type->value, 'charge' => 'GENERAL',
    ]))->assertOk()
        ->assertJsonCount(1, "{$path}.services")
        ->assertJsonPath("{$path}.services.0.control_no", 'A')
        ->assertJsonPath("{$path}.charge", 'GENERAL');

    if ($endpoint === 'appointments.index') {
        $response->assertJsonCount(1, 'data');
    }
})->with(['appointments.index', 'appointments.show'])->with([PlantCodeType::Contractual, PlantCodeType::Honorarium]);

test('appointment zero charge selects only uncharged services', function (string $endpoint, PlantCodeType $type) {
    $path = $endpoint === 'appointments.index' ? 'data.0' : 'data';
    $response = $this->getJson(route($endpoint, [
        'plantCodeId' => 1, 'status' => $type->value, 'charge' => '0',
    ]))->assertOk();

    if ($endpoint === 'appointments.index') {
        $response->assertJsonCount(1, 'data');
    }

    $response->assertJsonCount(3, "{$path}.services");
})->with(['appointments.index', 'appointments.show'])->with([PlantCodeType::Contractual, PlantCodeType::Honorarium]);
