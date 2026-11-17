<?php

use App\Enums\DraftModule;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Draft;
use App\Models\HrisUser;
use App\Services\DraftService;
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
            'office' => 'ENGR',
            'appointments' => [
                ['control_no' => '018958', 'designation' => 'LABORER'],
            ],
        ],
    ];

    $response = $this->postJson(route('drafts.store'), $payload);

    $response->assertCreated()
        ->assertJsonPath('data.module', DraftModule::Appointments->value)
        ->assertJsonPath('data.title', 'Casual Appointment - Engineering')
        ->assertJsonPath('data.payload.status', 'CASUAL')
        ->assertJsonPath('data.created_by.id', $this->user->id);

    $this->assertDatabaseHas('tblHrisDraft', [
        'module' => DraftModule::Appointments->value,
        'title' => 'Casual Appointment - Engineering',
        'created_by' => $this->user->id,
    ]);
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
        'payload' => ['count' => 5, 'notes' => 'ready'],
    ]);

    $response->assertOk()
        ->assertJsonPath('data.title', 'Updated Draft Title')
        ->assertJsonPath('data.payload.count', 5);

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

test('draft service deletes draft if exists for module', function () {
    $draft = Draft::create([
        'module' => DraftModule::Appointments,
        'title' => 'Submitted Draft',
        'payload' => ['status' => 'CASUAL'],
        'created_by' => $this->user->id,
        'updated_by' => $this->user->id,
    ]);

    app(DraftService::class)->deleteIfExists(DraftModule::Appointments, $draft->id);

    $this->assertDatabaseMissing('tblHrisDraft', ['id' => $draft->id]);
});
