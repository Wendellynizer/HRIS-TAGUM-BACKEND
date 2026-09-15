<?php

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use App\Models\ModuleAccess;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->service = app(PermissionService::class);

    $this->module = ModuleAccess::query()->first();
    $moduleKey = $this->module?->mkey ?? 'test_module';

    Route::middleware(['auth:sanctum', 'isActive', "module:{$moduleKey},view"])
        ->get('/_test/module-view', fn () => response()->json(['status' => 'view_ok']));

    Route::middleware(['auth:sanctum', 'isActive', "module:{$moduleKey},delete"])
        ->delete('/_test/module-delete', fn () => response()->json(['status' => 'delete_ok']));

    $this->superadmin = HrisUser::factory()->create([
        'role' => UserType::SuperAdmin,
        'status' => UserStatus::Active,
    ]);

    $this->user = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->inactiveUser = HrisUser::factory()->create([
        'role' => UserType::Admin,
        'status' => UserStatus::Inactive,
    ]);
});

test('unauthenticated request is rejected with 401', function () {
    $this->getJson('/_test/module-view')
        ->assertUnauthorized();
});

test('inactive user is rejected with 403', function () {
    Sanctum::actingAs($this->inactiveUser);

    $this->getJson('/_test/module-view')
        ->assertForbidden();
});

test('superadmin bypasses module access check and gets 200', function () {
    Sanctum::actingAs($this->superadmin);

    $this->getJson('/_test/module-view')
        ->assertOk()
        ->assertJson(['status' => 'view_ok']);

    $this->deleteJson('/_test/module-delete')
        ->assertOk()
        ->assertJson(['status' => 'delete_ok']);
});

test('regular user without permission is forbidden with 403', function () {
    Sanctum::actingAs($this->user);

    $this->getJson('/_test/module-view')
        ->assertForbidden();
});

test('regular user with permission gets 200 for allowed action and 403 for disallowed action', function () {
    if (! $this->module) {
        $this->markTestSkipped('No ModuleAccess records available.');
    }

    HrisUserAccess::create([
        'user_id' => $this->user->id,
        'module_id' => $this->module->id,
        'tview' => true,
        'tadd' => false,
        'tedit' => false,
        'tdelete' => false,
        'tprint' => false,
    ]);

    $this->service->flush($this->user);

    Sanctum::actingAs($this->user);

    $this->getJson('/_test/module-view')
        ->assertOk()
        ->assertJson(['status' => 'view_ok']);

    $this->deleteJson('/_test/module-delete')
        ->assertForbidden();
});

test('updating user permissions flushes cache and grants immediate access', function () {
    if (! $this->module) {
        $this->markTestSkipped('No ModuleAccess records available.');
    }

    Sanctum::actingAs($this->user);

    // Initial check: denied
    $this->getJson('/_test/module-view')
        ->assertForbidden();

    // Now superadmin updates permissions via the endpoint
    Sanctum::actingAs($this->superadmin);

    $updateResponse = $this->postJson(route('users.update-permissions', $this->user), [
        'permissions' => [
            [
                'key' => $this->module->mkey,
                'view' => true,
                'add' => false,
                'edit' => false,
                'delete' => false,
                'print' => false,
            ],
        ],
    ]);

    $updateResponse->assertOk();

    // Regular user retries: now granted
    Sanctum::actingAs($this->user);

    $this->getJson('/_test/module-view')
        ->assertOk()
        ->assertJson(['status' => 'view_ok']);
});
