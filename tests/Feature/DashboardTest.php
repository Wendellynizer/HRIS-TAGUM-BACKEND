<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\Announcement;
use App\Models\HrisUser;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    Sanctum::actingAs($this->user, ['*']);
});

test('it requires authentication to access dashboard content', function () {
    auth('sanctum')->forgetUser();

    $response = $this->getJson(route('dashboard.index'));

    $response->assertUnauthorized();
});

test('it returns complete dashboard statistics and lists', function () {
    $response = $this->getJson(route('dashboard.index'));

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ])
        ->assertJsonStructure([
            'success',
            'data' => [
                'as_of_date',
                'total_active_employees',
                'total_active_elective',
                'total_active_appointed',
                'total_active_co_terminous',
                'total_active_permanent',
                'total_active_casual',
                'total_active_job_order',
                'total_active_honorarium',
                'active_counts_by_type' => [
                    'elective',
                    'appointed',
                    'co_terminous',
                    'permanent',
                    'casual',
                    'job_order',
                    'honorarium',
                ],
                'gender_counts' => [
                    'male',
                    'female',
                    'unspecified',
                ],
                'contract_monitoring' => [
                    'casual',
                    'job_order',
                    'total',
                ],
                'contracts_ending_soon',
                'approaching_retirement',
                'senior_employees',
                'announcements',
            ],
        ]);

    $data = $response->json('data');

    expect($data['total_active_employees'])->toBeGreaterThanOrEqual(0)
        ->and($data['gender_counts']['male'] + $data['gender_counts']['female'])->toBeLessThanOrEqual($data['total_active_employees'])
        ->and($data['contract_monitoring']['total'])->toBe($data['contract_monitoring']['casual'] + $data['contract_monitoring']['job_order']);
});

test('it returns max 5 announcements', function () {
    for ($i = 1; $i <= 7; $i++) {
        Announcement::create([
            'Announcement' => "Announcement Test {$i}",
            'img' => null,
        ]);
    }

    $response = $this->getJson(route('dashboard.index'));

    $response->assertOk();
    $announcements = $response->json('data.announcements');

    expect(count($announcements))->toBeLessThanOrEqual(5);
});

test('it accurately identifies employees approaching retirement and aged 65 and above', function () {
    $asOfDate = Carbon::parse('2026-10-21');

    // 1. Employee turning 65 in 3 months (approaching retirement)
    $turning65Birth = $asOfDate->copy()->addMonths(3)->subYears(65)->toDateString();
    DB::table('xPersonal')->insert([
        'ControlNo' => 'DASH_RET_01',
        'Surname' => 'Retiree',
        'Firstname' => 'Soon',
        'Middlename' => 'Test',
        'BirthDate' => $turning65Birth,
        'Sex' => 'MALE',
    ]);
    DB::table('xService')->insert([
        'ControlNo' => 'DASH_RET_01',
        'FromDate' => '2020-01-01',
        'ToDate' => '2028-01-01',
        'DesigCode' => '001',
        'Designation' => 'SENIOR OFFICER',
        'StatCode' => '01',
        'Status' => 'PERMANENT',
        'OffCode' => '01',
        'Office' => 'CITY MAYOR OFFICE',
        'BranCode' => '01',
        'Branch' => 'MAIN',
        'RateDay' => 500,
        'RateMon' => 15000,
        'RateYear' => 180000,
        'AppCode' => 1,
        'DivCode' => '01',
        'Divisions' => 'DIV1',
        'SecCode' => '01',
        'Sections' => 'SEC1',
        'Grades' => '1',
        'Steps' => '1',
    ]);

    // 2. Employee already 66 (senior employee 65+)
    $seniorBirth = $asOfDate->copy()->subYears(66)->toDateString();
    DB::table('xPersonal')->insert([
        'ControlNo' => 'DASH_SEN_02',
        'Surname' => 'Elder',
        'Firstname' => 'Senior',
        'Middlename' => 'Test',
        'BirthDate' => $seniorBirth,
        'Sex' => 'FEMALE',
    ]);
    DB::table('xService')->insert([
        'ControlNo' => 'DASH_SEN_02',
        'FromDate' => '2020-01-01',
        'ToDate' => '2028-01-01',
        'DesigCode' => '002',
        'Designation' => 'CHIEF SPECIALIST',
        'StatCode' => '01',
        'Status' => 'PERMANENT',
        'OffCode' => '01',
        'Office' => 'CITY ADMIN OFFICE',
        'BranCode' => '01',
        'Branch' => 'MAIN',
        'RateDay' => 600,
        'RateMon' => 18000,
        'RateYear' => 216000,
        'AppCode' => 1,
        'DivCode' => '01',
        'Divisions' => 'DIV1',
        'SecCode' => '01',
        'Sections' => 'SEC1',
        'Grades' => '2',
        'Steps' => '1',
    ]);

    $response = $this->getJson(route('dashboard.index', ['as_of_date' => '2026-10-21']));

    $response->assertOk();

    $approaching = collect($response->json('data.approaching_retirement'));
    $retiree = $approaching->firstWhere('control_no', 'DASH_RET_01');
    expect($retiree)->not->toBeNull()
        ->and($retiree['current_age'])->toBe(64)
        ->and($retiree['birth_date'])->toBe($turning65Birth)
        ->and($retiree['retirement_date'])->toBe(Carbon::parse($turning65Birth)->addYears(65)->toDateString());

    $seniors = collect($response->json('data.senior_employees'));
    $senior = $seniors->firstWhere('control_no', 'DASH_SEN_02');
    expect($senior)->not->toBeNull()
        ->and($senior['age'])->toBe(66)
        ->and($senior['birth_date'])->toBe($seniorBirth);
});

test('it tracks casual and job order contracts ending within 2 months', function () {
    $asOfDate = Carbon::parse('2026-10-21');

    // Contract ending in 15 days (CASUAL)
    $casualEndDate = $asOfDate->copy()->addDays(15)->toDateString();
    DB::table('xPersonal')->insert([
        'ControlNo' => 'DASH_CAS_01',
        'Surname' => 'CasualGuy',
        'Firstname' => 'Bob',
        'Middlename' => 'Test',
        'BirthDate' => '1990-01-01',
        'Sex' => 'MALE',
    ]);
    DB::table('xService')->insert([
        'ControlNo' => 'DASH_CAS_01',
        'FromDate' => '2026-01-01',
        'ToDate' => $casualEndDate,
        'DesigCode' => '003',
        'Designation' => 'CASUAL CLERK',
        'StatCode' => '02',
        'Status' => 'CASUAL',
        'OffCode' => '01',
        'Office' => 'TREASURY',
        'BranCode' => '01',
        'Branch' => 'MAIN',
        'RateDay' => 450,
        'RateMon' => 12000,
        'RateYear' => 144000,
        'AppCode' => 1,
        'DivCode' => '01',
        'Divisions' => 'DIV1',
        'SecCode' => '01',
        'Sections' => 'SEC1',
        'Grades' => '1',
        'Steps' => '1',
    ]);

    // Contract ending in 45 days (JOB ORDER)
    $joEndDate = $asOfDate->copy()->addDays(45)->toDateString();
    DB::table('xPersonal')->insert([
        'ControlNo' => 'DASH_JO_02',
        'Surname' => 'JobWorker',
        'Firstname' => 'Alice',
        'Middlename' => 'Test',
        'BirthDate' => '1995-05-05',
        'Sex' => 'FEMALE',
    ]);
    DB::table('xService')->insert([
        'ControlNo' => 'DASH_JO_02',
        'FromDate' => '2026-01-01',
        'ToDate' => $joEndDate,
        'DesigCode' => '004',
        'Designation' => 'JO ASSISTANT',
        'StatCode' => '03',
        'Status' => 'JOB ORDER',
        'OffCode' => '01',
        'Office' => 'ASSESSOR',
        'BranCode' => '01',
        'Branch' => 'MAIN',
        'RateDay' => 400,
        'RateMon' => 10000,
        'RateYear' => 120000,
        'AppCode' => 1,
        'DivCode' => '01',
        'Divisions' => 'DIV1',
        'SecCode' => '01',
        'Sections' => 'SEC1',
        'Grades' => '1',
        'Steps' => '1',
    ]);

    $response = $this->getJson(route('dashboard.index', ['as_of_date' => '2026-10-21']));

    $response->assertOk();

    $monitoring = $response->json('data.contract_monitoring');
    expect($monitoring['casual'])->toBeGreaterThanOrEqual(1)
        ->and($monitoring['job_order'])->toBeGreaterThanOrEqual(1);

    $endingSoon = collect($response->json('data.contracts_ending_soon'));
    expect($endingSoon->firstWhere('control_no', 'DASH_CAS_01'))->not->toBeNull()
        ->and($endingSoon->firstWhere('control_no', 'DASH_JO_02'))->not->toBeNull();
});
