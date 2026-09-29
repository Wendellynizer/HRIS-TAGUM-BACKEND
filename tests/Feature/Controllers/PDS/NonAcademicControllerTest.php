<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\NonAcademic;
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

test('it can update nonAcademics', function () {
    $model = NonAcademic::factory()->create(array_merge(['NonAcademic' => 'Original NonAcademic'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['non_academic_name' => 'Updated NonAcademic']),
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xNonAcademic', array_merge([
        'ID' => $model->ID,
        'ControlNo' => $this->person->ControlNo,
    ], ['NonAcademic' => 'Updated NonAcademic']));
});

test('it can create nonAcademics', function () {
    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'created' => [
            ['non_academic_name' => 'New NonAcademic'],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xNonAcademic', array_merge([
        'ControlNo' => $this->person->ControlNo,
    ], ['NonAcademic' => 'New NonAcademic']));
});

test('it can delete nonAcademics', function () {
    $model = NonAcademic::factory()->create(array_merge(['NonAcademic' => 'Original NonAcademic'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'deleted' => [
            $model->ID,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('xNonAcademic', [
        'ID' => $model->ID,
    ]);
});

test('it validates request when updating nonAcademics', function () {
    $model = NonAcademic::factory()->create(array_merge(['NonAcademic' => 'Original NonAcademic'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['non_academic_name' => '']),
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['updated.0.non_academic_name']);
});

test('it validates request when creating nonAcademics', function () {
    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'created' => [
            ['non_academic_name' => ''],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['created.0.non_academic_name']);
});

test('it aborts with 403 when updating another persons nonAcademics', function () {
    $victim = PersonalInfo::factory()->create();
    $model = NonAcademic::factory()->create(array_merge(['NonAcademic' => 'Original NonAcademic'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['non_academic_name' => 'Updated NonAcademic']),
        ],
    ]);

    $response->assertForbidden();
});

test('it aborts with 403 when deleting another persons nonAcademics', function () {
    $victim = PersonalInfo::factory()->create();
    $model = NonAcademic::factory()->create(array_merge(['NonAcademic' => 'Original NonAcademic'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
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

    $response = $this->putJson(route('pds.nonAcademics.update', $this->person), [
        'created' => [
            ['non_academic_name' => 'New NonAcademic'],
        ],
    ]);

    $response->assertForbidden();
});
