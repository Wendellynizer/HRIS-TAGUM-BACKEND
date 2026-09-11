<?php

use App\Constants\Constants;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->superadmin = HrisUser::factory()->create([
        'firstname' => 'Root',
        'lastname' => 'Admin',
        'username' => 'super_root',
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
        'profile_pic' => 'profile-photos/super.jpg',
    ]);
    Sanctum::actingAs($this->superadmin, ['*']);

    $this->user1 = HrisUser::factory()->create([
        'firstname' => 'Juan',
        'lastname' => 'Dela Cruz',
        'username' => 'jdelacruz',
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
        'user_position' => 'HR Staff',
        'profile_pic' => 'profile-photos/juan.jpg',
    ]);

    $this->user2 = HrisUser::factory()->create([
        'firstname' => 'Maria',
        'lastname' => 'Santos',
        'username' => 'msantos',
        'role' => UserType::Admin,
        'status' => UserStatus::Inactive,
        'user_position' => 'Admin Officer',
        'profile_pic' => null,
    ]);

    $this->user3 = HrisUser::factory()->create([
        'firstname' => 'Corazon',
        'lastname' => 'Aquino',
        'username' => 'caquino',
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Suspended,
        'user_position' => 'Director',
        'profile_pic' => null,
    ]);
});

test('user index returns paginated list of users', function () {
    $response = $this->getJson(route('users.index'));

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'firstname',
                    'lastname',
                    'username',
                    'role',
                    'status',
                    'profile_pic',
                    'user_position',
                    'last_login_at',
                ],
            ],
            'current_page',
            'per_page',
            'total',
        ]);
});

test('user index requires authentication', function () {
    $this->app['auth']->forgetGuards();

    $response = $this->getJson(route('users.index'));

    $response->assertUnauthorized();
});

test('user index forbids non-superadmin users', function () {
    $admin = HrisUser::factory()->create([
        'role' => UserType::Admin,
    ]);
    Sanctum::actingAs($admin, ['*']);

    $response = $this->getJson(route('users.index'));

    $response->assertForbidden();
});

test('user index forbids inactive superadmin users', function () {
    $this->superadmin->update(['status' => UserStatus::Inactive]);
    Sanctum::actingAs($this->superadmin, ['*']);

    $response = $this->getJson(route('users.index'));

    $response->assertForbidden()
        ->assertJson([
            'message' => 'Your account is inactive. Please contact the administrator.',
        ]);
});

test('user index respects perPage parameter', function () {
    $response = $this->getJson(route('users.index', ['perPage' => 2]));

    $response->assertOk();
    expect($response->json('per_page'))->toBe(2);
    expect(count($response->json('data')))->toBeLessThanOrEqual(2);
});

test('user index defaults to Constants RECORDS_PER_PAGE', function () {
    $response = $this->getJson(route('users.index'));

    $response->assertOk();
    expect($response->json('per_page'))->toBe(Constants::RECORDS_PER_PAGE);
});

test('user index sorts by lastname ascending by default', function () {
    $response = $this->getJson(route('users.index', ['perPage' => 10]));

    $response->assertOk();
    $lastnames = collect($response->json('data'))->pluck('lastname')->all();

    $sortedLastnames = $lastnames;
    sort($sortedLastnames, SORT_NATURAL | SORT_FLAG_CASE);

    expect($lastnames)->toEqual($sortedLastnames);
});

test('user index sorts by lastname descending when specified', function () {
    $response = $this->getJson(route('users.index', [
        'sortBy' => 'lastname',
        'sortDirection' => 'desc',
        'perPage' => 10,
    ]));

    $response->assertOk();
    $lastnames = collect($response->json('data'))->pluck('lastname')->all();

    $sortedLastnames = $lastnames;
    rsort($sortedLastnames, SORT_NATURAL | SORT_FLAG_CASE);

    expect($lastnames)->toEqual($sortedLastnames);
});

test('user index searches by firstname, lastname, or username', function () {
    $response = $this->getJson(route('users.index', ['search' => 'jdelacruz']));

    $response->assertOk();
    $usernames = collect($response->json('data'))->pluck('username')->all();

    expect($usernames)->toContain('jdelacruz')
        ->not->toContain('msantos')
        ->not->toContain('caquino');
});

test('user index filters by individual fields', function () {
    $response = $this->getJson(route('users.index', [
        'username' => 'msantos',
        'status' => 'inactive',
    ]));

    $response->assertOk();
    $usernames = collect($response->json('data'))->pluck('username')->all();

    expect($usernames)->toContain('msantos')
        ->not->toContain('jdelacruz');
});

test('user index returns public storage url for profile_pic', function () {
    $response = $this->getJson(route('users.index', ['search' => 'jdelacruz']));

    $response->assertOk();
    $data = $response->json('data');

    expect($data)->toHaveCount(1);
    expect($data[0]['profile_pic'])->toBe(Storage::disk('public')->url('profile-photos/juan.jpg'));
});

test('user index transforms role into label', function () {
    $response = $this->getJson(route('users.index', ['search' => 'jdelacruz']));

    $response->assertOk();
    expect($response->json('data.0.role'))->toBe('Administrator');
});

test('user index excludes superadmin users from the list', function () {
    $response = $this->getJson(route('users.index', ['perPage' => 100]));

    $response->assertOk();
    $usernames = collect($response->json('data'))->pluck('username')->all();

    expect($usernames)->toContain('jdelacruz')
        ->toContain('msantos')
        ->not->toContain('super_root')
        ->not->toContain('caquino');

    $responseSearch = $this->getJson(route('users.index', ['search' => 'caquino']));
    $responseSearch->assertOk();
    expect($responseSearch->json('data'))->toBeEmpty();
});

test('user show returns user resource for admin', function () {
    $response = $this->getJson(route('users.show', $this->user1));

    $response->assertOk()
        ->assertJson([
            'id' => $this->user1->id,
            'username' => 'jdelacruz',
            'role' => 'Administrator',
        ]);
});

test('user show aborts 404 when querying superadmin', function () {
    $response = $this->getJson(route('users.show', $this->user3));

    $response->assertNotFound();
});

test('toggle account status toggles active user to inactive', function () {
    expect($this->user1->status)->toBe(UserStatus::Active);

    $response = $this->postJson(route('users.toggle-account-status', $this->user1));

    $response->assertOk()
        ->assertJson([
            'message' => 'Status updated successfully.',
            'status' => 'inactive',
        ]);

    expect($this->user1->fresh()->status)->toBe(UserStatus::Inactive);
});

test('toggle account status toggles inactive user to active', function () {
    expect($this->user2->status)->toBe(UserStatus::Inactive);

    $response = $this->postJson(route('users.toggle-account-status', $this->user2));

    $response->assertOk()
        ->assertJson([
            'message' => 'Status updated successfully.',
            'status' => 'active',
        ]);

    expect($this->user2->fresh()->status)->toBe(UserStatus::Active);
});

test('toggle account status aborts 404 on superadmin user', function () {
    $response = $this->postJson(route('users.toggle-account-status', $this->user3));

    $response->assertNotFound();
    expect($this->user3->fresh()->status)->toBe(UserStatus::Suspended);
});
