<?php

use App\Enums\PlantCodeType;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['database.connections.prod_db' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]]);
    DB::purge('prod_db');

    if (DB::getDriverName() === 'sqlite') {
        Schema::create('xService', function (Blueprint $table): void {
            $table->integer('PMID')->primary();
            foreach (['PlantCode', 'ControlNo', 'Status'] as $column) {
                $table->string($column)->nullable();
            }
        });
    }

    foreach (PlantCodeType::cases() as $type) {
        Schema::connection('prod_db')->create((new ($type->modelClass()))->getTable(), function (Blueprint $table): void {
            $table->integer('PMID')->primary();
            $table->string('PlantCode')->nullable();
        });
    }

    $serviceId = 0;
    foreach (PlantCodeType::cases() as $index => $type) {
        $table = (new ($type->modelClass()))->getTable();
        DB::connection('prod_db')->table($table)->insert([
            ['PMID' => 1, 'PlantCode' => "{$type->value}-1"],
            ['PMID' => 2, 'PlantCode' => "{$type->value}-2"],
        ]);

        DB::table('xService')->insert([
            ['PMID' => ++$serviceId, 'PlantCode' => "{$type->value}-1", 'ControlNo' => "C{$index}1", 'Status' => $type->value],
            ['PMID' => ++$serviceId, 'PlantCode' => "{$type->value}-1", 'ControlNo' => "C{$index}2", 'Status' => $type->value],
            ['PMID' => ++$serviceId, 'PlantCode' => "{$type->value}-1", 'ControlNo' => "C{$index}3", 'Status' => 'PERMANENT'],
            ['PMID' => ++$serviceId, 'PlantCode' => "{$type->value}-2", 'ControlNo' => "C{$index}4", 'Status' => $type->value],
        ]);
    }
});

test('appointment destroy deletes batch services and plant code by id', function (PlantCodeType $type) {
    $plantCode = "{$type->value}-1";
    $table = (new ($type->modelClass()))->getTable();

    $this->postJson(route('appointments.destroy', ['plantCodeId' => 1]), [
        'status' => $type->value,
    ])
        ->assertOk()
        ->assertJson([
            'message' => 'Appointment batch deleted successfully.',
            'deleted_services' => 2,
            'deleted_plant_codes' => 1,
        ]);

    expect(DB::table('xService')->where('Status', $type->value)->where('PlantCode', $plantCode)->count())->toBe(0)
        ->and(DB::table('xService')->where('Status', 'PERMANENT')->where('PlantCode', $plantCode)->count())->toBe(1)
        ->and(DB::table('xService')->where('Status', $type->value)->where('PlantCode', "{$type->value}-2")->count())->toBe(1)
        ->and(DB::connection('prod_db')->table($table)->where('PMID', 1)->count())->toBe(0)
        ->and(DB::connection('prod_db')->table($table)->where('PMID', 2)->count())->toBe(1);
})->with(PlantCodeType::cases());

test('appointment destroy supports plant codes without services', function (PlantCodeType $type) {
    $table = (new ($type->modelClass()))->getTable();
    DB::table('xService')->where('Status', $type->value)->where('PlantCode', "{$type->value}-2")->delete();

    $this->postJson(route('appointments.destroy', ['plantCodeId' => 2]), [
        'status' => $type->value,
    ])
        ->assertOk()
        ->assertJson([
            'deleted_services' => 0,
            'deleted_plant_codes' => 1,
        ]);

    expect(DB::connection('prod_db')->table($table)->where('PMID', 2)->count())->toBe(0);
})->with(PlantCodeType::cases());

test('appointment destroy returns not found for missing IDs', function (PlantCodeType $type) {
    $this->postJson(route('appointments.destroy', ['plantCodeId' => 999]), [
        'status' => $type->value,
    ])->assertNotFound();
})->with(PlantCodeType::cases());

test('appointment destroy validates status', function (array $payload) {
    $this->postJson(route('appointments.destroy', ['plantCodeId' => 1]), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
})->with([
    'missing status' => [[]],
    'invalid status' => [['status' => 'PERMANENT']],
    'array status' => [['status' => ['CASUAL']]],
]);
