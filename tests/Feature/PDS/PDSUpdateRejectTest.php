<?php

use App\Enums\ApprovalStatus;
use App\Models\PDSUpdate\PersonalInfoUpdate;

test('rejects with remarks', function () {
    $this->withoutMiddleware();

    $update = PersonalInfoUpdate::create([
        'ControlNo' => '12345',
        'sessionId' => 1,
        'type' => 'Edit',
        'col' => 'test',
        'label' => 'test',
        'Dto' => 'new value',
        'status' => ApprovalStatus::Pending->value,
        'RequestDate' => now(),
    ]);

    $response = $this->postJson(route('updates.reject', ['section' => 'personal-info', 'id' => $update->ID]), [
        'remarks' => 'Not valid',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('tblPDSUpdates', [
        'ID' => $update->ID,
        'status' => ApprovalStatus::Rejected->value,
        'remarks' => 'Not valid',
    ]);
});

test('rejects without remarks', function () {
    $this->withoutMiddleware();

    $update = PersonalInfoUpdate::create([
        'ControlNo' => '12345',
        'sessionId' => 2,
        'type' => 'Edit',
        'col' => 'test',
        'label' => 'test',
        'Dto' => 'new value',
        'status' => ApprovalStatus::Pending->value,
        'RequestDate' => now(),
    ]);

    $response = $this->postJson(route('updates.reject', ['section' => 'personal-info', 'id' => $update->ID]));

    $response->assertStatus(200);
    $this->assertDatabaseHas('tblPDSUpdates', [
        'ID' => $update->ID,
        'status' => ApprovalStatus::Rejected->value,
        'remarks' => null,
    ]);
});
