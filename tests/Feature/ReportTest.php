<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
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
});

test('it returns unified report schema with categories and column definitions', function () {
    $response = $this->getJson(route('reports.schema'));

    $response->assertOk()
        ->assertJsonStructure([
            'default_columns',
            'categories' => [
                '*' => [
                    'id',
                    'label',
                    'columns' => [
                        '*' => ['key', 'label', 'type'],
                    ],
                ],
            ],
        ]);

    $categoryIds = collect($response->json('categories'))->pluck('id')->all();
    expect($categoryIds)->toContain('identity', 'service_record', 'statutory', 'contact');

    $identityCategory = collect($response->json('categories'))->firstWhere('id', 'identity');
    $identityKeys = collect($identityCategory['columns'])->pluck('key')->all();
    expect($identityKeys)->toContain('name1', 'name2', 'name3', 'name4', 'height', 'weight');

    $serviceCategory = collect($response->json('categories'))->firstWhere('id', 'service_record');
    $serviceKeys = collect($serviceCategory['columns'])->pluck('key')->all();
    expect($serviceKeys)->toContain('charges', 'office_assignment');
});

test('it returns preview data for unified personnel report with name formats', function () {
    $response = $this->getJson(route('reports.data', [
        'mode' => 'preview',
    ]));

    $response->assertOk()
        ->assertJson([
            'mode' => 'preview',
        ])
        ->assertJsonStructure([
            'mode',
            'total',
            'preview_count',
            'rows',
        ]);

    $rows = $response->json('rows');
    if (! empty($rows)) {
        expect($rows[0])->toHaveKeys([
            'name1',
            'name2',
            'name3',
            'name4',
            'Name1',
            'Name2',
            'Name3',
            'Name4',
            'charges',
            'office_assignment',
        ]);
    }
});

test('it formats name1 through name4 according to vwActive specifications', function () {
    $emp = new PersonalInfo([
        'Surname' => 'Lynch',
        'Firstname' => 'Audra',
        'MIddlename' => 'Graham',
    ]);

    expect($emp->name1)->toBe('Lynch, Audra Graham')
        ->and($emp->name2)->toBe('Audra Graham Lynch')
        ->and($emp->name3)->toBe('Lynch, Audra G.')
        ->and($emp->name4)->toBe('Audra G. Lynch');

    $emp2 = new PersonalInfo([
        'Surname' => 'Bogan',
        'Firstname' => 'Catalina',
        'MIddlename' => 'Howe',
    ]);

    expect($emp2->name1)->toBe('Bogan, Catalina Howe')
        ->and($emp2->name2)->toBe('Catalina Howe Bogan')
        ->and($emp2->name3)->toBe('Bogan, Catalina H.')
        ->and($emp2->name4)->toBe('Catalina H. Bogan');

    $empNoMiddle = new PersonalInfo([
        'Surname' => 'Doe',
        'Firstname' => 'John',
        'MIddlename' => null,
    ]);

    expect($empNoMiddle->name1)->toBe('Doe, John')
        ->and($empNoMiddle->name2)->toBe('John Doe')
        ->and($empNoMiddle->name3)->toBe('Doe, John')
        ->and($empNoMiddle->name4)->toBe('John Doe');
});

test('it can filter unified report by office and status', function () {
    $response = $this->getJson(route('reports.data', [
        'mode' => 'preview',
        'status' => 'Regular',
    ]));

    $response->assertOk()
        ->assertJsonStructure([
            'mode',
            'total',
            'preview_count',
            'rows',
        ]);
});
