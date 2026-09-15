<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Services\PersonalInfoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $admin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);
    Sanctum::actingAs($admin, ['*']);

    $service = app(PersonalInfoService::class);
    $this->person = $service->create([
        'surname' => 'ValidationSurname',
        'firstname' => 'ValidationFirstname',
        'sex' => 'Male',
        'civil_status' => 'Single',
        'birthdate' => '1990-01-01',
    ]);
});

/*
|--------------------------------------------------------------------------
| Validation Tests using Datasets
|--------------------------------------------------------------------------
*/

test('questionnaire fields only accept YES or NO', function (string $field, string $invalidValue) {
    $response = $this->postJson(route('update', $this->person), [
        $field => $invalidValue,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'q1 invalid' => ['q1', 'MAYBE'],
    'q11 invalid' => ['q11', 'TRUE'],
    'q2 invalid' => ['q2', '1'],
    'q22 invalid' => ['q22', 'FALSE'],
    'q3 invalid' => ['q3', 'UNKNOWN'],
    'q4 invalid' => ['q4', 'YESNO'],
    'q5 invalid' => ['q5', 'N/A'],
    'q6 invalid' => ['q6', '0'],
    'q7 invalid' => ['q7', 'INVALID'],
]);

test('date fields must be valid dates', function (string $field, string $invalidDate) {
    $response = $this->postJson(route('update', $this->person), [
        $field => $invalidDate,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'birthdate' => ['birthdate', 'not-a-date'],
    'father_birth' => ['father_birth', '2020-99-99'],
    'mother_birth' => ['mother_birth', 'invalid-date-format'],
    'issued_on' => ['issued_on', 'abcdef'],
    'date_accomplished' => ['date_accomplished', '2023-13-45'],
]);

test('numeric scalar fields must be numeric within range', function (string $field, mixed $invalidValue) {
    $response = $this->postJson(route('update', $this->person), [
        $field => $invalidValue,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'heights string' => ['heights', 'tall'],
    'heights out of bounds' => ['heights', 1500.00],
    'weights string' => ['weights', 'heavy'],
    'weights out of bounds' => ['weights', -5.00],
]);

test('demographic flags in personal_addt only accept YES or NO', function (string $field, string $invalidValue) {
    $response = $this->postJson(route('update', $this->person), [
        'personal_addt' => [
            $field => $invalidValue,
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(["personal_addt.{$field}"]);
})->with([
    'ip' => ['ip', 'MAYBE'],
    'pwd' => ['pwd', '1'],
    'solo_p' => ['solo_p', 'NONE'],
]);

test('string length limits are enforced', function (string $field, int $maxLen) {
    $response = $this->postJson(route('update', $this->person), [
        $field => str_repeat('X', $maxLen + 1),
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'surname max 100' => ['surname', 100],
    'firstname max 100' => ['firstname', 100],
    'middlename max 100' => ['middlename', 100],
    'sex max 20' => ['sex', 20],
    'civil_status max 50' => ['civil_status', 50],
    'maidenname max 150' => ['maidenname', 150],
    'spouse_name max 150' => ['spouse_name', 150],
    'occupation max 150' => ['occupation', 150],
    'tin_no max 50' => ['tin_no', 50],
    'citizenship max 100' => ['citizenship', 100],
    'blood_type max 10' => ['blood_type', 10],
    'address max 500' => ['address', 500],
    'tel_no max 50' => ['tel_no', 50],
]);

/*
|--------------------------------------------------------------------------
| HasMany Validation on Creation / Update / Deletion
|--------------------------------------------------------------------------
*/

test('education.created requires school', function () {
    $response = $this->postJson(route('update', $this->person), [
        'education' => [
            'created' => [
                ['degree' => 'BS IT'], // missing school
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['education.created.0.school']);
});

test('civil_service.created requires service', function () {
    $response = $this->postJson(route('update', $this->person), [
        'civil_service' => [
            'created' => [
                ['rates' => '85%'], // missing service
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['civil_service.created.0.service']);
});

test('experience.created requires position and company', function () {
    $response = $this->postJson(route('update', $this->person), [
        'experience' => [
            'created' => [
                ['salary' => 50000],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors([
            'experience.created.0.position',
            'experience.created.0.company',
        ]);
});

test('experience.created is_government only accepts YES or NO', function () {
    $response = $this->postJson(route('update', $this->person), [
        'experience' => [
            'created' => [
                ['position' => 'Dev', 'company' => 'Corp', 'is_government' => 'MAYBE'],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['experience.created.0.is_government']);
});

test('ngo.created requires org_name', function () {
    $response = $this->postJson(route('update', $this->person), [
        'ngo' => [
            'created' => [
                ['no_hours' => 10],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['ngo.created.0.org_name']);
});

test('non_academic.created requires non_academic_name', function () {
    $response = $this->postJson(route('update', $this->person), [
        'non_academic' => [
            'created' => [
                ['non_academic_name' => ''],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['non_academic.created.0.non_academic_name']);
});

test('organization.created requires org_name', function () {
    $response = $this->postJson(route('update', $this->person), [
        'organization' => [
            'created' => [
                ['org_name' => ''],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['organization.created.0.org_name']);
});

test('references.created requires name', function () {
    $response = $this->postJson(route('update', $this->person), [
        'references' => [
            'created' => [
                ['tel_no' => '123'],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['references.created.0.name']);
});

test('skills_list.created requires skill_name', function () {
    $response = $this->postJson(route('update', $this->person), [
        'skills_list' => [
            'created' => [
                ['skill_name' => ''],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['skills_list.created.0.skill_name']);
});

test('trainings.created requires training_name', function () {
    $response = $this->postJson(route('update', $this->person), [
        'trainings' => [
            'created' => [
                ['conductor' => 'Trainer'],
            ],
        ],
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['trainings.created.0.training_name']);
});
