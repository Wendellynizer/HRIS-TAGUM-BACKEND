<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($admin, ['*']);

    $this->person1 = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
        'Middlename' => 'Protacio',
    ]);

    $this->person2 = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-002',
        'Surname' => 'Santos',
        'Firstname' => 'Maria',
        'Middlename' => 'Clara',
    ]);

    $this->person3 = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-003',
        'Surname' => 'Aquino',
        'Firstname' => 'Corazon',
        'Middlename' => 'Sumulong',
    ]);
});

test('index returns paginated list with default per page', function () {
    $response = $this->getJson(route('index'));

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'control_no', 'surname', 'firstname', 'middlename', 'profile_picture'],
            ],
            'current_page',
            'per_page',
            'total',
        ]);
});

test('index returns profile photo as public storage url', function () {
    $personWithPhoto = PersonalInfo::factory()->create([
        'ControlNo' => 'CTRL-PHOTO',
        'Surname' => 'ZPhotoUser',
        'Pics' => 'pds-profile-photo/sample.jpg',
    ]);

    $response = $this->getJson(route('index', ['search' => 'CTRL-PHOTO']));

    $response->assertOk();
    $data = $response->json('data');

    expect($data)->toHaveCount(1);
    expect($data[0]['profile_picture'])->toBe(Storage::disk('public')->url('pds-profile-photo/sample.jpg'));
});

test('search matches surname', function () {
    $response = $this->getJson(route('index', ['search' => 'Santos']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-002')
        ->not->toContain('CTRL-001')
        ->not->toContain('CTRL-003');
});

test('search matches firstname', function () {
    $response = $this->getJson(route('index', ['search' => 'Juan']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-001')
        ->not->toContain('CTRL-002')
        ->not->toContain('CTRL-003');
});

test('search matches control number', function () {
    $response = $this->getJson(route('index', ['search' => 'CTRL-003']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-003')
        ->not->toContain('CTRL-001')
        ->not->toContain('CTRL-002');
});

test('search matches multi-word query across first and last names', function () {
    $response = $this->getJson(route('index', ['search' => 'Maria Santos']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-002')
        ->not->toContain('CTRL-001');
});

test('search matches concatenated surname and firstname with comma', function () {
    $response = $this->getJson(route('index', ['search' => 'Dela Cruz, Juan']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-001')
        ->not->toContain('CTRL-002');
});

test('filter by individual surname parameter', function () {
    $response = $this->getJson(route('index', ['surname' => 'Aquino']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-003')
        ->not->toContain('CTRL-001')
        ->not->toContain('CTRL-002');
});

test('filter by individual firstname parameter', function () {
    $response = $this->getJson(route('index', ['firstname' => 'Maria']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-002')
        ->not->toContain('CTRL-001');
});

test('filter by individual control_no parameter', function () {
    $response = $this->getJson(route('index', ['control_no' => 'CTRL-001']));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-001')
        ->not->toContain('CTRL-002');
});

test('combined filter by surname and firstname parameters', function () {
    $response = $this->getJson(route('index', [
        'surname' => 'Santos',
        'firstname' => 'Maria',
    ]));

    $response->assertOk();
    $data = $response->json('data');

    $controlNos = collect($data)->pluck('control_no')->all();
    expect($controlNos)->toContain('CTRL-002')
        ->not->toContain('CTRL-001');
});

test('index respects perPage parameter', function () {
    $response = $this->getJson(route('index', ['perPage' => 2]));

    $response->assertOk();
    expect($response->json('per_page'))->toBe(2);
});

test('sort by surname ascending by default', function () {
    $response = $this->getJson(route('index'));

    $response->assertOk();
    $surnames = collect($response->json('data'))->pluck('surname')->all();

    $sortedSurnames = $surnames;
    sort($sortedSurnames, SORT_NATURAL | SORT_FLAG_CASE);

    expect($surnames)->toEqual($sortedSurnames);
});

test('sort by surname descending', function () {
    $response = $this->getJson(route('index', [
        'sortBy' => 'surname',
        'sortDirection' => 'desc',
    ]));

    $response->assertOk();
    $surnames = collect($response->json('data'))->pluck('surname')->all();

    $sortedSurnames = $surnames;
    rsort($sortedSurnames, SORT_NATURAL | SORT_FLAG_CASE);

    expect($surnames)->toEqual($sortedSurnames);
});

test('sort by control_no ascending and descending', function () {
    $responseAsc = $this->getJson(route('index', [
        'sortBy' => 'control_no',
        'sortDirection' => 'asc',
    ]));

    $responseAsc->assertOk();
    $controlNosAsc = collect($responseAsc->json('data'))->pluck('control_no')->all();

    $sortedControlNosAsc = $controlNosAsc;
    sort($sortedControlNosAsc, SORT_NATURAL | SORT_FLAG_CASE);
    expect($controlNosAsc)->toEqual($sortedControlNosAsc);

    $responseDesc = $this->getJson(route('index', [
        'sortBy' => 'control_no',
        'sortDirection' => 'desc',
    ]));

    $responseDesc->assertOk();
    $controlNosDesc = collect($responseDesc->json('data'))->pluck('control_no')->all();

    $sortedControlNosDesc = $controlNosDesc;
    rsort($sortedControlNosDesc, SORT_NATURAL | SORT_FLAG_CASE);
    expect($controlNosDesc)->toEqual($sortedControlNosDesc);
});
