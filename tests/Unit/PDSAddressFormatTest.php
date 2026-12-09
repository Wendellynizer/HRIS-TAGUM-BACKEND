<?php

namespace Tests\Unit;

use App\Mappers\PersonalInfoMapper;
use App\Repositories\PersonalInfoRepository;
use App\Services\PersonalInfoService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class PersonalInfoAddressFormatTest extends TestCase
{
    private PersonalInfoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = $this->createMock(PersonalInfoRepository::class);
        $mapper = new PersonalInfoMapper;

        $this->service = new PersonalInfoService($repository, $mapper);
    }

    private function callFormatResidentialAddress(array $addt): ?string
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('formatResidentialAddress');
        $method->setAccessible(true);

        return $method->invoke($this->service, $addt);
    }

    public function test_it_formats_address_with_all_components(): void
    {
        $result = $this->callFormatResidentialAddress([
            'rhouse' => 'Blk 1 Lot 2',
            'rstreet' => 'Mabini St.',
            'rsubdivision' => 'Villa Mercedes',
            'rbarangay' => 'Apokon',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
        ]);

        $this->assertSame('Blk 1 Lot 2 Mabini St. Villa Mercedes, Apokon, Tagum City, Davao del Norte', $result);
    }

    public function test_it_formats_address_with_only_street(): void
    {
        $result = $this->callFormatResidentialAddress([
            'rstreet' => 'Pioneer Avenue',
            'rbarangay' => 'Magugpo Poblacion',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
        ]);

        $this->assertSame('Pioneer Avenue, Magugpo Poblacion, Tagum City, Davao del Norte', $result);
    }

    public function test_it_formats_address_with_only_subdivision(): void
    {
        $result = $this->callFormatResidentialAddress([
            'rsubdivision' => 'Green Valley',
            'rbarangay' => 'Mankilam',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
        ]);

        $this->assertSame('Green Valley, Mankilam, Tagum City, Davao del Norte', $result);
    }

    public function test_it_formats_address_without_house_street_subdivision(): void
    {
        $result = $this->callFormatResidentialAddress([
            'rbarangay' => 'Canocotan',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
        ]);

        $this->assertSame('Canocotan, Tagum City, Davao del Norte', $result);
    }

    public function test_it_returns_null_when_all_residential_fields_are_empty(): void
    {
        $result = $this->callFormatResidentialAddress([
            'rhouse' => '',
            'rstreet' => ' ',
            'rsubdivision' => null,
            'rbarangay' => '',
            'rcity' => '',
            'rprovince' => '',
        ]);

        $this->assertNull($result);
    }

    private function callHasResidentialAddress(array $addt): bool
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('hasResidentialAddress');
        $method->setAccessible(true);

        return $method->invoke($this->service, $addt);
    }

    public function test_has_residential_address_returns_true_if_at_least_one_residential_key_is_present(): void
    {
        $this->assertTrue($this->callHasResidentialAddress(['rbarangay' => 'Apokon']));
        $this->assertTrue($this->callHasResidentialAddress(['rhouse' => '101']));
        $this->assertTrue($this->callHasResidentialAddress(['rcity' => 'Tagum']));
    }

    public function test_has_residential_address_returns_false_if_no_residential_keys_are_present(): void
    {
        $this->assertFalse($this->callHasResidentialAddress([
            'email_add' => 'test@example.com',
            'mobile_no' => '09123456789',
        ]));
    }
}
