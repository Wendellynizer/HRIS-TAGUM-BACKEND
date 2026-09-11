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
        'username' => 'super_test',
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $this->admin = HrisUser::factory()->create([
        'firstname' => 'John',
        'lastname' => 'Doe',
        'username' => 'johndoe',
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
        'user_position' => 'Staff',
        'profile_pic' => null,
    ]);
});

test('superadmin can update user details and upload photo', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $file = UploadedFile::fake()->createWithContent('avatar.png', $pngContent);

    $response = $this->postJson(route('users.update', $this->admin), [
        'firstname' => 'Johnny',
        'lastname' => 'Doey',
        'user_position' => 'Senior Staff',
        'profile_pic' => $file,
    ]);

    $response->assertOk()
        ->assertJson([
            'message' => 'User updated successfully',
            'user' => [
                'id' => $this->admin->id,
                'firstname' => 'Johnny',
                'lastname' => 'Doey',
                'user_position' => 'Senior Staff',
            ],
        ]);

    $this->admin->refresh();
    expect($this->admin->firstname)->toBe('Johnny');
    expect($this->admin->profile_pic)->not->toBeNull();
    Storage::disk('public')->assertExists($this->admin->profile_pic);
});

test('superadmin update replaces previous photo', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $oldPath = 'profile-photos/old.png';
    Storage::disk('public')->put($oldPath, 'old content');
    $this->admin->update(['profile_pic' => $oldPath]);

    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $newFile = UploadedFile::fake()->createWithContent('new.png', $pngContent);

    $response = $this->postJson(route('users.update', $this->admin), [
        'profile_pic' => $newFile,
    ]);

    $response->assertOk();
    $this->admin->refresh();

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($this->admin->profile_pic);
});

test('superadmin update removes photo when profile_pic is null', function () {
    Sanctum::actingAs($this->superadmin, ['*']);

    $oldPath = 'profile-photos/to-remove.png';
    Storage::disk('public')->put($oldPath, 'content');
    $this->admin->update(['profile_pic' => $oldPath]);

    $response = $this->postJson(route('users.update', $this->admin), [
        'profile_pic' => null,
    ]);

    $response->assertOk();
    $this->admin->refresh();

    Storage::disk('public')->assertMissing($oldPath);
    expect($this->admin->profile_pic)->toBeNull();
});

test('user can update own profile and upload photo', function () {
    Sanctum::actingAs($this->admin, ['*']);

    $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $file = UploadedFile::fake()->createWithContent('my-avatar.png', $pngContent);

    $response = $this->postJson(route('profile.update'), [
        'firstname' => 'SelfUpdated',
        'username' => 'johndoe',
        'profile_pic' => $file,
    ]);

    $response->assertOk()
        ->assertJson([
            'message' => 'User profile updated successfully',
            'user' => [
                'id' => $this->admin->id,
                'firstname' => 'SelfUpdated',
                'username' => 'johndoe',
            ],
        ]);

    $this->admin->refresh();
    expect($this->admin->firstname)->toBe('SelfUpdated');
    expect($this->admin->profile_pic)->not->toBeNull();
    Storage::disk('public')->assertExists($this->admin->profile_pic);
});
