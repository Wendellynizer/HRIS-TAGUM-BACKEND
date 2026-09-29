<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Children;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Sanctum::actingAs($this->user, ['*']);

    $this->person = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-CHILD-01',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
    ]);
});

test('it can create, update, and delete children via endpoint', function () {
    // 1. Initial children
    $child1 = Children::create([
        'ControlNo' => $this->person->ControlNo,
        'ChildName' => 'Existing Child 1',
        'BirthDate' => '2015-05-10',
    ]);

    $child2 = Children::create([
        'ControlNo' => $this->person->ControlNo,
        'ChildName' => 'Existing Child 2',
        'BirthDate' => '2018-08-20',
    ]);

    $payload = [
        'created' => [
            [
                'child_name' => 'Brand New Child',
                'birthdate' => '2022-01-15',
            ],
        ],
        'updated' => [
            [
                'id' => $child1->PMID,
                'child_name' => 'Updated Child 1',
                'birthdate' => '2015-05-11',
            ],
        ],
        'deleted' => [
            $child2->PMID,
        ],
    ];

    $response = $this->postJson(route('children.update', $this->person), $payload);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Children updated successfully.',
            'errors' => null,
        ])
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'child_name', 'birthdate'],
            ],
        ]);

    $data = $response->json('data');
    expect($data)->toHaveCount(2);

    // Database assertions
    $this->assertDatabaseHas('xChildren', [
        'PMID' => $child1->PMID,
        'ControlNo' => $this->person->ControlNo,
        'ChildName' => 'Updated Child 1',
        'BirthDate' => '2015-05-11',
    ]);

    $this->assertDatabaseHas('xChildren', [
        'ControlNo' => $this->person->ControlNo,
        'ChildName' => 'Brand New Child',
        'BirthDate' => '2022-01-15',
    ]);

    $this->assertDatabaseMissing('xChildren', [
        'PMID' => $child2->PMID,
    ]);
});

test('it returns 403 if attempting to update a child not owned by personal info', function () {
    $otherPerson = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-OTHER-99',
        'Surname' => 'Other',
        'Firstname' => 'Person',
    ]);

    $foreignChild = Children::create([
        'ControlNo' => $otherPerson->ControlNo,
        'ChildName' => 'Foreign Child',
        'BirthDate' => '2019-03-01',
    ]);

    $payload = [
        'updated' => [
            [
                'id' => $foreignChild->PMID,
                'child_name' => 'Hacked Name',
            ],
        ],
    ];

    $response = $this->postJson(route('children.update', $this->person), $payload);

    $response->assertForbidden();
});

test('it validates children update request payload', function () {
    $payload = [
        'created' => [
            [
                'child_name' => '', // required
                'birthdate' => 'invalid-date', // must be date
            ],
        ],
        'updated' => [
            [
                'id' => 'not-an-int',
            ],
        ],
        'deleted' => [
            'not-an-int',
        ],
    ];

    $response = $this->postJson(route('children.update', $this->person), $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'created.0.child_name',
            'created.0.birthdate',
            'updated.0.id',
            'deleted.0',
        ]);
});
