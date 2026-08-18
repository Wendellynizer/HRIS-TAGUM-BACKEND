<?php

use App\Enums\ApprovalStatus;
use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Enums\UpdateType;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('submitting personal info updates creates 1 row per changed field in tblPDSUpdates', function () {
    $controlNo = str_pad((string) (((int) PersonalInfo::max('ControlNo')) + 1), 6, '0', STR_PAD_LEFT);

    $personalInfo = PersonalInfo::create([
        'ControlNo' => $controlNo,
        'Surname' => 'Dela Cruz',
        'Firstname' => 'Juan',
        'Middlename' => 'Santos',
        'Sex' => Gender::Male->value,
        'CivilStatus' => CivilStatus::Single->value,
        'BirthDate' => '1990-01-01',
        'Religion' => null,
    ]);

    $response = $this->postJson(route('request-update', $personalInfo), [
        [
            'field' => 'civil_status',
            'dfrom' => 'SINGLE',
            'dto' => 'MARRIED',
            'type' => 'Edit',
        ],
        [
            'field' => 'religion',
            'dfrom' => null,
            'dto' => 'Roman Catholic',
            'type' => 'Add',
        ],
        [
            'field' => 'email_add',
            'dfrom' => null,
            'dto' => 'juan@example.com',
            'type' => 'Add',
        ],
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Personal Data Sheet update request has been sent.',
        ]);

    $sessionId = $response->json('data.session_id');
    expect($sessionId)->toBe('1');
    expect($response->json('data.count'))->toBe(3);

    // Assert 3 rows in tblPDSUpdates
    $updates = PersonalInfoUpdate::where('ControlNo', $controlNo)->get();
    expect($updates)->toHaveCount(3);

    // Verify all rows share the same sessionID and status
    foreach ($updates as $update) {
        expect($update->sessionID)->toBe('1');
        expect($update->status)->toBe(ApprovalStatus::Pending);
        expect($update->ControlNo)->toBe($controlNo);
    }

    // Row 1: CivilStatus (Edit)
    $civilStatusUpdate = $updates->firstWhere('col', 'CivilStatus');
    expect($civilStatusUpdate)->not->toBeNull();
    expect($civilStatusUpdate->type)->toBe(UpdateType::Edit);
    expect($civilStatusUpdate->label)->toBe('Civil Status');
    expect($civilStatusUpdate->Dfrom)->toBe('SINGLE');
    expect($civilStatusUpdate->Dto)->toBe('MARRIED');

    // Row 2: Religion (Add)
    $religionUpdate = $updates->firstWhere('col', 'Religion');
    expect($religionUpdate)->not->toBeNull();
    expect($religionUpdate->type)->toBe(UpdateType::Add);
    expect($religionUpdate->label)->toBe('Religion');
    expect($religionUpdate->Dfrom)->toBeNull();
    expect($religionUpdate->Dto)->toBe('Roman Catholic');

    // Row 3: EmailAdd (Add)
    $emailUpdate = $updates->firstWhere('col', 'EmailAdd');
    expect($emailUpdate)->not->toBeNull();
    expect($emailUpdate->type)->toBe(UpdateType::Add);
    expect($emailUpdate->label)->toBe('Email Address');
    expect($emailUpdate->Dfrom)->toBeNull();
    expect($emailUpdate->Dto)->toBe('juan@example.com');
});

test('sessionID increments independently per ControlNo', function () {
    $max = (int) PersonalInfo::max('ControlNo');
    $c1 = str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    $c2 = str_pad((string) ($max + 2), 6, '0', STR_PAD_LEFT);

    $person1 = PersonalInfo::create([
        'ControlNo' => $c1,
        'Surname' => 'Santos',
        'Firstname' => 'Maria',
        'Sex' => Gender::Female->value,
        'CivilStatus' => CivilStatus::Single->value,
        'BirthDate' => '1995-05-05',
    ]);

    $person2 = PersonalInfo::create([
        'ControlNo' => $c2,
        'Surname' => 'Reyes',
        'Firstname' => 'Pedro',
        'Sex' => Gender::Male->value,
        'CivilStatus' => CivilStatus::Single->value,
        'BirthDate' => '1992-02-02',
    ]);

    // First update for person 1 -> sessionID = 1
    $res1 = $this->postJson(route('request-update', $person1), [
        [
            'field' => 'surname',
            'dfrom' => 'Santos',
            'dto' => 'Santos-Cruz',
            'type' => 'Edit',
        ],
    ]);
    $res1->assertOk();
    expect($res1->json('data.session_id'))->toBe('1');

    // Second update for person 1 -> sessionID = 2
    $res2 = $this->postJson(route('request-update', $person1), [
        [
            'field' => 'surname',
            'dfrom' => 'Santos-Cruz',
            'dto' => 'Cruz',
            'type' => 'Edit',
        ],
    ]);
    $res2->assertOk();
    expect($res2->json('data.session_id'))->toBe('2');

    // First update for person 2 -> sessionID = 1 (independent from person 1)
    $res3 = $this->postJson(route('request-update', $person2), [
        [
            'field' => 'surname',
            'dfrom' => 'Reyes',
            'dto' => 'Reyes-Tan',
            'type' => 'Edit',
        ],
    ]);
    $res3->assertOk();
    expect($res3->json('data.session_id'))->toBe('1');

    // Second update for person 2 -> sessionID = 2
    $res4 = $this->postJson(route('request-update', $person2), [
        [
            'field' => 'surname',
            'dfrom' => 'Reyes-Tan',
            'dto' => 'Tan',
            'type' => 'Edit',
        ],
    ]);
    $res4->assertOk();
    expect($res4->json('data.session_id'))->toBe('2');
});

test('validation fails when field is unknown or unsupported', function () {
    $controlNo = str_pad((string) (((int) PersonalInfo::max('ControlNo')) + 1), 6, '0', STR_PAD_LEFT);

    $personalInfo = PersonalInfo::create([
        'ControlNo' => $controlNo,
        'Surname' => 'Santos',
        'Firstname' => 'Maria',
        'Sex' => Gender::Female->value,
        'CivilStatus' => CivilStatus::Single->value,
        'BirthDate' => '1995-05-05',
    ]);

    $response = $this->postJson(route('request-update', $personalInfo), [
        [
            'field' => 'UnknownColumn',
            'dfrom' => 'Santos',
            'dto' => 'Cruz',
            'type' => 'Edit',
        ],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['0.field']);
    expect($response->json('errors')['0.field'][0])->toBe('The selected 0.field is an unknown or unsupported field.');
});

test('custom label is used when provided in payload', function () {
    $controlNo = str_pad((string) (((int) PersonalInfo::max('ControlNo')) + 1), 6, '0', STR_PAD_LEFT);

    $personalInfo = PersonalInfo::create([
        'ControlNo' => $controlNo,
        'Surname' => 'Santos',
        'Firstname' => 'Maria',
        'Sex' => Gender::Female->value,
        'CivilStatus' => CivilStatus::Single->value,
        'BirthDate' => '1995-05-05',
    ]);

    $response = $this->postJson(route('request-update', $personalInfo), [
        [
            'field' => 'civil_status',
            'label' => 'Custom Civil Status Label',
            'dfrom' => 'SINGLE',
            'dto' => 'MARRIED',
            'type' => 'Edit',
        ],
    ]);

    $response->assertOk();

    $update = PersonalInfoUpdate::where('ControlNo', $controlNo)->first();
    expect($update)->not->toBeNull();
    expect($update->label)->toBe('Custom Civil Status Label');
});
