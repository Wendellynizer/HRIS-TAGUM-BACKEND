<?php

use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Service;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'firstname' => 'Admin',
        'lastname' => 'User',
    ]);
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
                '*' => ['id', 'control_no', 'surname', 'firstname', 'middlename', 'profile_picture', 'office', 'designation', 'division'],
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

test('service record returns current office, designation, and division from latest service', function () {
    Service::create([
        'ControlNo' => 'SR-001',
        'FromDate' => '2020-01-01',
        'ToDate' => '2020-12-31',
        'DesigCode' => 'OLD',
        'Designation' => 'Old Designation',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'OLD',
        'Office' => 'Old Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1000.00,
        'RateMon' => 22000.00,
        'RateYear' => 264000.00,
        'AppCode' => 1,
        'DivCode' => 'OLD-DIV',
        'Divisions' => 'Old Division',
        'SecCode' => 'SEC-01',
        'Sections' => 'Sec',
        'Grades' => '10',
        'Steps' => '1',
    ]);

    Service::create([
        'ControlNo' => 'SR-001',
        'FromDate' => '2024-01-01',
        'ToDate' => '2024-12-31',
        'DesigCode' => 'DEV',
        'Designation' => 'Administrative Aide IV',
        'StatCode' => 'REG',
        'Status' => 'Regular',
        'OffCode' => 'CMO',
        'Office' => 'City Mayor Office',
        'BranCode' => 'BR-01',
        'Branch' => 'Main Branch',
        'RateDay' => 1200.00,
        'RateMon' => 26400.00,
        'RateYear' => 316800.00,
        'AppCode' => 1,
        'DivCode' => 'HR-DIV',
        'Divisions' => 'HR Division',
        'SecCode' => 'SEC-01',
        'Sections' => 'Sec',
        'Grades' => '15',
        'Steps' => '2',
    ]);

    $response = $this->getJson('/api/service-records?search=SR-001');

    $response->assertOk();
    $data = $response->json('data');

    expect($data)->toHaveCount(1);
    expect($data[0]['office'])->toBe('City Mayor Office');
    expect($data[0]['designation'])->toBe('Administrative Aide IV');
    expect($data[0]['division'])->toBe('HR Division');
});
