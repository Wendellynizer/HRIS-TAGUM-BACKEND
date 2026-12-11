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

    Schema::create('xService', function (Blueprint $table): void {
        $table->integer('PMID')->primary();
        $table->string('Status')->nullable();
        $table->string('Charges')->nullable();
        $table->date('FromDate')->nullable();
        $table->date('ToDate')->nullable();
    });

    DB::table('xService')->insert([
        ['PMID' => 1, 'Status' => 'CONTRACTUAL', 'Charges' => 'PROG - TRAFFIC MANAGEMENT PROGRAM', 'FromDate' => '2026-07-01', 'ToDate' => '2026-12-31'],
        ['PMID' => 2, 'Status' => 'JOB ORDER', 'Charges' => 'PROG - SANITATION PROGRAM', 'FromDate' => '2026-07-01', 'ToDate' => '2026-12-31'],
        ['PMID' => 3, 'Status' => 'CONTRACTUAL', 'Charges' => '', 'FromDate' => '2026-07-01', 'ToDate' => '2026-12-31'],
        ['PMID' => 4, 'Status' => 'CONTRACTUAL', 'Charges' => null, 'FromDate' => '2026-07-01', 'ToDate' => '2026-12-31'],
        ['PMID' => 5, 'Status' => 'HONORARIUM', 'Charges' => 'HON - HEALTH', 'FromDate' => '2026-07-01', 'ToDate' => '2026-12-31'],
        ['PMID' => 6, 'Status' => 'CONTRACTUAL', 'Charges' => 'OLD PROGRAM', 'FromDate' => '2026-01-01', 'ToDate' => '2026-06-30'],
    ]);
});

test('contractualCharges returns distinct non-empty charges for contractual and job order statuses within date range', function () {
    $this->getJson(route('lookups.contractual-charges', [
        'appointment_from' => '2026-07-01',
        'appointment_to' => '2026-12-31',
    ]))
        ->assertOk()
        ->assertExactJson([
            'PROG - SANITATION PROGRAM',
            'PROG - TRAFFIC MANAGEMENT PROGRAM',
        ]);
});
