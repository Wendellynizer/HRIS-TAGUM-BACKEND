<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\Ngo;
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

test('it can update ngos', function () {
    $model = Ngo::factory()->create(array_merge(['OrgName' => 'Original NGO'], [
        'CONTROLNO' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['org_name' => 'Updated NGO', 'date_from' => '2023-01-01', 'date_to' => '2024-01-01', 'no_hours' => 10, 'org_position' => 'Member']),
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xNGO', array_merge([
        'ID' => $model->ID,
        'CONTROLNO' => $this->person->ControlNo,
    ], ['OrgName' => 'Updated NGO']));
});

test('it can create ngos', function () {
    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'created' => [
            ['org_name' => 'New NGO', 'date_from' => '2023-01-01', 'date_to' => '2024-01-01', 'no_hours' => 10, 'org_position' => 'Member'],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xNGO', array_merge([
        'CONTROLNO' => $this->person->ControlNo,
    ], ['OrgName' => 'New NGO']));
});

test('it can delete ngos', function () {
    $model = Ngo::factory()->create(array_merge(['OrgName' => 'Original NGO'], [
        'CONTROLNO' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'deleted' => [
            $model->ID,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('xNGO', [
        'ID' => $model->ID,
    ]);
});

test('it validates request when updating ngos', function () {
    $model = Ngo::factory()->create(array_merge(['OrgName' => 'Original NGO'], [
        'CONTROLNO' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['org_name' => '']),
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['updated.0.org_name']);
});

test('it validates request when creating ngos', function () {
    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'created' => [
            ['org_name' => ''],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['created.0.org_name']);
});

test('it aborts with 403 when updating another persons ngos', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Ngo::factory()->create(array_merge(['OrgName' => 'Original NGO'], [
        'CONTROLNO' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['org_name' => 'Updated NGO', 'date_from' => '2023-01-01', 'date_to' => '2024-01-01', 'no_hours' => 10, 'org_position' => 'Member']),
        ],
    ]);

    $response->assertForbidden();
});

test('it aborts with 403 when deleting another persons ngos', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Ngo::factory()->create(array_merge(['OrgName' => 'Original NGO'], [
        'CONTROLNO' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.ngos.update', $this->person), [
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

    $response = $this->putJson(route('pds.ngos.update', $this->person), [
        'created' => [
            ['org_name' => 'New NGO', 'date_from' => '2023-01-01', 'date_to' => '2024-01-01', 'no_hours' => 10, 'org_position' => 'Member'],
        ],
    ]);

    $response->assertForbidden();
});
