<?php

use App\Enums\CitizenshipStatus;
use App\Http\Resources\PDSResource;
use App\Models\PersonalInfo;
use App\Models\PersonalInfoAdditional;
use Illuminate\Http\Request;
use Tests\TestCase;

uses(TestCase::class);

test('CitizenshipStatus enum normalizes values correctly', function (?string $input, ?string $expected) {
    expect(CitizenshipStatus::tryFromValue($input)?->value)->toBe($expected);
})->with([
    ['byBirth', 'byBirth'],
    ['BYBIRTH', 'byBirth'],
    ['bybirth', 'byBirth'],
    ['ByBirth', 'byBirth'],
    ['by birth', 'byBirth'],
    ['BY BIRTH', 'byBirth'],
    ['by_birth', 'byBirth'],
    ['BY_BIRTH', 'byBirth'],
    ['by-birth', 'byBirth'],

    ['byNaturalization', 'byNaturalization'],
    ['BYNATURALIZATION', 'byNaturalization'],
    ['bynaturalization', 'byNaturalization'],
    ['ByNaturalization', 'byNaturalization'],
    ['by naturalization', 'byNaturalization'],
    ['BY NATURALIZATION', 'byNaturalization'],
    ['by_naturalization', 'byNaturalization'],
    ['BY_NATURALIZATION', 'byNaturalization'],
    ['by-naturalization', 'byNaturalization'],

    [null, null],
    ['null', null],
    ['NULL', null],
    ['Null', null],
    ['', null],
    ['   ', null],
    ['unknown_status', null],
]);

test('PDSResource normalizes citizenship_status correctly in resource response', function (?string $dbValue, ?string $expected) {
    $personalInfo = new PersonalInfo;
    $personalInfo->PMID = 1;
    $personalInfo->ControlNo = '000001';
    $personalInfo->Surname = 'Dela Cruz';
    $personalInfo->Firstname = 'Juan';
    $personalInfo->Middlename = 'Santos';
    $personalInfo->Sex = 'MALE';
    $personalInfo->CivilStatus = 'SINGLE';
    $personalInfo->Citizenship = 'FILIPINO';
    $personalInfo->Religion = 'CATHOLIC';
    $personalInfo->BirthDate = now();
    $personalInfo->FatherBirth = now();
    $personalInfo->MotherBirth = now();
    $personalInfo->IssuedOn = now();

    $additional = new PersonalInfoAdditional;
    $additional->ID = 1;
    $additional->ControlNo = '000001';
    $additional->datefiled = now();
    $additional->citizenshipStatus = $dbValue;

    $personalInfo->setRelation('personalInfoAdditional', $additional);

    $resource = new PDSResource($personalInfo);
    $data = $resource->toResponse(Request::create('/api/pds/1'))->getData(true)['data'];

    expect($data['personal_addt']['citizenship_status'])->toBe($expected);
})->with([
    ['byBirth', 'byBirth'],
    ['BYBIRTH', 'byBirth'],
    ['byNaturalization', 'byNaturalization'],
    ['BYNATURALIZATION', 'byNaturalization'],
    ['null', null],
    ['NULL', null],
    ['', null],
    ['   ', null],
    [null, null],
]);
