<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateUserAccessRequest;
use App\Http\Resources\HrisUserAccessResource;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use App\Models\ModuleAccess;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UserPermissionController extends Controller
{
    // public function __construct(
    //     private readonly PermissionService $permissionService
    // ) {}

    public function getPermissions(HrisUser $user): JsonResponse
    {
        abort_if($user->isSuperAdmin(), 403);

        $user->load('permissions.module');

        return response()->json(
            HrisUserAccessResource::collection($user->permissions)
        );
    }

    public function updatePermissions(UpdateUserAccessRequest $request, HrisUser $user): JsonResponse
    {
        abort_if($user->isSuperAdmin(), 403);
        abort_if($request->user()->id === $user->id, 403, 'You cannot update your own permissions.');

        $validated = $request->validated();
        $permissions = collect($validated['permissions'])->unique('key')->values();

        $moduleMap = ModuleAccess::query()
            ->whereIn('mkey', $permissions->pluck('key'))
            ->pluck('id', 'mkey');

        $records = [];
        $now = now();

        foreach ($permissions as $perm) {
            $moduleId = $moduleMap[$perm['key']] ?? null;

            if (! $moduleId) {
                continue;
            }

            $records[] = [
                'user_id' => $user->id,
                'module_id' => $moduleId,
                'tview' => (bool) $perm['view'],
                'tadd' => (bool) $perm['add'],
                'tedit' => (bool) $perm['edit'],
                'tdelete' => (bool) $perm['delete'],
                'tprint' => (bool) $perm['print'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($records)) {
            DB::transaction(function () use ($records) {
                HrisUserAccess::upsert(
                    $records,
                    ['user_id', 'module_id'],
                    ['tview', 'tadd', 'tedit', 'tdelete', 'tprint', 'updated_at']
                );
            });
        }

        // $this->permissionService->flush($user);

        $actorName = auth()->user()?->getFullName() ?? 'System';

        ActivityLoggerService::logAction(
            'User Management',
            "User '{$actorName}' updated permissions for '{$user->getFullName()}'.",
            $user,
            [
                'target_user_id' => $user->id,
                'target_user_name' => $user->getFullName(),
                // 'permissions_changed' => count($records),
                'user_agent' => request()->userAgent(),
            ],
            'permissions_updated'
        );

        return response()->json([
            'message' => 'User permissions updated successfully',
        ]);
    }
}
