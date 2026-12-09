<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use App\Models\ModuleAccess;
use App\Models\PersonalInfo;
use App\Services\PDSService;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\PDSPayload;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->service = app(PermissionService::class);

    $makeUser = fn (UserType $role, UserStatus $status = UserStatus::Active): HrisUser => HrisUser::factory()->create([
        'control_no' => fake()->unique()->numerify('######'),
        'role' => $role,
        'status' => $status,
    ]);

    $this->superadmin = $makeUser(UserType::SuperAdmin);
    $this->user = $makeUser(UserType::Admin);
    $this->inactiveUser = $makeUser(UserType::Admin, UserStatus::Inactive);
    $this->pdsModule = ModuleAccess::query()->where('mkey', 'employeesPDS')->first();

    $this->grantPdsAccess = function (array $flags = []): void {
        HrisUserAccess::create([
            'user_id' => $this->user->id,
            'module_id' => $this->pdsModule->id,
            'tview' => $flags['tview'] ?? false,
            'tadd' => $flags['tadd'] ?? false,
            'tedit' => $flags['tedit'] ?? false,
            'tdelete' => $flags['tdelete'] ?? false,
            'tprint' => $flags['tprint'] ?? false,
        ]);

        $this->service->flush($this->user);
    };
});

test('unauthenticated request to pds is unauthorized', function () {
    $this->getJson(route('index'))
        ->assertUnauthorized();
});

test('inactive user is forbidden from accessing pds', function () {
    Sanctum::actingAs($this->inactiveUser);

    $this->getJson(route('index'))
        ->assertForbidden();
});

test('superadmin can access pds index without explicit permission', function () {
    Sanctum::actingAs($this->superadmin);

    $this->getJson(route('index'))
        ->assertOk();
});

test('user without employeesPDS view permission is forbidden', function () {
    Sanctum::actingAs($this->user);

    $this->getJson(route('index'))
        ->assertForbidden();
});

test('user with employeesPDS view permission can view pds index and show', function () {
    if (! $this->pdsModule) {
        $this->markTestSkipped('employeesPDS module not found.');
    }

    $person = app(PDSService::class)->createPDS(PDSPayload::make());

    ($this->grantPdsAccess)(['tview' => true]);
    Sanctum::actingAs($this->user);

    $this->getJson(route('index'))->assertOk();
    $this->getJson(route('show', $person))->assertOk();
});

test('user with view-only permission cannot mutate pds', function (string $method, string $routeName, bool $needsPerson) {
    if (! $this->pdsModule) {
        $this->markTestSkipped('employeesPDS module not found.');
    }

    $target = $needsPerson ? PersonalInfo::factory()->create() : null;

    ($this->grantPdsAccess)(['tview' => true]);
    Sanctum::actingAs($this->user);

    $url = $target ? route($routeName, $target) : route($routeName);

    $this->json($method, $url, [])->assertForbidden();
})->with([
    'store (add)' => ['POST', 'store', false],
    'update (edit)' => ['POST', 'update', true],
    'upload photo (edit)' => ['POST', 'store.photo', true],
    'delete photo (edit)' => ['DELETE', 'destroy.photo', true],
    'destroy (delete)' => ['DELETE', 'destroy', true],
    'destroy.post (delete)' => ['POST', 'destroy.post', true],
]);

test('user with delete permission can delete pds', function () {
    if (! $this->pdsModule) {
        $this->markTestSkipped('employeesPDS module not found.');
    }

    $person = app(PDSService::class)->createPDS(PDSPayload::make());

    ($this->grantPdsAccess)(['tdelete' => true]);
    Sanctum::actingAs($this->user);

    $this->deleteJson(route('destroy', $person))->assertOk();
});
