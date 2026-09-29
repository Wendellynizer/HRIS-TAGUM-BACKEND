<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\Organization;
use App\Models\PersonalInfo;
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

test('it can update organizations', function () {
    $model = Organization::factory()->create(array_merge(['Organization' => 'Original Org'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['org_name' => 'Updated Org']),
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xOrganization', array_merge([
        'ID' => $model->ID,
        'ControlNo' => $this->person->ControlNo,
    ], ['Organization' => 'Updated Org']));
});

test('it can create organizations', function () {
    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'created' => [
            ['org_name' => 'New Org'],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xOrganization', array_merge([
        'ControlNo' => $this->person->ControlNo,
    ], ['Organization' => 'New Org']));
});

test('it can delete organizations', function () {
    $model = Organization::factory()->create(array_merge(['Organization' => 'Original Org'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'deleted' => [
            $model->ID,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('xOrganization', [
        'ID' => $model->ID,
    ]);
});

test('it validates request when updating organizations', function () {
    $model = Organization::factory()->create(array_merge(['Organization' => 'Original Org'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['org_name' => '']),
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['updated.0.org_name']);
});

test('it validates request when creating organizations', function () {
    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'created' => [
            ['org_name' => ''],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['created.0.org_name']);
});

test('it aborts with 403 when updating another persons organizations', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Organization::factory()->create(array_merge(['Organization' => 'Original Org'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['org_name' => 'Updated Org']),
        ],
    ]);

    $response->assertForbidden();
});

test('it aborts with 403 when deleting another persons organizations', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Organization::factory()->create(array_merge(['Organization' => 'Original Org'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'deleted' => [
            $model->ID,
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

    $response = $this->putJson(route('pds.organizations.update', $this->person), [
        'created' => [
            ['org_name' => 'New Org'],
        ],
    ]);

    $response->assertForbidden();
});
