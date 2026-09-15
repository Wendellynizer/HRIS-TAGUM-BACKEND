<?php

use App\Enums\Module\ModuleAction;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use App\Models\ModuleAccess;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Cache;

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

    // Ensure we have a valid ModuleAccess from libAccess
    $this->module = ModuleAccess::query()->first();
});

test('superadmin always passes authorization checks', function () {
    expect($this->service->can($this->superadmin, 'ANY_MODULE', ModuleAction::View))->toBeTrue()
        ->and($this->service->can($this->superadmin, 'ANY_MODULE', ModuleAction::Delete))->toBeTrue()
        ->and($this->superadmin->canDo('ANY_MODULE', ModuleAction::Edit))->toBeTrue();
});

test('regular user without permissions is denied', function () {
    if (! $this->module) {
        $this->markTestSkipped('No ModuleAccess records available in libAccess.');
    }

    expect($this->service->can($this->user, $this->module->mkey, ModuleAction::View))->toBeFalse()
        ->and($this->user->canDo($this->module->mkey, 'view'))->toBeFalse();
});

test('regular user with granted permissions is authorized for permitted actions', function () {
    if (! $this->module) {
        $this->markTestSkipped('No ModuleAccess records available in libAccess.');
    }

    HrisUserAccess::create([
        'user_id' => $this->user->id,
        'module_id' => $this->module->id,
        'tview' => true,
        'tadd' => false,
        'tedit' => true,
        'tdelete' => false,
        'tprint' => false,
    ]);

    $this->service->flush($this->user);

    expect($this->service->can($this->user, $this->module->mkey, ModuleAction::View))->toBeTrue()
        ->and($this->service->can($this->user, $this->module->mkey, ModuleAction::Edit))->toBeTrue()
        ->and($this->service->can($this->user, $this->module->mkey, ModuleAction::Delete))->toBeFalse()
        ->and($this->service->can($this->user, $this->module->mkey, ModuleAction::Add))->toBeFalse()
        ->and($this->user->canDo($this->module->mkey, ModuleAction::View))->toBeTrue()
        ->and($this->user->canDo($this->module->mkey, 'edit'))->toBeTrue()
        ->and($this->user->canDo($this->module->mkey, 'delete'))->toBeFalse();
});

test('getPermissions returns structured map', function () {
    if (! $this->module) {
        $this->markTestSkipped('No ModuleAccess records available in libAccess.');
    }

    HrisUserAccess::create([
        'user_id' => $this->user->id,
        'module_id' => $this->module->id,
        'tview' => true,
        'tadd' => true,
        'tedit' => false,
        'tdelete' => false,
        'tprint' => false,
    ]);

    $this->service->flush($this->user);

    $permissions = $this->service->getPermissions($this->user);

    expect($permissions)->toHaveKey($this->module->mkey)
        ->and($permissions[$this->module->mkey])->toBe([
            'view' => true,
            'add' => true,
            'edit' => false,
            'delete' => false,
            'print' => false,
        ]);
});

test('flush clears both in-memory and persistent cache', function () {
    if (! $this->module) {
        $this->markTestSkipped('No ModuleAccess records available in libAccess.');
    }

    $access = HrisUserAccess::create([
        'user_id' => $this->user->id,
        'module_id' => $this->module->id,
        'tview' => true,
        'tadd' => false,
        'tedit' => false,
        'tdelete' => false,
        'tprint' => false,
    ]);

    $this->service->flush($this->user);

    expect($this->service->can($this->user, $this->module->mkey, ModuleAction::View))->toBeTrue();
    expect(Cache::has("permissions:user:{$this->user->id}"))->toBeTrue();

    // Directly mutate DB
    $access->update(['tview' => false]);

    // Cached value should still be true
    expect($this->service->can($this->user, $this->module->mkey, ModuleAction::View))->toBeTrue();

    // After flush, should reflect updated value
    $this->service->flush($this->user);
    expect(Cache::has("permissions:user:{$this->user->id}"))->toBeFalse();
    expect($this->service->can($this->user, $this->module->mkey, ModuleAction::View))->toBeFalse();
});
