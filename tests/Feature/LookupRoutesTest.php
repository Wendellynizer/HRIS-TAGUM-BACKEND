<?php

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
});

test('can retrieve municipalities with optional province filter', function () {
    $province1 = Province::factory()->create();
    $province2 = Province::factory()->create();

    Municipality::factory()->create(['province_id' => $province1->province_id]);
    Municipality::factory()->create(['province_id' => $province2->province_id]);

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
        ->assertJsonStructure(['*' => ['PMID', 'Codes', 'Descriptions']]);

    $this->getJson(route('lookups.civil-services'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['PMID', 'Codes', 'Descriptions']]);

    $this->getJson(route('lookups.educations'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['PMID', 'Codes', 'Descriptions']]);

    $this->getJson(route('lookups.salaries'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['PMID', 'Grade', 'Step', 'Rate']]);

    $this->getJson(route('lookups.offices'))
        ->assertOk()
        ->assertJsonStructure(['*' => ['PMID', 'Codes', 'Descriptions', 'Abbr', 'NCode', 'Active']]);

    $activeOffices = $this->getJson(route('lookups.offices', ['active' => 1]))->assertOk();
    foreach ($activeOffices->json() as $office) {
        expect($office['Active'])->toBe(true);
    }
});
