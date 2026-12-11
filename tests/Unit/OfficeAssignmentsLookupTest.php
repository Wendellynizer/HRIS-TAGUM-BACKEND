<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ],
    ]);
    DB::purge('sqlite');

    Schema::create('xContractual', function (Blueprint $table): void {
        $table->integer('PMID')->primary();
        $table->string('Heading')->nullable();
    });

    Schema::create('xHonorarium', function (Blueprint $table): void {
        $table->integer('PMID')->primary();
        $table->string('Heading')->nullable();
    });

    DB::table('xContractual')->insert([
        ['PMID' => 1, 'Heading' => 'City Mayor Office'],
        ['PMID' => 2, 'Heading' => '  Zulu Office  '],
        ['PMID' => 3, 'Heading' => 'City Mayor Office'],
        ['PMID' => 4, 'Heading' => ''],
        ['PMID' => 5, 'Heading' => null],
        ['PMID' => 6, 'Heading' => '   '],
    ]);

    DB::table('xHonorarium')->insert([
        ['PMID' => 1, 'Heading' => 'City Health Office'],
        ['PMID' => 2, 'Heading' => 'Zulu Office'],
        ['PMID' => 3, 'Heading' => ''],
        ['PMID' => 4, 'Heading' => null],
    ]);
});

test('officeAssignments returns union of contractual and honorarium headings when status is omitted', function () {
    $this->getJson(route('lookups.office-assignments'))
        ->assertOk()
        ->assertExactJson([
            'City Health Office',
            'City Mayor Office',
            'Zulu Office',
        ]);
});

test('officeAssignments filters by status', function (string $status, array $expected) {
    $this->getJson(route('lookups.office-assignments', ['status' => $status]))
        ->assertOk()
        ->assertExactJson($expected);
})->with([
    'contractual' => ['CONTRACTUAL', ['City Mayor Office', 'Zulu Office']],
    'honorarium' => ['HONORARIUM', ['City Health Office', 'Zulu Office']],
    'casual' => ['CASUAL', []],
]);

test('officeAssignments rejects invalid status', function () {
    $this->getJson(route('lookups.office-assignments', ['status' => 'PERMANENT']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});
