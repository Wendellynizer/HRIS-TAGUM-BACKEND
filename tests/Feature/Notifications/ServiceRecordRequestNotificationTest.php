<?php

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use App\Notifications\ServiceRecord\ServiceRecordRequestApprovedNotification;
use App\Notifications\ServiceRecord\ServiceRecordRequestRejectedNotification;
use App\Notifications\ServiceRecord\ServiceRecordRequestSubmittedNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->superAdmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
    ]);

    $this->adminUser = HrisUser::factory()->create([
        'role' => UserType::Admin,
    ]);

    $this->person = PersonalInfo::factory()->create([
        'ControlNo' => 'CR-NOTIF-001',
        'Surname' => 'Cruz',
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

    $this->validMappedServiceData = [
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
        'ControlNo' => 'CR-NOTIF-001',
    ];
});

test('admin user submits service record request and superadmin receives database notification', function () {
    Sanctum::actingAs($this->adminUser, ['*']);

    $response = $this->postJson(
        route('service-change-requests.request-add', $this->person),
        $this->validServiceData
    );

    $response->assertCreated();

    $requestId = $response->json('data.id');

    expect($this->superAdmin->notifications()->count())->toBe(1);
    expect($this->adminUser->notifications()->count())->toBe(0);

    $notification = $this->superAdmin->notifications()->first();
    expect($notification->type)->toBe(ServiceRecordRequestSubmittedNotification::class);
    expect($notification->data['title'])->toBe('New Service Record Request');
    expect($notification->data['request_id'])->toBe($requestId);
    expect($notification->data['requested_by'])->toBe($this->adminUser->id);
    expect($notification->data['type'])->toBe(UpdateType::Add->value);

    $this->assertDatabaseHas('hris_notifications', [
        'id' => $notification->id,
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->superAdmin->id,
        'type' => ServiceRecordRequestSubmittedNotification::class,
    ]);
});

test('admin user submits update request and superadmin receives database notification', function () {
    Sanctum::actingAs($this->adminUser, ['*']);

    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'DEV',
        'Designation' => 'Developer',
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
        'Divisions' => 'IT',
        'SecCode' => 'SEC-01',
        'Sections' => 'DEV',
        'Grades' => '12',
        'Steps' => '1',
    ]);

    $response = $this->postJson(
        route('service-change-requests.request-update', $service),
        ['designation' => 'Senior Developer']
    );

    $response->assertCreated();

    $notification = $this->superAdmin->notifications()->first();
    expect($notification)->not->toBeNull();
    expect($notification->type)->toBe(ServiceRecordRequestSubmittedNotification::class);
    expect($notification->data['type'])->toBe(UpdateType::Edit->value);
});

test('admin user submits delete request and superadmin receives database notification', function () {
    Sanctum::actingAs($this->adminUser, ['*']);

    $service = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2023-01-01',
        'ToDate' => '2023-12-31',
        'DesigCode' => 'DEV',
        'Designation' => 'Developer',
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
        'Divisions' => 'IT',
        'SecCode' => 'SEC-01',
        'Sections' => 'DEV',
        'Grades' => '12',
        'Steps' => '1',
    ]);

    $response = $this->postJson(route('service-change-requests.request-delete', $service));

    $response->assertCreated();

    $notification = $this->superAdmin->notifications()->first();
    expect($notification)->not->toBeNull();
    expect($notification->type)->toBe(ServiceRecordRequestSubmittedNotification::class);
    expect($notification->data['type'])->toBe(UpdateType::Delete->value);
});

test('superadmin approves service record request and submitting admin user receives database notification', function () {
    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => $this->validMappedServiceData,
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->adminUser->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);

    Sanctum::actingAs($this->superAdmin, ['*']);

    $response = $this->postJson(route('service-change-requests.approve', $changeRequest));

    $response->assertOk();

    expect($this->adminUser->notifications()->count())->toBe(1);

    $notification = $this->adminUser->notifications()->first();
    expect($notification->type)->toBe(ServiceRecordRequestApprovedNotification::class);
    expect($notification->data['title'])->toBe('Service Record Request Approved');
    expect($notification->data['request_id'])->toBe($changeRequest->id);
    expect($notification->data['reviewed_by'])->toBe($this->superAdmin->id);
    expect($notification->data['status'])->toBe(ApprovalStatus::Accepted->value);

    $this->assertDatabaseHas('hris_notifications', [
        'id' => $notification->id,
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->adminUser->id,
        'type' => ServiceRecordRequestApprovedNotification::class,
    ]);
});

test('superadmin rejects service record request and submitting admin user receives database notification', function () {
    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => $this->validMappedServiceData,
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->adminUser->id,
        'reviewed_by' => null,
        'reviewed_at' => null,
    ]);

    Sanctum::actingAs($this->superAdmin, ['*']);

    $response = $this->postJson(
        route('service-change-requests.reject', $changeRequest),
        ['remarks' => 'Incomplete documentation provided.']
    );

    $response->assertOk();

    expect($this->adminUser->notifications()->count())->toBe(1);

    $notification = $this->adminUser->notifications()->first();
    expect($notification->type)->toBe(ServiceRecordRequestRejectedNotification::class);
    expect($notification->data['title'])->toBe('Service Record Request Rejected');
    expect($notification->data['request_id'])->toBe($changeRequest->id);
    expect($notification->data['reviewed_by'])->toBe($this->superAdmin->id);
    expect($notification->data['status'])->toBe(ApprovalStatus::Rejected->value);
    expect($notification->data['remarks'])->toBe('Incomplete documentation provided.');

    $this->assertDatabaseHas('hris_notifications', [
        'id' => $notification->id,
        'notifiable_type' => HrisUser::class,
        'notifiable_id' => $this->adminUser->id,
        'type' => ServiceRecordRequestRejectedNotification::class,
    ]);
});
