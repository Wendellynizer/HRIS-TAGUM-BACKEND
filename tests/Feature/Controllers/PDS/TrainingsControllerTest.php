<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Training;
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

test('it can update trainings', function () {
    $model = Training::factory()->create(array_merge(['Training' => 'Original Training'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->PMID], ['training_name' => 'Updated Training', 'dates' => '2023', 'num_hours' => 10, 'conductor' => 'Trainer', 'date_from' => '2023-01-01', 'date_to' => '2023-01-02']),
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xTrainings', array_merge([
        'PMID' => $model->PMID,
        'ControlNo' => $this->person->ControlNo,
    ], ['Training' => 'Updated Training']));
});

test('it can create trainings', function () {
    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'created' => [
            ['training_name' => 'New Training', 'dates' => '2023', 'num_hours' => 10, 'conductor' => 'Trainer', 'date_from' => '2023-01-01', 'date_to' => '2023-01-02'],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xTrainings', array_merge([
        'ControlNo' => $this->person->ControlNo,
    ], ['Training' => 'New Training']));
});

test('it can delete trainings', function () {
    $model = Training::factory()->create(array_merge(['Training' => 'Original Training'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'deleted' => [
            $model->PMID,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('xTrainings', [
        'PMID' => $model->PMID,
    ]);
});

test('it validates request when updating trainings', function () {
    $model = Training::factory()->create(array_merge(['Training' => 'Original Training'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->PMID], ['training_name' => '']),
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['updated.0.training_name']);
});

test('it validates request when creating trainings', function () {
    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'created' => [
            ['training_name' => ''],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['created.0.training_name']);
});

test('it aborts with 403 when updating another persons trainings', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Training::factory()->create(array_merge(['Training' => 'Original Training'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->PMID], ['training_name' => 'Updated Training', 'dates' => '2023', 'num_hours' => 10, 'conductor' => 'Trainer', 'date_from' => '2023-01-01', 'date_to' => '2023-01-02']),
        ],
    ]);

    $response->assertForbidden();
});

test('it aborts with 403 when deleting another persons trainings', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Training::factory()->create(array_merge(['Training' => 'Original Training'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.trainings.update', $this->person), [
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

    $response = $this->putJson(route('pds.trainings.update', $this->person), [
        'created' => [
            ['training_name' => 'New Training', 'dates' => '2023', 'num_hours' => 10, 'conductor' => 'Trainer', 'date_from' => '2023-01-01', 'date_to' => '2023-01-02'],
        ],
    ]);

    $response->assertForbidden();
});
