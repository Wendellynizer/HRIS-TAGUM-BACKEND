<?php

use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->person1 = PersonalInfo::factory()->create([
        'ControlNo' => 'EMP-001',
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
        'Middlename' => 'Protacio',
        'Pics' => 'pds-profile-photo/emp1.jpg',
    ]);

    $this->person2 = PersonalInfo::factory()->create([
        'ControlNo' => 'EMP-002',
        'Surname' => 'Santos',
        'Firstname' => 'Maria',
        'Middlename' => 'Clara',
        'Pics' => null,
    ]);

    $this->person3 = PersonalInfo::factory()->create([
        'ControlNo' => 'EMP-003',
        'Surname' => 'Aquino',
        'Firstname' => 'Corazon',
        'Middlename' => 'Sumulong',
        'Pics' => null,
    ]);
});

test('employee profile index returns paginated list with profile_picture', function () {
    $response = $this->getJson('/api/employee-profile');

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

test('employee profile search matches surname', function () {
    $response = $this->getJson('/api/employee-profile?search=Santos');

    $response->assertOk();
    $controlNos = collect($response->json('data'))->pluck('control_no')->all();

    expect($controlNos)->toContain('EMP-002')
        ->not->toContain('EMP-001')
        ->not->toContain('EMP-003');
});

test('employee profile search matches control_no', function () {
    $response = $this->getJson('/api/employee-profile?search=EMP-003');

    $response->assertOk();
    $controlNos = collect($response->json('data'))->pluck('control_no')->all();

    expect($controlNos)->toContain('EMP-003')
        ->not->toContain('EMP-001');
});

test('employee profile sorts by control_no and sortByDirection', function () {
    $response = $this->getJson('/api/employee-profile?sortBy=control_no&sortDirection=desc');

    $response->assertOk();
    $controlNos = collect($response->json('data'))->pluck('control_no')->all();

    $sortedControlNos = $controlNos;
    rsort($sortedControlNos, SORT_NATURAL | SORT_FLAG_CASE);

    expect($controlNos)->toEqual($sortedControlNos);
});

test('employee profile returns profile photo public url', function () {
    $response = $this->getJson('/api/employee-profile?search=EMP-001');

    $response->assertOk();
    $data = $response->json('data');

    expect($data)->toHaveCount(1);
    expect($data[0]['profile_picture'])->toBe(Storage::disk('public')->url('pds-profile-photo/emp1.jpg'));
});
