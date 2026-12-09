<?php

use App\Enums\ApprovalStatus;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;
use Carbon\Carbon;

test('index returns days from earliest pending request date up to now', function () {
    $this->withoutMiddleware();

    Carbon::setTestNow(Carbon::parse('2026-11-27 14:30:00'));

    try {
        PersonalInfo::create([
            'ControlNo' => 'IDX-001',
            'Surname' => 'Doe',
            'Firstname' => 'Jane',
            'MIddlename' => 'A',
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
            ->and($employee['aging_in_days'])->toBe(0)
            ->and($employee['pending_count'])->toBe(1);
    } finally {
        Carbon::setTestNow();
    }
});
