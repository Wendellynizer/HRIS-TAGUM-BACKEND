<?php

use App\Models\Salary;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('index returns paginated salary library records', function () {
    $response = $this->getJson(route('salaries.index', [
        'page' => 1,
        'perPage' => 5,
        'sortBy' => 'grade',
        'sortDirection' => 'asc',
    ]))->assertOk();

    $response->assertJsonStructure([
        'data' => [
            '*' => ['id', 'grade', 'step', 'rate'],
        ],
        'current_page',
        'per_page',
        'total',
    ]);
});

test('can create, show, update, and delete a salary record', function () {
    $created = $this->postJson(route('salaries.store'), [
        'grade' => 'TEST-99',
        'step' => 3,
        'rate' => 45678.50,
    ])
        ->assertCreated()
        ->assertJsonPath('data.grade', 'TEST-99')
        ->assertJsonPath('data.step', 3)
        ->assertJsonPath('data.rate', 45678.5);

    $id = $created->json('data.id');
    expect($id)->not->toBeNull();

    $this->getJson(route('salaries.show', ['salary' => $id]))
        ->assertOk()
        ->assertJsonPath('data.id', $id)
        ->assertJsonPath('data.grade', 'TEST-99');

    $this->postJson(route('salaries.update', ['salary' => $id]), [
        'grade' => 'TEST-99',
        'step' => 4,
        'rate' => 48000,
    ])
        ->assertOk()
        ->assertJsonPath('data.step', 4)
        ->assertJsonPath('data.rate', 48000);

    $this->postJson(route('salaries.destroy', ['salary' => $id]))
        ->assertNoContent();

    expect(Salary::find($id))->toBeNull();
});

test('store and update validate required salary fields', function () {
    $this->postJson(route('salaries.store'), [
        'grade' => '',
        'step' => 0,
        'rate' => -10,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['grade', 'step', 'rate']);

    $salary = Salary::create([
        'Grade' => 'TEST-98',
        'Step' => 1,
        'Rate' => 15000,
    ]);

    $this->postJson(route('salaries.update', ['salary' => $salary->PMID]), [
        'grade' => '',
        'step' => 'invalid',
        'rate' => null,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['grade', 'step', 'rate']);
});
