<?php

use App\Enums\DraftModule;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Draft;
use App\Models\HrisUser;
use App\Services\Drafts\DraftService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Sanctum::actingAs($this->user, ['*']);
});

test('it can create a draft with partial payload for appointments', function () {
    $payload = [
        'module' => DraftModule::Appointments->value,
        'title' => 'Casual Appointment - Engineering',
        'payload' => [
            'status' => 'CASUAL',
            'office_code' => 'ENGR',
            'division_code' => null,
            'head' => '',
            'appointments' => [
                ['control_no' => '018958', 'fullname' => 'CANSANCIO, JOVITO HENRY S.', 'designation' => 'LABORER'],
            ],
        ],
    ];

    $response = $this->postJson(route('drafts.store'), $payload);

    $response->assertCreated()
        ->assertJsonPath('data.module', DraftModule::Appointments->value)
        ->assertJsonPath('data.title', 'Casual Appointment - Engineering')
        ->assertJsonPath('data.payload.status', 'CASUAL')
        ->assertJsonPath('data.payload.office_code', 'ENGR')
        ->assertJsonPath('data.payload.division_code', null)
        ->assertJsonPath('data.payload.appointments.0.control_no', '018958')
        ->assertJsonPath('data.payload.appointments.0.fullname', 'CANSANCIO, JOVITO HENRY S.')
        ->assertJsonPath('data.created_by.id', $this->user->id);

    $this->assertDatabaseHas('tblHrisDraft', [
        'module' => DraftModule::Appointments->value,
        'title' => 'Casual Appointment - Engineering',
        'created_by' => $this->user->id,
    ]);
});

test('it strips unknown fields from appointment draft payload', function () {
    $response = $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Filtered Draft',
        'payload' => [
            'office_code' => 'ENGR',
            'unknown_field' => 'should-be-stripped',
            'appointments' => [
                ['control_no' => '018958', 'extra_item_key' => 'strip-me'],
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.payload.office_code', 'ENGR')
        ->assertJsonMissingPath('data.payload.unknown_field')
        ->assertJsonMissingPath('data.payload.appointments.0.extra_item_key');
});

test('it validates appointment draft payload fields', function () {
    $response = $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'payload' => [
            'status' => 'INVALID_STATUS',
            'date_prepared' => 'not-a-date',
            'appointments' => [
                ['rate_day' => -10.123],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([
            'payload.status',
            'payload.date_prepared',
            'payload.appointments.0.rate_day',
        ]);
});

test('it rejects non-array appointments and non-array items in appointment draft', function () {
    $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Invalid Appointments Value',
        'payload' => [
            'appointments' => 'not-an-array',
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['payload.appointments']);

    $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Invalid Appointments Item',
        'payload' => [
            'appointments' => ['not-an-array'],
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['payload.appointments.0']);
});

test('it can list drafts filtered by module', function () {
    $draft1 = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Draft 1',
        'payload' => ['step' => 1],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $draft2 = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Draft 2',
        'payload' => ['step' => 2],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $response = $this->getJson(route('drafts.index', ['module' => DraftModule::Appointments->value]));

    $response->assertOk()
        ->assertJsonFragment(['title' => 'Draft 1'])
        ->assertJsonFragment(['title' => 'Draft 2']);
});

test('it can show a single draft', function () {
    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Draft Details',
        'payload' => ['office' => 'ADMIN'],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $response = $this->getJson(route('drafts.show', $draft));

    $response->assertOk()
        ->assertJsonPath('data.id', $draft->id)
        ->assertJsonPath('data.title', 'Draft Details')
        ->assertJsonPath('data.payload.office', 'ADMIN');
});

test('it can update an existing draft in place', function () {
    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Original Draft',
        'payload' => ['count' => 1],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $response = $this->postJson(route('drafts.update', $draft), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Updated Draft Title',
        'payload' => [
            'status' => 'CASUAL',
            'office_code' => 'ADMIN',
            'date_prepared' => '2026-11-24',
            'appointments' => [
                [
                    'control_no' => '018958',
                    'rate_day' => 500.25,
                    'appointment_period' => [
                        'from' => '2026-11-01',
                        'to' => null,
                    ],
                ],
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.title', 'Updated Draft Title')
        ->assertJsonPath('data.payload.office_code', 'ADMIN')
        ->assertJsonPath('data.payload.appointments.0.rate_day', 500.25);

    $this->assertDatabaseHas('tblHrisDraft', [
        'id' => $draft->id,
        'title' => 'Updated Draft Title',
    ]);
});

test('it cannot change draft module on update', function () {
    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Draft',
        'payload' => ['test' => true],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $response = $this->postJson(route('drafts.update', $draft), [
        'module' => 'unknown_module',
        'payload' => ['test' => true],
    ]);

    $response->assertUnprocessable();
});

test('it can delete a draft', function () {
    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Draft to delete',
        'payload' => ['sample' => 123],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $response = $this->postJson(route('drafts.destroy', $draft));

    $response->assertNoContent();
    $this->assertDatabaseMissing('tblHrisDraft', ['id' => $draft->id]);
});

test('draft service deletes draft if exists for module and owner', function () {
    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Submitted Draft',
        'payload' => ['status' => 'CASUAL'],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $otherUser = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $service = app(DraftService::class);
    $service->deleteIfExists(DraftModule::Appointments, $draft->id, null);
    $service->deleteIfExists(DraftModule::Appointments, $draft->id, $otherUser->id);

    $this->assertDatabaseHas('tblHrisDraft', ['id' => $draft->id]);

    $service->deleteIfExists(DraftModule::Appointments, $draft->id, $this->user->id);

    $this->assertDatabaseMissing('tblHrisDraft', ['id' => $draft->id]);
});

test('it can create, list, update, and delete a renewal draft with partial payload', function () {
    $createResponse = $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Renewal->value,
        'title' => 'Casual Renewal - Engineering',
        'payload' => [
            'status' => 'CASUAL',
            'office_code' => 'ENGR',
            'charge' => null,
            'appointment_from' => '2026-01-01',
            'appointment_to' => '2026-06-30',
            'control_no' => ['018958'],
            'employees' => [
                ['control_no' => '018958', 'fullname' => 'CANSANCIO, JOVITO HENRY S.'],
            ],
            'unknown_field' => 'ignored',
        ],
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('data.module', DraftModule::Renewal->value)
        ->assertJsonPath('data.payload.status', 'CASUAL')
        ->assertJsonPath('data.payload.office_code', 'ENGR')
        ->assertJsonPath('data.payload.appointment_from', '2026-01-01')
        ->assertJsonPath('data.payload.appointment_to', '2026-06-30')
        ->assertJsonPath('data.payload.control_no.0', '018958')
        ->assertJsonPath('data.payload.employees.0.control_no', '018958')
        ->assertJsonPath('data.payload.employees.0.fullname', 'CANSANCIO, JOVITO HENRY S.')
        ->assertJsonMissingPath('data.payload.unknown_field');

    $draftId = $createResponse->json('data.id');

    $this->getJson(route('drafts.index', ['module' => DraftModule::Renewal->value]))
        ->assertOk()
        ->assertJsonFragment(['id' => $draftId, 'title' => 'Casual Renewal - Engineering']);

    $this->postJson(route('drafts.update', $draftId), [
        'module' => DraftModule::Renewal->value,
        'title' => 'Updated Renewal Draft',
        'payload' => [
            'status' => 'CONTRACTUAL',
            'appointment_from' => '2026-07-01',
            'appointment_to' => null,
            'new_appointment_from' => '2026-12-01',
            'new_appointment_to' => null,
            'control_no' => ['018958', '018959'],
        ],
    ])->assertOk()
        ->assertJsonPath('data.title', 'Updated Renewal Draft')
        ->assertJsonPath('data.payload.status', 'CONTRACTUAL')
        ->assertJsonPath('data.payload.appointment_from', '2026-07-01')
        ->assertJsonPath('data.payload.appointment_to', null)
        ->assertJsonPath('data.payload.new_appointment_from', '2026-12-01')
        ->assertJsonPath('data.payload.control_no.1', '018959');

    $this->postJson(route('drafts.destroy', $draftId))
        ->assertNoContent();

    $this->assertDatabaseMissing('tblHrisDraft', ['id' => $draftId]);
});

test('it validates renewal draft payload fields', function () {
    $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Renewal->value,
        'title' => 'Invalid Renewal Draft',
        'payload' => [
            'status' => 'INVALID_STATUS',
            'appointment_from' => 'not-a-date',
            'appointment_to' => 'not-a-date',
            'new_appointment_from' => 'not-a-date',
            'control_no' => 'not-an-array',
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors([
            'payload.status',
            'payload.appointment_from',
            'payload.appointment_to',
            'payload.new_appointment_from',
            'payload.control_no',
        ]);
});

test('it rejects mismatched module draft_id on appointment create and renewal submit', function () {
    $appointmentDraft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Appointment Draft',
        'payload' => ['office_code' => 'ENGR'],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $renewalDraft = Draft::create([
        'module' => DraftModule::Renewal,
        'title' => 'Renewal Draft',
        'payload' => ['office_code' => 'ENGR'],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    $this->postJson(route('appointments.create'), [
        'draft_id' => $renewalDraft->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['draft_id']);

    $this->postJson(route('renewals.renew'), [
        'draft_id' => $appointmentDraft->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['draft_id']);
});

test('draft listing is scoped to the authenticated owner', function () {
    $otherUser = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'My Draft',
        'payload' => ['office_code' => 'ENGR'],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Other User Draft',
        'payload' => ['office_code' => 'ADMIN'],
        'created_by' => $otherUser->id,
        'updated_by' => $otherUser->id,
    ]);

    $response = $this->getJson(route('drafts.index', ['module' => DraftModule::Appointments->value]));

    $response->assertOk()
        ->assertJsonFragment(['title' => 'My Draft'])
        ->assertJsonMissing(['title' => 'Other User Draft']);
});

test('non-owner cannot view, update, or delete another user draft', function () {
    $otherUser = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $otherDraft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Private Draft',
        'payload' => ['office_code' => 'ENGR'],
        'created_by' => $otherUser->id,
        'updated_by' => $otherUser->id,
    ]);

    $this->getJson(route('drafts.show', $otherDraft))
        ->assertForbidden();

    $this->postJson(route('drafts.update', $otherDraft), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Hijacked Title',
        'payload' => ['office_code' => 'ADMIN'],
    ])->assertForbidden();

    $this->postJson(route('drafts.destroy', $otherDraft))
        ->assertForbidden();

    $this->assertDatabaseHas('tblHrisDraft', [
        'id' => $otherDraft->id,
        'title' => 'Private Draft',
    ]);
});

test('non-owner cannot submit or delete another user draft via appointment create or renewal', function () {
    $otherUser = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $otherAppointmentDraft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Other Appointment Draft',
        'payload' => ['office_code' => 'ENGR'],
        'created_by' => $otherUser->id,
        'updated_by' => $otherUser->id,
    ]);

    $otherRenewalDraft = Draft::create([
        'module' => DraftModule::Renewal,
        'title' => 'Other Renewal Draft',
        'payload' => ['office_code' => 'ENGR'],
        'created_by' => $otherUser->id,
        'updated_by' => $otherUser->id,
    ]);

    $this->postJson(route('appointments.create'), [
        'draft_id' => $otherAppointmentDraft->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['draft_id']);

    $this->postJson(route('renewals.renew'), [
        'draft_id' => $otherRenewalDraft->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['draft_id']);

    $this->assertDatabaseHas('tblHrisDraft', ['id' => $otherAppointmentDraft->id]);
    $this->assertDatabaseHas('tblHrisDraft', ['id' => $otherRenewalDraft->id]);
});

test('it allows empty array payload on draft create and update', function () {
    $createResponse = $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Empty Draft',
        'payload' => [],
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('data.payload', []);

    $draftId = $createResponse->json('data.id');

    $this->postJson(route('drafts.update', $draftId), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Still Empty Draft',
        'payload' => [],
    ])->assertOk()
        ->assertJsonPath('data.payload', []);
});

test('it rejects missing or null payload on draft save', function () {
    $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Missing Payload',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['payload']);

    $this->postJson(route('drafts.store'), [
        'module' => DraftModule::Appointments->value,
        'title' => 'Null Payload',
        'payload' => null,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['payload']);
});
