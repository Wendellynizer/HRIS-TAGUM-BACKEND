<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use App\Models\ModuleAccess;
use App\Models\PersonalInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Storage::fake('public');

    $this->superadmin = HrisUser::factory()->create([
        'username' => 'super_store',
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $this->admin = HrisUser::factory()->create([
        'username' => 'regular_admin',
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);
});

test('superadmin can create new user with photo and gets default dashboard permissions', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $personalInfo = PersonalInfo::factory()->create([
        'Surname' => 'User',
        'Firstname' => 'Photo',
        'BirthDate' => '1990-05-15',
    ]);

    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $file = UploadedFile::fake()->createWithContent('store_avatar.png', $pngContent);

    $response = $this->postJson(route('users.store'), [
        'control_no' => $personalInfo->ControlNo,
        'username' => 'photouser',
        'profile_pic' => $file,
    ]);

    $response->assertCreated();

    $created = HrisUser::where('username', 'photouser')->firstOrFail();
    expect($created->profile_pic)->not->toBeNull()
        ->and($created->firstname)->toBe('Photo')
        ->and($created->lastname)->toBe('User');

    Storage::disk('public')->assertExists($created->profile_pic);

    // Verify default dashboard permissions
    $dashboardModules = ModuleAccess::where('mkey', 'like', 'dash%')->get();
    if ($dashboardModules->isNotEmpty()) {
        $userPermissions = HrisUserAccess::where('user_id', $created->id)->get();
        expect($userPermissions->count())->toBe($dashboardModules->count());
        foreach ($userPermissions as $perm) {
            expect($perm->tview)->toBeTrue()
                ->and($perm->tadd)->toBeFalse()
                ->and($perm->tedit)->toBeFalse()
                ->and($perm->tdelete)->toBeFalse()
                ->and($perm->tprint)->toBeFalse();
        }
    }
});

test('superadmin can create new user', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $personalInfo = PersonalInfo::factory()->create([
        'Surname' => 'Smith',
        'Firstname' => 'Alice',
    ]);

    $response = $this->postJson(route('users.store'), [
        'control_no' => $personalInfo->ControlNo,
        'username' => 'asmith',
    ]);

    $response->assertCreated()
        ->assertJson([
            'message' => 'User created successfully',
            'user' => [
                'firstname' => 'Alice',
                'lastname' => 'Smith',
                'username' => 'asmith',
            ],
        ]);

    $this->assertDatabaseHas('tblHrisUser', [
        'username' => 'asmith',
        'firstname' => 'Alice',
        'lastname' => 'Smith',
    ]);
});

test('non-superadmin cannot create user', function () {
    Sanctum::actingAs($this->admin, ['*']);

    $response = $this->postJson(route('users.store'), [
        'control_no' => '999999',
        'username' => 'asmith',
    ]);

    $response->assertForbidden();
});

test('create user validates required fields', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $response = $this->postJson(route('users.store'), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['control_no', 'username']);
});

test('create user enforces unique username', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $response = $this->postJson(route('users.store'), [
        'control_no' => '888888',
        'username' => $this->admin->username,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['username']);
});
