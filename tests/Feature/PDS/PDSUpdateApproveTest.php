<?php

use App\Enums\ApprovalStatus;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\OrganizationUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;

test('approves personal-info update', function () {
    $this->withoutMiddleware();

    // Need a base employee to update
    $employee = PersonalInfo::create([
        'ControlNo' => 'APPR-123',
        'LastName' => 'Old',
    ]);

    $update = PersonalInfoUpdate::create([
        'ControlNo' => 'APPR-123',
        'sessionId' => 1,
        'type' => 'Edit',
        'col' => 'LastName',
        'label' => 'Last Name',
        'Dto' => 'New',
        'status' => ApprovalStatus::Pending->value,
        'RequestDate' => now(),
    ]);

    $response = $this->postJson(route('updates.approve', ['section' => 'personal-info', 'id' => $update->ID]));
    $response->assertStatus(200);

    // Assert update record is accepted
    $this->assertDatabaseHas('tblPDSUpdates', [
        'ID' => $update->ID,
        'status' => ApprovalStatus::Accepted->value,
    ]);

    // Assert actual employee data is updated
    $this->assertDatabaseHas('ypersonalinfo', [
        'ControlNo' => 'APPR-123',
        'LastName' => 'New',
    ]);
});

test('approves generic table insert like children', function () {
    $this->withoutMiddleware();

    $update = ChildUpdate::create([
        'Controlno' => 'APPR-456',
        'ChildName' => 'John Doe',
        'Birthdate' => '2020-01-01',
        'type' => 'ADD',
        'status' => ApprovalStatus::Pending->value,
        'RequestDate' => now(),
    ]);

    $response = $this->postJson(route('updates.approve', ['section' => 'children', 'id' => $update->ID]));
    $response->assertStatus(200);

    // Assert update record is accepted
    $this->assertDatabaseHas('tblPDSUpdatesChild', [
        'ID' => $update->ID,
        'status' => ApprovalStatus::Accepted->value,
    ]);

    // Assert new record created in target table
    $this->assertDatabaseHas('xChildren', [
        'ControlNo' => 'APPR-456',
        'ChildName' => 'John Doe',
        'BirthDate' => '2020-01-01',
    ]);
});

test('returns 400 when approving with invalid id', function () {
    $this->withoutMiddleware();

    $response = $this->postJson(route('updates.approve', ['section' => 'personal-info', 'id' => 'null']));
    $response->assertStatus(400);
});

test('returns 400 when rejecting with invalid id', function () {
    $this->withoutMiddleware();

    $response = $this->postJson(route('updates.reject', ['section' => 'personal-info', 'id' => 'null']));
    $response->assertStatus(400);
});

test('organization update model has ID as primaryKey', function () {
    $orgUpdate = new OrganizationUpdate;
    expect($orgUpdate->getKeyName())->toBe('ID');
});
