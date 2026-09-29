<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Reference;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($this->admin, ['*']);

    $this->person = PersonalInfo::factory()->create();
});

test('it can update references', function () {
    $model = Reference::factory()->create(array_merge(['Names' => 'Original Ref', 'Address' => 'Address 1'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.references.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->PMID], ['name' => 'Updated Ref', 'address' => 'Address 2', 'tel_no' => '1234567890']),
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xReference', array_merge([
        'PMID' => $model->PMID,
        'ControlNo' => $this->person->ControlNo,
    ], ['Names' => 'Updated Ref', 'Address' => 'Address 2', 'TelNo' => '1234567890']));
});

test('it can create references', function () {
    $response = $this->putJson(route('pds.references.update', $this->person), [
        'created' => [
            ['name' => 'New Ref', 'address' => 'Address 3', 'tel_no' => '0987654321'],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xReference', array_merge([
        'ControlNo' => $this->person->ControlNo,
    ], ['Names' => 'New Ref', 'Address' => 'Address 3', 'TelNo' => '0987654321']));
});

test('it can delete references', function () {
    $model = Reference::factory()->create(array_merge(['Names' => 'Original Ref', 'Address' => 'Address 1'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.references.update', $this->person), [
        'deleted' => [
            $model->PMID,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('xReference', [
        'PMID' => $model->PMID,
    ]);
});

test('it validates request when updating references', function () {
    $model = Reference::factory()->create(array_merge(['Names' => 'Original Ref', 'Address' => 'Address 1'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.references.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->PMID], ['name' => '']),
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['updated.0.name']);
});

test('it validates request when creating references', function () {
    $response = $this->putJson(route('pds.references.update', $this->person), [
        'created' => [
            ['name' => ''],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['created.0.name']);
});

test('it aborts with 403 when updating another persons references', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Reference::factory()->create(array_merge(['Names' => 'Original Ref', 'Address' => 'Address 1'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.references.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->PMID], ['name' => 'Updated Ref', 'address' => 'Address 2', 'tel_no' => '1234567890']),
        ],
    ]);

    $response->assertForbidden();
});

test('it aborts with 403 when deleting another persons references', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Reference::factory()->create(array_merge(['Names' => 'Original Ref', 'Address' => 'Address 1'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.references.update', $this->person), [
        'deleted' => [
            $model->PMID,
        ],
    ]);

    $response->assertForbidden();
});

test('it requires employeesPDS,edit permission', function () {
    $employee = HrisUser::factory()->create([
        'role' => UserType::Employee,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($employee, ['*']);

    $response = $this->putJson(route('pds.references.update', $this->person), [
        'created' => [
            ['name' => 'New Ref', 'address' => 'Address 3', 'tel_no' => '0987654321'],
        ],
    ]);

    $response->assertForbidden();
});
