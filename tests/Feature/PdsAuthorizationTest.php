<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use App\Models\ModuleAccess;
use App\Services\PermissionService;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->service = app(PermissionService::class);

    $this->superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $this->user = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->pdsModule = ModuleAccess::query()->where('mkey', 'employeesPDS')->first();
});

test('unauthenticated request to pds is unauthorized', function () {
    $this->getJson(route('index'))
        ->assertUnauthorized();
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

test('user with employeesPDS view permission can view pds index', function () {
    if (! $this->pdsModule) {
        $this->markTestSkipped('employeesPDS module not found.');
    }

    HrisUserAccess::create([
        'user_id' => $this->user->id,
        'module_id' => $this->pdsModule->id,
        'tview' => true,
        'tadd' => false,
        'tedit' => false,
        'tdelete' => false,
        'tprint' => false,
    ]);

    $this->service->flush($this->user);

    Sanctum::actingAs($this->user);

    $this->getJson(route('index'))
        ->assertOk();
});

test('user with view-only permission cannot store pds', function () {
    if (! $this->pdsModule) {
        $this->markTestSkipped('employeesPDS module not found.');
    }

    HrisUserAccess::create([
        'user_id' => $this->user->id,
        'module_id' => $this->pdsModule->id,
        'tview' => true,
        'tadd' => false,
        'tedit' => false,
        'tdelete' => false,
        'tprint' => false,
    ]);

    $this->service->flush($this->user);

    Sanctum::actingAs($this->user);

    $this->postJson(route('store'), [])
        ->assertForbidden();
});
