<?php

use App\Models\HrisUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

it('returns a token for valid credentials', function () {
    $user = HrisUser::create([
        'firstname' => 'Emily',
        'lastname' => 'Nguyen',
        'email' => 'emily@example.com',
        'password' => Hash::make('password123'),
        'designation' => 'Engineer',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'emily@example.com',
        'password' => 'password123',
    ]);

    $response
        ->assertOk()
        ->assertJsonStructure(['access_token', 'token_type', 'user'])
        ->assertJsonPath('user.email', 'emily@example.com');

    $this->assertAuthenticatedAs($user);
});

it('returns unauthorized for invalid credentials', function () {
    HrisUser::create([
        'firstname' => 'Emily',
        'lastname' => 'Nguyen',
        'email' => 'emily@example.com',
        'password' => Hash::make('password123'),
        'designation' => 'Engineer',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'emily@example.com',
        'password' => 'wrong-password',
    ]);

    $response
        ->assertStatus(401)
        ->assertJsonPath('message', 'Invalid credentials');
});
