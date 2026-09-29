<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Skill;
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

test('it can update skills', function () {
    $model = Skill::factory()->create(array_merge(['Skills' => 'Original Skill'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['skill_name' => 'Updated Skill']),
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xSkills', array_merge([
        'ID' => $model->ID,
        'ControlNo' => $this->person->ControlNo,
    ], ['Skills' => 'Updated Skill']));
});

test('it can create skills', function () {
    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'created' => [
            ['skill_name' => 'New Skill'],
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('xSkills', array_merge([
        'ControlNo' => $this->person->ControlNo,
    ], ['Skills' => 'New Skill']));
});

test('it can delete skills', function () {
    $model = Skill::factory()->create(array_merge(['Skills' => 'Original Skill'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'deleted' => [
            $model->ID,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('xSkills', [
        'ID' => $model->ID,
    ]);
});

test('it validates request when updating skills', function () {
    $model = Skill::factory()->create(array_merge(['Skills' => 'Original Skill'], [
        'ControlNo' => $this->person->ControlNo,
    ]));

    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['skill_name' => '']),
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['updated.0.skill_name']);
});

test('it validates request when creating skills', function () {
    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'created' => [
            ['skill_name' => ''],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['created.0.skill_name']);
});

test('it aborts with 403 when updating another persons skills', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Skill::factory()->create(array_merge(['Skills' => 'Original Skill'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'updated' => [
            array_merge(['id' => $model->ID], ['skill_name' => 'Updated Skill']),
        ],
    ]);

    $response->assertForbidden();
});

test('it aborts with 403 when deleting another persons skills', function () {
    $victim = PersonalInfo::factory()->create();
    $model = Skill::factory()->create(array_merge(['Skills' => 'Original Skill'], [
        'ControlNo' => $victim->ControlNo,
    ]));

    $response = $this->putJson(route('pds.skills.update', $this->person), [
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

    $response = $this->putJson(route('pds.skills.update', $this->person), [
        'created' => [
            ['skill_name' => 'New Skill'],
        ],
    ]);

    $response->assertForbidden();
});
