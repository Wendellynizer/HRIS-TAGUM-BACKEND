<?php

use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('it deletes xPWD record when personal_addt.pwd is set to NO during update', function () {
    $service = app(PersonalInfoService::class);

    $person = $service->create([
        'surname' => 'Dela Cruz',
        'firstname' => 'Juan',
        'middlename' => 'Santos',
        'sex' => 'Male',
        'civil_status' => 'Single',
        'birthdate' => '1990-01-01',
        'citizenship' => 'Filipino',
        'personal_addt' => [
            'email_add' => 'pwd_test@example.com',
            'pwd' => 'YES',
            'rbarangay' => 'Barangay 1',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
            'rregion' => 'Region XI',
            'rzip' => '8100',
            'pbarangay' => 'Barangay 1',
            'pcity' => 'Tagum City',
            'pprovince' => 'Davao del Norte',
            'pregion' => 'Region XI',
            'pzip' => '8100',
            'gender' => 'Male',
        ],
        'pwd' => [
            'chronic' => 1,
            'psychosocial' => 0,
            'orthopedic' => 0,
            'communication' => 0,
            'learning' => 0,
            'mental' => 0,
            'visual' => 0,
        ],
    ]);

    $this->assertDatabaseHas('xPWD', [
        'Controlno' => $person->ControlNo,
        'chronic' => 1,
    ]);

    $updated = $service->update($person, [
        'personal_addt' => [
            'pwd' => 'NO',
        ],
    ]);

    expect($updated->personalInfoAdditional->PWD)->toBe('NO');
    expect($updated->pwd)->toBeNull();

    $this->assertDatabaseMissing('xPWD', [
        'Controlno' => $person->ControlNo,
    ]);
});

test('it deletes xPWD record when pwd is null during update', function () {
    $service = app(PersonalInfoService::class);

    $person = $service->create([
        'surname' => 'Dela Cruz',
        'firstname' => 'Juan',
        'middlename' => 'Santos',
        'sex' => 'Male',
        'civil_status' => 'Single',
        'birthdate' => '1990-01-01',
        'citizenship' => 'Filipino',
        'personal_addt' => [
            'email_add' => 'pwd_null_test@example.com',
            'pwd' => 'YES',
            'rbarangay' => 'Barangay 1',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
            'rregion' => 'Region XI',
            'rzip' => '8100',
            'pbarangay' => 'Barangay 1',
            'pcity' => 'Tagum City',
            'pprovince' => 'Davao del Norte',
            'pregion' => 'Region XI',
            'pzip' => '8100',
            'gender' => 'Male',
        ],
        'pwd' => [
            'chronic' => 0,
            'psychosocial' => 1,
            'orthopedic' => 0,
            'communication' => 0,
            'learning' => 0,
            'mental' => 0,
            'visual' => 0,
        ],
    ]);

    $this->assertDatabaseHas('xPWD', [
        'Controlno' => $person->ControlNo,
        'Psychosocial' => 1,
    ]);

    $updated = $service->update($person, [
        'pwd' => null,
    ]);

    expect($updated->pwd)->toBeNull();

    $this->assertDatabaseMissing('xPWD', [
        'Controlno' => $person->ControlNo,
    ]);
});

test('it preserves xPWD record when unrelated fields are updated', function () {
    $service = app(PersonalInfoService::class);

    $person = $service->create([
        'surname' => 'Dela Cruz',
        'firstname' => 'Juan',
        'middlename' => 'Santos',
        'sex' => 'Male',
        'civil_status' => 'Single',
        'birthdate' => '1990-01-01',
        'citizenship' => 'Filipino',
        'personal_addt' => [
            'email_add' => 'pwd_preserve_test@example.com',
            'pwd' => 'YES',
            'rbarangay' => 'Barangay 1',
            'rcity' => 'Tagum City',
            'rprovince' => 'Davao del Norte',
            'rregion' => 'Region XI',
            'rzip' => '8100',
            'pbarangay' => 'Barangay 1',
            'pcity' => 'Tagum City',
            'pprovince' => 'Davao del Norte',
            'pregion' => 'Region XI',
            'pzip' => '8100',
            'gender' => 'Male',
        ],
        'pwd' => [
            'chronic' => 1,
            'psychosocial' => 0,
            'orthopedic' => 0,
            'communication' => 0,
            'learning' => 0,
            'mental' => 0,
            'visual' => 0,
        ],
    ]);

    $this->assertDatabaseHas('xPWD', [
        'Controlno' => $person->ControlNo,
        'chronic' => 1,
    ]);

    $updated = $service->update($person, [
        'surname' => 'UpdatedSurname',
    ]);

    expect($updated->Surname)->toBe('UpdatedSurname');
    expect($updated->pwd)->not->toBeNull();

    $this->assertDatabaseHas('xPWD', [
        'Controlno' => $person->ControlNo,
        'chronic' => 1,
    ]);
});
