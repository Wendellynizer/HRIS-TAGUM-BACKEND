<?php

use App\Enums\ApprovalStatus;
use App\Models\HrisUser;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\PDSUpdateHistory;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Config::set('database.default', 'sqlite');
    Config::set('database.connections.sqlite.database', ':memory:');
    DB::purge('sqlite');

    Schema::create('xPersonal', function (Blueprint $table) {
        $table->increments('PMID');
        $table->string('ControlNo', 10)->nullable();
        $table->string('Surname')->nullable();
        $table->string('Firstname')->nullable();
        $table->string('Middlename')->nullable();
    });

    Schema::create('tblERMSAdmin', function (Blueprint $table) {
        $table->increments('ID');
        $table->string('ControlNo', 10)->nullable();
        $table->integer('TableID')->nullable();
        $table->string('TableName', 50)->nullable();
        $table->date('ActionDate')->nullable();
    });

    Schema::create('tblPDSUpdates', function (Blueprint $table) {
        $table->increments('ID');
        $table->string('ControlNo', 50)->nullable();
        $table->string('type')->nullable();
        $table->string('col')->nullable();
        $table->string('label')->nullable();
        $table->string('Dfrom')->nullable();
        $table->string('Dto')->nullable();
        $table->string('status')->nullable();
        $table->integer('sessionID')->nullable();
        $table->string('remarks')->nullable();
        $table->date('RequestDate')->nullable();
    });

    Schema::create('tblPDSUpdatesChild', function (Blueprint $table) {
        $table->increments('ID');
        $table->string('Controlno', 50)->nullable();
        $table->string('ChildName')->nullable();
        $table->date('Birthdate')->nullable();
        $table->string('type')->nullable();
        $table->string('status')->nullable();
        $table->string('img')->nullable();
        $table->date('RequestDate')->nullable();
        $table->string('remarks')->nullable();
    });
});

test('history paginates PDSUpdateHistory records with pds update data and status', function () {
    DB::table('xPersonal')->insert([
        [
            'ControlNo' => '016200',
            'Surname' => 'Admin',
            'Firstname' => 'User',
            'Middlename' => null,
        ],
        [
            'ControlNo' => '000123',
            'Surname' => 'Doe',
            'Firstname' => 'Jane',
            'Middlename' => 'M',
        ],
    ]);

    $personalUpdate = PersonalInfoUpdate::create([
        'ControlNo' => '000123',
        'sessionID' => 1,
        'type' => 'Edit',
        'col' => 'Surname',
        'label' => 'Surname',
        'Dfrom' => 'Old',
        'Dto' => 'New',
        'status' => ApprovalStatus::Accepted->value,
        'remarks' => '',
        'RequestDate' => '2026-11-19',
    ]);

    $childUpdate = ChildUpdate::create([
        'Controlno' => '000123',
        'ChildName' => 'Baby Doe',
        'Birthdate' => '2022-05-01',
        'type' => 'ADD',
        'status' => ApprovalStatus::Rejected->value,
        'img' => '',
        'RequestDate' => '2026-11-24',
        'remarks' => 'Invalid birth certificate',
    ]);

    $older = PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $personalUpdate->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-20',
    ]);

    $newer = PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $childUpdate->ID,
        'TableName' => 'tblPDSUpdatesChild',
        'ActionDate' => '2026-11-25',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '999999',
        'TableID' => $personalUpdate->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-26',
    ]);

    $response = $this->withoutMiddleware()->getJson(route('updates.history', ['per_page' => 1, 'page' => 1]));
    $response->assertOk();
    $data = $response->json();

    expect($data['per_page'])->toBe(1)
        ->and($data['next_page_url'])->not->toBeNull()
        ->and($data['data'])->toHaveCount(1)
        ->and($data['data'][0]['id'])->toEqual($newer->ID)
        ->and($data['data'][0]['control_no'])->toBe('000123')
        ->and($data['data'][0]['employee_name'])->toBe('Doe, Jane M')
        ->and($data['data'][0]['section'])->toBe('children')
        ->and($data['data'][0]['request_date'])->toBe('2026-11-24T00:00:00.000000Z')
        ->and($data['data'][0]['status'])->toBe(ApprovalStatus::Rejected->value)
        ->and($data['data'][0]['remarks'])->toBe('Invalid birth certificate')
        ->and($data['data'][0]['child_name'])->toBe('Baby Doe')
        ->and($data['data'][0]['birthdate'])->toBe('2022-05-01T00:00:00.000000Z')
        ->and($data['data'][0])->not->toHaveKey('data');

    $page2Response = $this->withoutMiddleware()->getJson(route('updates.history', ['per_page' => 1, 'page' => 2]));
    $page2Response->assertOk();
    $page2Data = $page2Response->json();

    expect($page2Data['next_page_url'])->toBeNull()
        ->and($page2Data['data'])->toHaveCount(1)
        ->and($page2Data['data'][0]['id'])->toEqual($older->ID)
        ->and($page2Data['data'][0]['control_no'])->toBe('000123')
        ->and($page2Data['data'][0]['employee_name'])->toBe('Doe, Jane M')
        ->and($page2Data['data'][0]['section'])->toBe('personal-info')
        ->and($page2Data['data'][0]['request_date'])->toBe('2026-11-19T00:00:00.000000Z')
        ->and($page2Data['data'][0]['status'])->toBe(ApprovalStatus::Accepted->value)
        ->and($page2Data['data'][0]['remarks'])->toBe('')
        ->and($page2Data['data'][0]['label'])->toBe('Surname')
        ->and($page2Data['data'][0]['dto'])->toBe('New')
        ->and($page2Data['data'][0])->not->toHaveKey('data');
});

test('getUpdatedEmployees paginates employees whose PDS updates were approved or rejected by the current user', function () {
    DB::table('xPersonal')->insert([
        [
            'ControlNo' => '000123',
            'Surname' => 'Doe',
            'Firstname' => 'Jane',
            'Middlename' => 'M',
        ],
        [
            'ControlNo' => '000321',
            'Surname' => 'Roe',
            'Firstname' => 'Alex',
            'Middlename' => null,
        ],
        [
            'ControlNo' => '000456',
            'Surname' => 'Smith',
            'Firstname' => 'John',
            'Middlename' => null,
        ],
        [
            'ControlNo' => '000789',
            'Surname' => 'Pending',
            'Firstname' => 'Pat',
            'Middlename' => null,
        ],
    ]);

    $acceptedPersonal = PersonalInfoUpdate::create([
        'ControlNo' => '000123',
        'sessionID' => 1,
        'type' => 'Edit',
        'col' => 'Surname',
        'label' => 'Surname',
        'Dfrom' => 'Old',
        'Dto' => 'New',
        'status' => ApprovalStatus::Accepted->value,
        'remarks' => '',
        'RequestDate' => '2026-11-19',
    ]);

    $rejectedChild = ChildUpdate::create([
        'Controlno' => '000123',
        'ChildName' => 'Baby Doe',
        'Birthdate' => '2022-05-01',
        'type' => 'ADD',
        'status' => ApprovalStatus::Rejected->value,
        'img' => '',
        'RequestDate' => '2026-11-24',
        'remarks' => 'Invalid birth certificate',
    ]);

    $olderReviewedEmployee = PersonalInfoUpdate::create([
        'ControlNo' => '000321',
        'sessionID' => 4,
        'type' => 'Edit',
        'col' => 'Firstname',
        'label' => 'First Name',
        'Dfrom' => 'Al',
        'Dto' => 'Alex',
        'status' => ApprovalStatus::Accepted->value,
        'remarks' => '',
        'RequestDate' => '2026-11-18',
    ]);

    $pendingUpdate = PersonalInfoUpdate::create([
        'ControlNo' => '000789',
        'sessionID' => 2,
        'type' => 'Edit',
        'col' => 'Firstname',
        'label' => 'First Name',
        'Dfrom' => 'Old',
        'Dto' => 'New',
        'status' => ApprovalStatus::Pending->value,
        'remarks' => '',
        'RequestDate' => '2026-11-25',
    ]);

    $otherReviewerUpdate = PersonalInfoUpdate::create([
        'ControlNo' => '000456',
        'sessionID' => 3,
        'type' => 'Edit',
        'col' => 'Surname',
        'label' => 'Surname',
        'Dfrom' => 'Old',
        'Dto' => 'New',
        'status' => ApprovalStatus::Accepted->value,
        'remarks' => '',
        'RequestDate' => '2026-11-26',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $olderReviewedEmployee->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-19',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $acceptedPersonal->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-20',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $rejectedChild->ID,
        'TableName' => 'tblPDSUpdatesChild',
        'ActionDate' => '2026-11-25',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $pendingUpdate->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-25',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '999999',
        'TableID' => $otherReviewerUpdate->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-26',
    ]);

    $this->actingAs(new HrisUser(['control_no' => '016200']));

    $page1Response = $this->withoutMiddleware()->getJson(route('updates.history.employees', ['per_page' => 1, 'page' => 1]));
    $page1Response->assertOk();
    $page1 = $page1Response->json();

    expect($page1['total'])->toBe(2)
        ->and($page1['per_page'])->toBe(1)
        ->and($page1['current_page'])->toBe(1)
        ->and($page1['last_page'])->toBe(2)
        ->and($page1['next_page_url'])->not->toBeNull()
        ->and($page1['data'])->toBe([
            [
                'id' => 1,
                'control_no' => '000123',
                'fullname' => 'Doe, Jane M',
            ],
        ]);

    $page2Response = $this->withoutMiddleware()->getJson(route('updates.history.employees', ['per_page' => 1, 'page' => 2]));
    $page2Response->assertOk();
    $page2 = $page2Response->json();

    expect($page2['total'])->toBe(2)
        ->and($page2['current_page'])->toBe(2)
        ->and($page2['next_page_url'])->toBeNull()
        ->and($page2['data'])->toBe([
            [
                'id' => 2,
                'control_no' => '000321',
                'fullname' => 'Roe, Alex',
            ],
        ]);
});

test('getUpdatedEmployees defaults to 016200 when no user is authenticated', function () {
    DB::table('xPersonal')->insert([
        'ControlNo' => '000123',
        'Surname' => 'Doe',
        'Firstname' => 'Jane',
        'Middlename' => 'M',
    ]);

    $acceptedPersonal = PersonalInfoUpdate::create([
        'ControlNo' => '000123',
        'sessionID' => 1,
        'type' => 'Edit',
        'col' => 'Surname',
        'label' => 'Surname',
        'Dfrom' => 'Old',
        'Dto' => 'New',
        'status' => ApprovalStatus::Accepted->value,
        'remarks' => '',
        'RequestDate' => '2026-11-19',
    ]);

    PDSUpdateHistory::create([
        'ControlNo' => '016200',
        'TableID' => $acceptedPersonal->ID,
        'TableName' => 'tblPDSUpdates',
        'ActionDate' => '2026-11-20',
    ]);

    $response = $this->withoutMiddleware()->getJson(route('updates.history.employees'));
    $response->assertOk();
    $payload = $response->json();

    expect($payload['total'])->toBe(1)
        ->and($payload['data'])->toBe([
            [
                'id' => 1,
                'control_no' => '000123',
                'fullname' => 'Doe, Jane M',
            ],
        ]);
});
