<?php

use App\Enums\ApprovalStatus;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

function findPendingEmployee($test, string $controlNo): ?array
{
    $cursor = null;

    do {
        $params = ['per_page' => 100];
        if ($cursor !== null) {
            $params['cursor'] = $cursor;
        }

        $response = $test->getJson(route('updates.index', $params));
        $response->assertOk();

        $employee = collect($response->json('data'))->firstWhere('control_no', $controlNo);
        if ($employee !== null) {
            return $employee;
        }

        $cursor = $response->json('next_cursor');
    } while ($cursor !== null);

    return null;
}

test('index returns days from earliest pending request date up to now', function () {
    $this->withoutMiddleware();

    Carbon::setTestNow(Carbon::parse('2026-11-27 14:30:00'));

    try {
        PersonalInfo::create([
            'ControlNo' => 'IDX-001',
            'Surname' => 'Doe',
            'Firstname' => 'Jane',
            'MIddlename' => 'A',
            'Pics' => 'pds/photos/idx-001.jpg',
        ]);

        Service::create([
            'ControlNo' => 'IDX-001',
            'FromDate' => '2025-01-01',
            'ToDate' => '2025-12-31',
            'DesigCode' => '00171',
            'Designation' => 'ADMINISTRATIVE AIDE I',
            'StatCode' => '',
            'Status' => 'CASUAL',
            'OffCode' => '08816',
            'Office' => 'OFFICE OF THE CITY MAYOR',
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

        // Accepted record with earlier date should be ignored
        PersonalInfoUpdate::create([
            'ControlNo' => 'IDX-001',
            'sessionId' => 1,
            'type' => 'Edit',
            'col' => 'Firstname',
            'label' => 'First Name',
            'Dto' => 'Janet',
            'status' => ApprovalStatus::Accepted->value,
            'RequestDate' => '2026-11-01',
        ]);

        PersonalInfoUpdate::create([
            'ControlNo' => 'IDX-001',
            'sessionId' => 1,
            'type' => 'Edit',
            'col' => 'Surname',
            'label' => 'Surname',
            'Dto' => 'Smith',
            'status' => ApprovalStatus::Pending->value,
            'RequestDate' => '2026-11-24',
        ]);

        ChildUpdate::create([
            'img' => '',
            'Controlno' => 'IDX-001',
            'ChildName' => 'Baby Doe',
            'Birthdate' => '2022-05-01',
            'type' => 'ADD',
            'status' => ApprovalStatus::Pending->value,
            'RequestDate' => '2026-11-20',
            'remarks' => '',
        ]);

        $employee = findPendingEmployee($this, 'IDX-001');

        expect($employee)->not->toBeNull()
            ->and($employee['profile_pic'])->toBe(Storage::disk('public')->url('pds/photos/idx-001.jpg'))
            ->and($employee['office'])->toBe('OFFICE OF THE CITY MAYOR')
            ->and($employee['oldest_request_date'])->toBe('2026-11-20')
            ->and($employee['aging_in_days'])->toBe(7)
            ->and($employee['pending_count'])->toBe(2);
    } finally {
        Carbon::setTestNow();
    }
});

test('index returns zero days when earliest pending request date is today', function () {
    $this->withoutMiddleware();

    Carbon::setTestNow(Carbon::parse('2026-11-27 23:00:00'));

    try {
        PersonalInfo::create([
            'ControlNo' => 'IDX-002',
            'Surname' => 'Roe',
            'Firstname' => 'John',
            'MIddlename' => '',
        ]);

        PersonalInfoUpdate::create([
            'ControlNo' => 'IDX-002',
            'sessionId' => 1,
            'type' => 'Edit',
            'col' => 'Surname',
            'label' => 'Surname',
            'Dto' => 'Row',
            'status' => ApprovalStatus::Pending->value,
            'RequestDate' => '2026-11-27',
        ]);

        $employee = findPendingEmployee($this, 'IDX-002');

        expect($employee)->not->toBeNull()
            ->and($employee['profile_pic'])->toBeNull()
            ->and($employee['office'])->toBeNull()
            ->and($employee['oldest_request_date'])->toBe('2026-11-27')
            ->and($employee['aging_in_days'])->toBe(0)
            ->and($employee['pending_count'])->toBe(1);
    } finally {
        Carbon::setTestNow();
    }
});

test('index cursor paginates pending employees', function () {
    $this->withoutMiddleware();

    foreach (['IDX-C1' => 'Aaa', 'IDX-C2' => 'Aab'] as $controlNo => $surname) {
        PersonalInfo::create([
            'ControlNo' => $controlNo,
            'Surname' => $surname,
            'Firstname' => 'Test',
            'MIddlename' => '',
        ]);

        PersonalInfoUpdate::create([
            'ControlNo' => $controlNo,
            'sessionId' => 1,
            'type' => 'Edit',
            'col' => 'Surname',
            'label' => 'Surname',
            'Dto' => $surname,
            'status' => ApprovalStatus::Pending->value,
            'RequestDate' => '2026-11-27',
        ]);
    }

    $page1 = $this->getJson(route('updates.index', ['per_page' => 1]));

    $page1->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data', 'per_page', 'next_cursor', 'prev_cursor']);

    $nextCursor = $page1->json('next_cursor');
    expect($nextCursor)->not->toBeNull();

    $page2 = $this->getJson(route('updates.index', ['per_page' => 1, 'cursor' => $nextCursor]));

    $page2->assertOk()->assertJsonCount(1, 'data');
    expect($page2->json('data.0.control_no'))->not->toBe($page1->json('data.0.control_no'));
});
