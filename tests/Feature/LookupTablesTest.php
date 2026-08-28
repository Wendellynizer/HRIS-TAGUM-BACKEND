<?php

use App\Models\Branch;
use App\Models\CivilService;
use App\Models\Education;
use App\Models\Municipality;
use App\Models\Office;
use App\Models\Province;
use App\Models\Region;
use App\Models\Salary;
use Database\Seeders\BranchSeeder;
use Database\Seeders\CivilServiceSeeder;
use Database\Seeders\EducationSeeder;
use Database\Seeders\MunicipalitySeeder;
use Database\Seeders\OfficeSeeder;
use Database\Seeders\ProvinceSeeder;
use Database\Seeders\RegionSeeder;
use Database\Seeders\SalarySeeder;

test('it can seed and query all lookup tables', function () {
    $this->seed(BranchSeeder::class);
    $this->seed(CivilServiceSeeder::class);
    $this->seed(EducationSeeder::class);
    $this->seed(MunicipalitySeeder::class);
    $this->seed(OfficeSeeder::class);
    $this->seed(ProvinceSeeder::class);
    $this->seed(RegionSeeder::class);
    $this->seed(SalarySeeder::class);

    expect(Branch::count())->toBeGreaterThan(0)
        ->and(CivilService::count())->toBeGreaterThan(0)
        ->and(Education::count())->toBeGreaterThan(0)
        ->and(Municipality::count())->toBeGreaterThan(0)
        ->and(Province::count())->toBeGreaterThan(0)
        ->and(Region::count())->toBeGreaterThan(0);
});

test('it can create records via factories', function () {
    $branch = Branch::factory()->create();
    $civilService = CivilService::factory()->create();
    $education = Education::factory()->create();
    $office = Office::factory()->create();
    $salary = Salary::factory()->create();
    $region = Region::factory()->create();
    $province = Province::factory()->create(['region_id' => $region->region_id]);
    $municipality = Municipality::factory()->create(['province_id' => $province->province_id]);

    expect($branch)->toBeInstanceOf(Branch::class)
        ->and($civilService)->toBeInstanceOf(CivilService::class)
        ->and($education)->toBeInstanceOf(Education::class)
        ->and($office)->toBeInstanceOf(Office::class)
        ->and($salary)->toBeInstanceOf(Salary::class)
        ->and($province->region->region_id)->toBe($region->region_id)
        ->and($municipality->province->province_id)->toBe($province->province_id);
});
