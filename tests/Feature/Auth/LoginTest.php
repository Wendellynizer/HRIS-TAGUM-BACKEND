<?php

use App\Enums\User\UserStatus;
use App\Models\HrisUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('logs in with valid credentials', function () {
    $user = HrisUser::factory()->create([
        'username' => 'emilynguyen',
        'password' => 'password123',
        'status' => UserStatus::Active,
    ]);

    $response = $this->postJson('/api/login', [
        'username' => 'emilynguyen',
        'password' => 'password123',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure(['user'])
        ->assertJsonPath('user.username', 'emilynguyen');

    $this->assertAuthenticatedAs($user);
});

it('returns unauthorized for invalid credentials', function () {
    HrisUser::factory()->create([
        'username' => 'emilynguyen',
        'password' => 'password123',
        'status' => UserStatus::Active,
    ]);

    $response = $this->postJson('/api/login', [
        'username' => 'emilynguyen',
        'password' => 'wrong-password',
    ]);

    $response
        ->assertStatus(401)
        ->assertJsonPath('message', 'Invalid credentials');
});

it('returns forbidden for inactive user', function () {
    HrisUser::factory()->create([
        'username' => 'inactiveuser',
        'password' => 'password123',
        'status' => UserStatus::Inactive,
    ]);

    $response = $this->postJson('/api/login', [
        'username' => 'inactiveuser',
        'password' => 'password123',
    ]);

    $response
        ->assertStatus(403)
        ->assertJsonPath('message', 'Account is inactive');
});

it('logs out authenticated user', function () {
    $user = HrisUser::factory()->create([
        'status' => UserStatus::Active,
    ]);

    $response = $this->actingAs($user, 'web')->postJson('/api/logout');

    $response->assertNoContent();
    $this->assertGuest('web');
});
