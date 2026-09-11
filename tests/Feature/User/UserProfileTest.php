<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->user = HrisUser::factory()->create([
        'username' => 'testuser',
        'password' => 'old-password123',
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);
});

test('profile me returns current authenticated user', function () {
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->getJson(route('profile.me'));

    $response->assertOk()
        ->assertJson([
            'user' => [
                'id' => $this->user->id,
                'username' => 'testuser',
            ],
        ]);
});

test('profile me blocks inactive user via isActive middleware', function () {
    $this->user->update(['status' => UserStatus::Inactive]);
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->getJson(route('profile.me'));

    $response->assertForbidden()
        ->assertJson([
            'message' => 'Your account is inactive. Please contact the administrator.',
        ]);
});

test('user can change password with valid old password and confirmation', function () {
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->postJson(route('profile.change-password'), [
        'old_password' => 'old-password123',
        'new_password' => 'new-secret456',
        'new_password_confirmation' => 'new-secret456',
    ]);

    $response->assertOk()
        ->assertJson([
            'message' => 'User password updated successfully',
        ]);

    $this->user->refresh();
    expect(Hash::check('new-secret456', $this->user->password))->toBeTrue();
});

test('change password fails when old password is wrong', function () {
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->postJson(route('profile.change-password'), [
        'old_password' => 'wrong-old-password',
        'new_password' => 'new-secret456',
        'new_password_confirmation' => 'new-secret456',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['old_password']);
});

test('change password fails when new password confirmation mismatches', function () {
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->postJson(route('profile.change-password'), [
        'old_password' => 'old-password123',
        'new_password' => 'new-secret456',
        'new_password_confirmation' => 'different-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['new_password']);
});

test('change password fails when new password is same as old password', function () {
    Sanctum::actingAs($this->user, ['*']);

    $response = $this->postJson(route('profile.change-password'), [
        'old_password' => 'old-password123',
        'new_password' => 'old-password123',
        'new_password_confirmation' => 'old-password123',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['new_password']);
});
