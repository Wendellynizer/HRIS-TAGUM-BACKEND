<?php

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use App\Services\ServiceChangeRequestService;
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

test('approve with edit type updates existing service record', function () {
    Sanctum::actingAs($this->admin, ['*']);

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

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => $service->PMID,
        'type' => UpdateType::Edit,
        'old_values' => ['Designation' => 'Civil Engineer'],
        'new_values' => ['Designation' => 'Senior Civil Engineer'],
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

    $service->refresh();
    expect($service->Designation)->toBe('Senior Civil Engineer');
});

test('approve with delete type deletes existing service record and nulls service_id', function () {
    Sanctum::actingAs($this->admin, ['*']);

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

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => $service->PMID,
        'type' => UpdateType::Delete,
        'old_values' => $service->getAttributes(),
        'new_values' => null,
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
    expect($changeRequest->service_id)->toBeNull();
    expect($changeRequest->reviewed_by)->toEqual($this->admin->id);

    $this->assertDatabaseMissing('xService', [
        'PMID' => $service->PMID,
    ]);
});

test('cannot approve or reject an already processed request', function () {
    Sanctum::actingAs($this->admin, ['*']);

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => ['Designation' => 'Developer'],
        'status' => ApprovalStatus::Accepted,
        'requested_by' => $this->user->id,
        'reviewed_by' => $this->admin->id,
        'reviewed_at' => now(),
    ]);

    $this->postJson(route('service-change-requests.approve', $changeRequest))
        ->assertStatus(422);

    $this->postJson(route('service-change-requests.reject', $changeRequest), ['remarks' => 'test'])
        ->assertStatus(422);
});

test('resource returns requested_by with user full name and reviewed_by with full name', function () {
    $this->user->update([
        'firstname' => 'Alice',
        'lastname' => 'Requester',
    ]);
    $this->admin->update([
        'firstname' => 'Bob',
        'lastname' => 'Reviewer',
    ]);

    Sanctum::actingAs($this->admin, ['*']);

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => ['Designation' => 'Developer'],
        'status' => ApprovalStatus::Accepted,
        'requested_by' => $this->user->id,
        'reviewed_by' => $this->admin->id,
        'reviewed_at' => now(),
    ]);

    $response = $this->getJson(route('service-change-requests.show', $changeRequest));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'data' => [
                'requested_by' => [
                    'id' => $this->user->id,
                    'name' => 'Alice Requester',
                ],
                'reviewed_by' => [
                    'id' => $this->admin->id,
                    'name' => 'Bob Reviewer',
                ],
            ],
        ]);
});

test('direct service deletion is blocked if pending change request exists', function () {
    Sanctum::actingAs($this->admin, ['*']);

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

    ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => $service->PMID,
        'type' => UpdateType::Edit,
        'old_values' => ['Designation' => 'Civil Engineer'],
        'new_values' => ['Designation' => 'Senior Engineer'],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
    ]);

    $response = $this->postJson(route('service-records.services.destroy', $service));

    $response->assertStatus(422);
    $this->assertDatabaseHas('xService', ['PMID' => $service->PMID]);
});

test('direct service deletion nulls service_id on historical change requests without deleting them', function () {
    Sanctum::actingAs($this->admin, ['*']);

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

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => $service->PMID,
        'type' => UpdateType::Edit,
        'old_values' => ['Designation' => 'Civil Engineer'],
        'new_values' => ['Designation' => 'Senior Engineer'],
        'status' => ApprovalStatus::Accepted,
        'requested_by' => $this->user->id,
        'reviewed_by' => $this->admin->id,
        'reviewed_at' => now(),
    ]);

    $response = $this->postJson(route('service-records.services.destroy', $service));

    $response->assertOk();
    $this->assertDatabaseMissing('xService', ['PMID' => $service->PMID]);

    $changeRequest->refresh();
    expect($changeRequest->service_id)->toBeNull();
    expect($changeRequest->status)->toBe(ApprovalStatus::Accepted);
});

test('approving edit request when target service is missing throws 422', function () {
    Sanctum::actingAs($this->admin, ['*']);

    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Edit,
        'old_values' => ['Designation' => 'Civil Engineer'],
        'new_values' => ['Designation' => 'Senior Engineer'],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
    ]);

    $response = $this->postJson(route('service-change-requests.approve', $changeRequest));

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'Target service record no longer exists.',
        ]);
});

test('user can list their owned change requests', function () {
    Sanctum::actingAs($this->user, ['*']);

    ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => ['Designation' => 'User Request 1'],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
    ]);

    ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => ['Designation' => 'Other Admin Request'],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->admin->id,
    ]);

    $response = $this->getJson(route('service-change-requests.owned'));

    $response->assertOk();
    $data = $response->json('data');
    expect(count($data))->toBe(1);
    expect($data[0]['requested_by']['id'])->toEqual($this->user->id);
});

test('cancelRequest marks pending request as rejected with cancellation note', function () {
    $changeRequest = ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => ['Designation' => 'User Request'],
        'status' => ApprovalStatus::Pending,
        'requested_by' => $this->user->id,
    ]);

    $service = app(ServiceChangeRequestService::class);
    $cancelled = $service->cancelRequest($changeRequest, $this->user->id);

    expect($cancelled->status)->toBe(ApprovalStatus::Rejected);
    expect($cancelled->remarks)->toBe('Request cancelled by submitter.');
    expect($cancelled->reviewed_by)->toEqual($this->user->id);
});

test('index eager loads requestedBy and reviewedBy relations', function () {
    $this->user->update([
        'firstname' => 'Alice',
        'lastname' => 'Requester',
    ]);
    $this->admin->update([
        'firstname' => 'Bob',
        'lastname' => 'Reviewer',
    ]);

    Sanctum::actingAs($this->admin, ['*']);

    ServiceChangeRequest::create([
        'control_no' => $this->person->ControlNo,
        'service_id' => null,
        'type' => UpdateType::Add,
        'old_values' => null,
        'new_values' => ['Designation' => 'Dev 1'],
        'status' => ApprovalStatus::Accepted,
        'requested_by' => $this->user->id,
        'reviewed_by' => $this->admin->id,
        'reviewed_at' => now(),
    ]);

    $response = $this->getJson(route('service-change-requests.index'));

    $response->assertOk();
    $item = $response->json('data.0');
    expect($item['requested_by']['name'])->toBe('Alice Requester');
    expect($item['reviewed_by']['name'])->toBe('Bob Reviewer');
});

test('requestAdd allows multiple add requests for same employee even when one is pending', function () {
    Sanctum::actingAs($this->user, ['*']);

    $firstResponse = $this->postJson(
        route('service-change-requests.request-add', $this->person),
        $this->validServiceData
    );
    $firstResponse->assertCreated();

    $secondResponse = $this->postJson(
        route('service-change-requests.request-add', $this->person),
        [
            ...$this->validServiceData,
            'designation' => 'Senior Developer',
        ]
    );
    $secondResponse->assertCreated();
});

test('requestUpdate is prevented when target service already has a pending change request', function () {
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

    $firstResponse = $this->postJson(
        route('service-change-requests.request-update', $service),
        ['designation' => 'Lead Engineer']
    );
    $firstResponse->assertCreated();

    $secondResponse = $this->postJson(
        route('service-change-requests.request-update', $service),
        ['designation' => 'Principal Engineer']
    );
    $secondResponse->assertStatus(422)
        ->assertJson([
            'message' => 'This service record has a pending change request.',
        ]);
});

test('requestUpdate on service 2 is allowed even when service 1 has a pending change request', function () {
    Sanctum::actingAs($this->user, ['*']);

    $service1 = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2021-01-01',
        'ToDate' => '2021-12-31',
        'DesigCode' => 'ENG1',
        'Designation' => 'Junior Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1000.00,
        'RateMon' => 22000.00,
        'RateYear' => 264000.00,
        'AppCode' => 1,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '12',
        'Steps' => '1',
    ]);

    $service2 = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2022-01-01',
        'ToDate' => '2022-12-31',
        'DesigCode' => 'ENG2',
        'Designation' => 'Mid Engineer',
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
        'Grades' => '14',
        'Steps' => '1',
    ]);

    $response1 = $this->postJson(
        route('service-change-requests.request-update', $service1),
        ['designation' => 'Senior Junior Engineer']
    );
    $response1->assertCreated();

    $response2 = $this->postJson(
        route('service-change-requests.request-update', $service2),
        ['designation' => 'Senior Mid Engineer']
    );
    $response2->assertCreated();
});

test('requestDelete does not block another delete or update on other records', function () {
    Sanctum::actingAs($this->user, ['*']);

    $service1 = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2021-01-01',
        'ToDate' => '2021-12-31',
        'DesigCode' => 'ENG1',
        'Designation' => 'Junior Engineer',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'ENG-OFF',
        'Office' => 'Engineering Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1000.00,
        'RateMon' => 22000.00,
        'RateYear' => 264000.00,
        'AppCode' => 1,
        'DivCode' => 'ENG-DIV',
        'Divisions' => 'Engineering',
        'SecCode' => 'ROAD-SEC',
        'Sections' => 'Roads',
        'Grades' => '12',
        'Steps' => '1',
    ]);

    $service2 = Service::create([
        'ControlNo' => $this->person->ControlNo,
        'FromDate' => '2022-01-01',
        'ToDate' => '2022-12-31',
        'DesigCode' => 'ENG2',
        'Designation' => 'Mid Engineer',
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
        'Grades' => '14',
        'Steps' => '1',
    ]);

    $delResponse = $this->postJson(route('service-change-requests.request-delete', $service1));
    $delResponse->assertCreated();

    $updateResponse = $this->postJson(
        route('service-change-requests.request-update', $service2),
        ['designation' => 'Updated Second Service']
    );
    $updateResponse->assertCreated();
});

test('requestDelete is prevented when target service already has a pending change request', function () {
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

    $updateResponse = $this->postJson(
        route('service-change-requests.request-update', $service),
        ['designation' => 'New Title']
    );
    $updateResponse->assertCreated();

    $deleteResponse = $this->postJson(
        route('service-change-requests.request-delete', $service)
    );
    $deleteResponse->assertStatus(422)
        ->assertJson([
            'message' => 'This service record has a pending change request.',
        ]);
});
