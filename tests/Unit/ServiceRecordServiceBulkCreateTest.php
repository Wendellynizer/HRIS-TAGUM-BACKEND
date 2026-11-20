<?php

use App\Repositories\ServiceChangeRequestRepository;
use App\Repositories\ServiceRecordRepository;
use App\Services\ServiceRecordService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class);

test('createBulkServiceRecords returns 0 when records array is empty', function () {
    $repository = Mockery::mock(ServiceRecordRepository::class);
    $repository->shouldNotReceive('createMany');

    $changeRequestRepository = Mockery::mock(ServiceChangeRequestRepository::class);
    DB::shouldReceive('transaction')->never();

    $service = new ServiceRecordService($repository, $changeRequestRepository);
    $result = $service->createBulkServiceRecords([]);

    expect($result)->toBe(0);
});

test('createBulkServiceRecords passes records as-is inside transaction when controlNo is omitted', function () {
    $records = [
        ['ControlNo' => 'CN-001', 'Designation' => 'Clerk'],
        ['ControlNo' => 'CN-002', 'Designation' => 'Analyst'],
    ];

    $repository = Mockery::mock(ServiceRecordRepository::class);
    $repository->shouldReceive('createMany')
        ->once()
        ->with($records)
        ->andReturn(2);

    $changeRequestRepository = Mockery::mock(ServiceChangeRequestRepository::class);

    DB::shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn (Closure $callback) => $callback());

    $service = new ServiceRecordService($repository, $changeRequestRepository);
    $result = $service->createBulkServiceRecords($records);

    expect($result)->toBe(2);
});

test('createBulkServiceRecords applies controlNo to each record when provided', function () {
    $records = [
        ['Designation' => 'Clerk'],
        ['ControlNo' => 'OTHER', 'Designation' => 'Analyst'],
    ];

    $mappedRecords = [
        ['Designation' => 'Clerk', 'ControlNo' => 'CN-999'],
        ['ControlNo' => 'CN-999', 'Designation' => 'Analyst'],
    ];

    $repository = Mockery::mock(ServiceRecordRepository::class);
    $repository->shouldReceive('createMany')
        ->once()
        ->with($mappedRecords)
        ->andReturn(2);

    $changeRequestRepository = Mockery::mock(ServiceChangeRequestRepository::class);

    DB::shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn (Closure $callback) => $callback());

    $service = new ServiceRecordService($repository, $changeRequestRepository);
    $result = $service->createBulkServiceRecords($records, 'CN-999');

    expect($result)->toBe(2);
});
