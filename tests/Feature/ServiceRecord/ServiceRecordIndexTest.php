<?php

use App\Models\HrisUser;
use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create();
    Sanctum::actingAs($this->user, ['*']);

    $this->person1 = PersonalInfo::factory()->create([
        'ControlNo' => 'SR-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
        'Middlename' => 'Protacio',
        'Pics' => 'pds-profile-photo/sr1.jpg',
    ]);

    $this->person2 = PersonalInfo::factory()->create([
        'ControlNo' => 'SR-002',
        'Surname' => 'Santos',
        'Firstname' => 'Maria',
        'Middlename' => 'Clara',
        'Pics' => null,
    ]);

    $this->person3 = PersonalInfo::factory()->create([
        'ControlNo' => 'SR-003',
        'Surname' => 'Aquino',
        'Firstname' => 'Corazon',
        'Middlename' => 'Sumulong',
        'Pics' => null,
    ]);
});

test('service record index returns paginated list with profile_picture', function () {
    $response = $this->getJson('/api/service-records');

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

test('service record search matches surname', function () {
    $response = $this->getJson('/api/service-records?search=Santos');

    $response->assertOk();
    $controlNos = collect($response->json('data'))->pluck('control_no')->all();

    expect($controlNos)->toContain('SR-002')
        ->not->toContain('SR-001')
        ->not->toContain('SR-003');
});

test('service record search matches control_no', function () {
    $response = $this->getJson('/api/service-records?search=SR-003');

    $response->assertOk();
    $controlNos = collect($response->json('data'))->pluck('control_no')->all();

    expect($controlNos)->toContain('SR-003')
        ->not->toContain('SR-001');
});

test('service record sorts by control_no and sortByDirection', function () {
    $response = $this->getJson('/api/service-records?sortBy=control_no&sortDirection=desc');

    $response->assertOk();
    $controlNos = collect($response->json('data'))->pluck('control_no')->all();

    $sortedControlNos = $controlNos;
    rsort($sortedControlNos, SORT_NATURAL | SORT_FLAG_CASE);

    expect($controlNos)->toEqual($sortedControlNos);
});

test('service record returns profile photo public url', function () {
    $response = $this->getJson('/api/service-records?search=SR-001');

    $response->assertOk();
    $data = $response->json('data');

    expect($data)->toHaveCount(1);
    expect($data[0]['profile_picture'])->toBe(Storage::disk('public')->url('pds-profile-photo/sr1.jpg'));
});
