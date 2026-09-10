<?php

namespace Tests\Unit;

use App\Http\Resources\EmployeeProfile\EmployeeProfileResource;
use App\Models\PersonalInfo;
use App\Models\PersonalInfoAdditional;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class EmployeeProfileAddressFormatTest extends TestCase
{
    public function test_it_uses_address_when_address_is_present(): void
    {
        $person = new PersonalInfo([
            'PMID' => 1,
            'ControlNo' => 'EMP-001',
            'Address' => 'Specific Address Provided',
        ]);

        $additional = new PersonalInfoAdditional([
            'Rhouse' => 'Blk 1 Lot 2',
            'Rstreet' => 'Mabini St.',
            'Rsubdivision' => 'Villa Mercedes',
            'Rbarangay' => 'Apokon',
            'Rcity' => 'Tagum City',
            'Rprovince' => 'Davao del Norte',
        ]);
        $person->setRelation('personalInfoAdditional', $additional);

        $resource = new EmployeeProfileResource($person);
        $result = $resource->toArray(Request::create('/'));

        $this->assertSame('Specific Address Provided', $result['address']);
    }

    public function test_it_combines_residential_address_when_address_is_null(): void
    {
        $person = new PersonalInfo([
            'PMID' => 1,
            'ControlNo' => 'EMP-001',
            'Address' => null,
        ]);

        $additional = new PersonalInfoAdditional([
            'Rhouse' => 'Blk 1 Lot 2',
            'Rstreet' => 'Mabini St.',
            'Rsubdivision' => 'Villa Mercedes',
            'Rbarangay' => 'Apokon',
            'Rcity' => 'Tagum City',
            'Rprovince' => 'Davao del Norte',
        ]);
        $person->setRelation('personalInfoAdditional', $additional);

        $resource = new EmployeeProfileResource($person);
        $result = $resource->toArray(Request::create('/'));

        $this->assertSame('Blk 1 Lot 2 Mabini St. Villa Mercedes, Apokon, Tagum City, Davao del Norte', $result['address']);
    }

    public function test_it_combines_residential_address_when_address_is_empty_string_or_whitespace(): void
    {
        $person = new PersonalInfo([
            'PMID' => 1,
            'ControlNo' => 'EMP-001',
            'Address' => '   ',
        ]);

        $additional = new PersonalInfoAdditional([
            'Rstreet' => 'Pioneer Avenue',
            'Rbarangay' => 'Magugpo Poblacion',
            'Rcity' => 'Tagum City',
            'Rprovince' => 'Davao del Norte',
        ]);
        $person->setRelation('personalInfoAdditional', $additional);

        $resource = new EmployeeProfileResource($person);
        $result = $resource->toArray(Request::create('/'));

        $this->assertSame('Pioneer Avenue, Magugpo Poblacion, Tagum City, Davao del Norte', $result['address']);
    }

    public function test_it_formats_residential_address_with_partial_components(): void
    {
        $person = new PersonalInfo([
            'PMID' => 1,
            'ControlNo' => 'EMP-001',
            'Address' => null,
        ]);

        $additional = new PersonalInfoAdditional([
            'Rbarangay' => 'Canocotan',
            'Rcity' => 'Tagum City',
            'Rprovince' => 'Davao del Norte',
        ]);
        $person->setRelation('personalInfoAdditional', $additional);

        $resource = new EmployeeProfileResource($person);
        $result = $resource->toArray(Request::create('/'));

        $this->assertSame('Canocotan, Tagum City, Davao del Norte', $result['address']);
    }

    public function test_it_returns_null_when_address_is_null_and_additional_is_null(): void
    {
        $person = new PersonalInfo([
            'PMID' => 1,
            'ControlNo' => 'EMP-001',
            'Address' => null,
        ]);
        $person->setRelation('personalInfoAdditional', null);

        $resource = new EmployeeProfileResource($person);
        $result = $resource->toArray(Request::create('/'));

        $this->assertNull($result['address']);
    }

    public function test_it_returns_null_when_address_and_all_residential_columns_are_empty(): void
    {
        $person = new PersonalInfo([
            'PMID' => 1,
            'ControlNo' => 'EMP-001',
            'Address' => '',
        ]);

        $additional = new PersonalInfoAdditional([
            'Rhouse' => '',
            'Rstreet' => '   ',
            'Rsubdivision' => null,
            'Rbarangay' => '',
            'Rcity' => null,
            'Rprovince' => '',
        ]);
        $person->setRelation('personalInfoAdditional', $additional);

        $resource = new EmployeeProfileResource($person);
        $result = $resource->toArray(Request::create('/'));

        $this->assertNull($result['address']);
    }
}
