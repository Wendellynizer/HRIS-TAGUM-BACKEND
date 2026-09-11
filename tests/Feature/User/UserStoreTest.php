<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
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

test('superadmin can create new user with photo', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $file = UploadedFile::fake()->createWithContent('store_avatar.png', $pngContent);

    $response = $this->postJson(route('users.store'), [
        'firstname' => 'Photo',
        'lastname' => 'User',
        'username' => 'photouser',
        'password' => 'secret12345',
        'password_confirmation' => 'secret12345',
        'user_position' => 'Photographer',
        'profile_pic' => $file,
    ]);

    $response->assertCreated();

    $created = HrisUser::where('username', 'photouser')->firstOrFail();
    expect($created->profile_pic)->not->toBeNull();
    Storage::disk('public')->assertExists($created->profile_pic);
});

test('superadmin can create new user', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $response = $this->postJson(route('users.store'), [
        'firstname' => 'Alice',
        'lastname' => 'Smith',
        'username' => 'asmith',
        'password' => 'secret12345',
        'password_confirmation' => 'secret12345',
        'user_position' => 'HR Specialist',
    ]);

    $response->assertCreated()
        ->assertJson([
            'message' => 'User created successfully',
            'user' => [
                'firstname' => 'Alice',
                'lastname' => 'Smith',
                'username' => 'asmith',
                'role' => 'Administrator',
                'user_position' => 'HR Specialist',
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
        'firstname' => 'Alice',
        'lastname' => 'Smith',
        'username' => 'asmith',
        'password' => 'secret12345',
        'password_confirmation' => 'secret12345',
        'user_position' => 'HR Specialist',
    ]);

    $response->assertForbidden();
});

test('create user validates required fields', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $response = $this->postJson(route('users.store'), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['firstname', 'lastname', 'username', 'password', 'user_position']);
});

test('create user enforces unique username', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $response = $this->postJson(route('users.store'), [
        'firstname' => 'Duplicate',
        'lastname' => 'User',
        'username' => $this->admin->username,
        'password' => 'secret12345',
        'password_confirmation' => 'secret12345',
        'user_position' => 'Staff',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['username']);
});
