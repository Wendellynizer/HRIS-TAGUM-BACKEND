<?php

use App\Models\Barangay;
use App\Models\Branch;
use App\Models\CivilService;
use App\Models\Education;
use App\Models\Municipality;
use App\Models\Office;
use App\Models\Province;
use App\Models\Region;
use App\Models\Salary;

test('can retrieve regions', function () {
    Region::factory()->count(2)->create();

    $response = $this->getJson(route('lookups.regions'));

    $response->assertOk()
        ->assertJsonStructure([
            '*' => ['region_id', 'region_name', 'region_description'],
        ]);
});

test('can retrieve provinces with optional region filter', function () {
    $region1 = Region::factory()->create();
    $region2 = Region::factory()->create();

    Province::factory()->create(['region_id' => $region1->region_id]);
    Province::factory()->create(['region_id' => $region2->region_id]);

    $allResponse = $this->getJson(route('lookups.provinces'));
    $allResponse->assertOk()
        ->assertJsonStructure([
            '*' => ['province_id', 'region_id', 'province_name'],
        ]);

    $filteredResponse = $this->getJson(route('lookups.provinces', ['region_id' => $region1->region_id]));
    $filteredResponse->assertOk();
    foreach ($filteredResponse->json() as $province) {
        expect($province['region_id'])->toBe($region1->region_id);
    }

    $filteredByName = $this->getJson(route('lookups.provinces', ['region_name' => strtolower($region1->region_name)]));
    $filteredByName->assertOk();
    foreach ($filteredByName->json() as $province) {
        expect($province['region_id'])->toBe($region1->region_id);
    }
});

test('can retrieve municipalities with optional province filter and compound region filter', function () {
    $region1 = Region::factory()->create(['region_name' => 'REGION XI']);
    $region2 = Region::factory()->create(['region_name' => 'REGION XII']);

    $province1 = Province::factory()->create(['region_id' => $region1->region_id, 'province_name' => 'PROV_TEST_A']);
    $province2 = Province::factory()->create(['region_id' => $region2->region_id, 'province_name' => 'PROV_TEST_B']);

    $muni1 = Municipality::factory()->create(['province_id' => $province1->province_id, 'municipality_name' => 'MUNI_TEST_A']);
    $muni2 = Municipality::factory()->create(['province_id' => $province2->province_id, 'municipality_name' => 'MUNI_TEST_B']);

    $allResponse = $this->getJson(route('lookups.municipalities'));
    $allResponse->assertOk()
        ->assertJsonStructure([
            '*' => ['municipality_id', 'province_id', 'municipality_name'],
        ]);

    $filteredResponse = $this->getJson(route('lookups.municipalities', ['province_id' => $province1->province_id]));
    $filteredResponse->assertOk();
    foreach ($filteredResponse->json() as $municipality) {
        expect($municipality['province_id'])->toBe($province1->province_id);
    }

    // Filter by province_name
    $filteredByProvinceName = $this->getJson(route('lookups.municipalities', ['province_name' => 'prov_test_a']));
    $filteredByProvinceName->assertOk();
    expect($filteredByProvinceName->json())->toHaveCount(1);
    expect($filteredByProvinceName->json()[0]['municipality_name'])->toBe('MUNI_TEST_A');

    // Filter by compound province_name and region_name
    $filteredCompound = $this->getJson(route('lookups.municipalities', [
        'province_name' => 'PROV_TEST_A',
        'region_name' => 'REGION XI',
    ]));
    $filteredCompound->assertOk();
    expect($filteredCompound->json())->toHaveCount(1);
    expect($filteredCompound->json()[0]['municipality_name'])->toBe('MUNI_TEST_A');
});

test('can retrieve barangays with optional municipality and compound province filter', function () {
    $province1 = Province::factory()->create(['province_name' => 'PROV_BARANGAY_A']);
    $province2 = Province::factory()->create(['province_name' => 'PROV_BARANGAY_B']);

    $muni1 = Municipality::factory()->create(['province_id' => $province1->province_id, 'municipality_name' => 'MUNI_DUP_NAME']);
    $muni2 = Municipality::factory()->create(['province_id' => $province2->province_id, 'municipality_name' => 'MUNI_DUP_NAME']);

    Barangay::factory()->create(['municipality_id' => $muni1->municipality_id, 'barangay_name' => 'BARANGAY_UNIQUE_A']);
    Barangay::factory()->create(['municipality_id' => $muni2->municipality_id, 'barangay_name' => 'BARANGAY_UNIQUE_B']);

    // Filter by municipality_id
    $filteredById = $this->getJson(route('lookups.barangays', ['municipality_id' => $muni1->municipality_id]));
    $filteredById->assertOk()->assertJsonCount(1);
    expect($filteredById->json()[0]['barangay_name'])->toBe('BARANGAY_UNIQUE_A');

    // Filter by municipality_name + province_name compound
    $filteredCompound = $this->getJson(route('lookups.barangays', [
        'municipality_name' => 'muni_dup_name',
        'province_name' => 'prov_barangay_a',
    ]));
    $filteredCompound->assertOk()->assertJsonCount(1);
    expect($filteredCompound->json()[0]['barangay_name'])->toBe('BARANGAY_UNIQUE_A');
});

test('can retrieve reference lookups', function () {
    Branch::factory()->create();
    CivilService::factory()->create();
    Education::factory()->create();
    Office::factory()->create(['Active' => true]);
    Office::factory()->create(['Active' => false]);
    Salary::factory()->create();

    $this->getJson(route('lookups.branches'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['id', 'code', 'description']]);

    $this->getJson(route('lookups.civil-services'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['id', 'code', 'description']]);

    $this->getJson(route('lookups.educations'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['id', 'code', 'description']]);

    $this->getJson(route('lookups.salaries'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['PMID', 'Grade', 'Step', 'Rate']]);

    $this->getJson(route('lookups.offices'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['id', 'code', 'description', 'abbr', 'ncode', 'active', 'divisions']]);

    $activeOffices = $this->getJson(route('lookups.offices', ['active' => 1]))->assertOk();
    foreach ($activeOffices->json() as $office) {
        expect($office['active'])->toBe(true);
    }
});
