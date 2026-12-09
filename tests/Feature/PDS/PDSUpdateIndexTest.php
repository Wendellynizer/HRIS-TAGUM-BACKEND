<?php

use App\Enums\ApprovalStatus;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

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

        $response = $this->getJson(route('updates.index'));

        $response->assertOk();

        $employee = collect($response->json())->firstWhere('control_no', 'IDX-001');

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

        $response = $this->getJson(route('updates.index'));

        $response->assertOk();

        $employee = collect($response->json())->firstWhere('control_no', 'IDX-002');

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
