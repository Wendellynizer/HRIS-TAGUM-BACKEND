<?php

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
    ]);

    $this->user = HrisUser::factory()->create([
        'role' => UserType::Admin,
    ]);

    $this->person = PersonalInfo::factory()->create([
        'ControlNo' => 'CR-TEST-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
    ]);

    $this->validServiceData = [
        'from_date' => '2024-01-01',
        'to_date' => '2024-12-31',
        'designation_code' => 'DEV',
        'designation' => 'Software Developer',
        'status_code' => 'REG',
        'status' => 'Regular',
        'office_code' => 'IT',
        'office' => 'IT Office',
        'branch_code' => 'BR-01',
        'branch' => 'Main Branch',
        'lv_remarks' => 'None',
        'rate_day' => '1000.00',
        'rate_month' => '22000.00',
        'rate_year' => '264000.00',
        'separation_date' => null,
        'separation_cause' => null,
        'app_code' => 1,
        'division_code' => 'DIV-01',
        'division' => 'Technology Division',
        'section_code' => 'SEC-01',
        'section' => 'Development Section',
        'plant_code' => 'PL-01',
        'renew' => 'No',
        'grade' => '12',
        'step' => '1',
        'charges' => 'General Fund',
    ];
});

test('requestAdd creates change request with requested_by set to authenticated user', function () {
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->postJson(
        route('service-change-requests.request-add', $this->person),
        $this->validServiceData
    );

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'New service record request has been submitted.',
        ]);

    $requestId = $response->json('data.id');
    expect($requestId)->not->toBeNull();

    $this->assertDatabaseHas('tblServiceChangeRequest', [
        'id' => $requestId,
        'control_no' => $this->person->ControlNo,
        'type' => UpdateType::Add->value,
        'status' => ApprovalStatus::Pending->value,
        'requested_by' => $this->user->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);
});

test('requestUpdate creates change request with requested_by set to authenticated user', function () {
    Sanctum::actingAs($this->user, ['*']);

    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->postJson(
        route('service-change-requests.request-update', $service),
        [
            'designation' => 'Lead Engineer',
            'rate_month' => '35000.00',
        ]
    );

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'Service record update request has been submitted.',
        ]);

    $requestId = $response->json('data.id');

    $this->assertDatabaseHas('tblServiceChangeRequest', [
        'id' => $requestId,
        'service_id' => $service->PMID,
        'control_no' => $this->person->ControlNo,
        'type' => UpdateType::Edit->value,
        'status' => ApprovalStatus::Pending->value,
        'requested_by' => $this->user->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);
});

test('requestDelete creates change request with requested_by set to authenticated user', function () {
    Sanctum::actingAs($this->user, ['*']);

    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'ENG',
        'Designation' => 'Civil Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 2,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->postJson(
        route('service-change-requests.request-delete', $service)
    );

    $response->assertCreated()
        ->assertJson([
            'success' => true,
            'message' => 'Service record delete request has been submitted.',
        ]);

    $requestId = $response->json('data.id');

    $this->assertDatabaseHas('tblServiceChangeRequest', [
        'id' => $requestId,
        'service_id' => $service->PMID,
        'control_no' => $this->person->ControlNo,
        'type' => UpdateType::Delete->value,
        'status' => ApprovalStatus::Pending->value,
        'requested_by' => $this->user->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);
});

test('approve sets reviewed_by and reviewed_at properly', function () {
    Sanctum::actingAs($this->admin, ['*']);

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => [
            'FromDate' => '2024-01-01',
            'ToDate' => '2024-12-31',
            'DesigCode' => 'DEV',
            'Designation' => 'Software Developer',
            'StatCode' => 'REG',
            'Status' => 'Regular',
            'OffCode' => 'IT',
            'Office' => 'IT Office',
            'BranCode' => 'BR-01',
            'Branch' => 'Main Branch',
            'RateDay' => 1000.00,
            'RateMon' => 22000.00,
            'RateYear' => 264000.00,
            'AppCode' => 1,
            'DivCode' => 'DIV-01',
            'Divisions' => 'Technology Division',
            'SecCode' => 'SEC-01',
            'Sections' => 'Development Section',
            'Grades' => '12',
            'Steps' => '1',
            'ControlNo' => $this->person->ControlNo,
        ],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);

    $response = $this->postJson(
        route('service-change-requests.approve', $changeRequest)
    );

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Service Record change request approved successfully.',
        ]);

    $changeRequest->refresh();
    expect($changeRequest->status)->toBe(ApprovalStatus::Accepted);
    expect($changeRequest->reviewed_by)->toEqual($this->admin->id);
    expect($changeRequest->reviewed_at)->not->toBeNull();
});

test('reject sets reviewed_by and reviewed_at properly', function () {
    Sanctum::actingAs($this->admin, ['*']);

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => [
            'Designation' => 'Software Developer',
        ],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);

    $response = $this->postJson(
        route('service-change-requests.reject', $changeRequest),
        ['remarks' => 'Incomplete documents']
    );

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Service Record change request rejected successfully.',
        ]);

    $changeRequest->refresh();
    expect($changeRequest->status)->toBe(ApprovalStatus::Rejected);
    expect($changeRequest->remarks)->toBe('Incomplete documents');
    expect($changeRequest->reviewed_by)->toEqual($this->admin->id);
    expect($changeRequest->reviewed_at)->not->toBeNull();
});
