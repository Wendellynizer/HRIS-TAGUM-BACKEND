<?php

namespace App\Services;

use App\Enums\Module\ModuleAction;
use App\Models\HrisUser;
use App\Models\HrisUserAccess;
use Illuminate\Support\Facades\Cache;

class PermissionService
{
    /**
     * In-memory request-scoped cache of user permissions keyed by user ID.
     *
     * @var array<int, array<string, array<string, bool>>>
     */
    private array $memoryCache = [];

    /**
     * Cache TTL in seconds (24 hours).
     */
    private int $cacheTtl = 86400;

    /**
     * Get the full permission matrix for the given user.
     *
     * @return array<string, array{view: bool, add: bool, edit: bool, delete: bool, print: bool}>
     */
    public function getPermissions(HrisUser $user): array
    {
        // ! uncmment this for performance
        // if (isset($this->memoryCache[$user->id])) {
        //     return $this->memoryCache[$user->id];
        // }

        // $permissions = Cache::remember(
        //     $this->cacheKey($user->id),
        //     $this->cacheTtl,
        //     function () use ($user): array {
        //         $accessRecords = HrisUserAccess::query()
        //             ->where('user_id', $user->id)
        //             ->with('module:id,mkey')
        //             ->get();

        //         $map = [];

        //         foreach ($accessRecords as $record) {
        //             $moduleKey = $record->module?->mkey;

        //             if (! $moduleKey) {
        //                 continue;
        //             }

        //             $map[$moduleKey] = [
        //                 ModuleAction::View->value => (bool) $record->tview,
        //                 ModuleAction::Add->value => (bool) $record->tadd,
        //                 ModuleAction::Edit->value => (bool) $record->tedit,
        //                 ModuleAction::Delete->value => (bool) $record->tdelete,
        //                 ModuleAction::Print->value => (bool) $record->tprint,
        //             ];
        //         }

        //         return $map;
        //     }
        // );

        // $this->memoryCache[$user->id] = $permissions;

        // return $permissions;

        // Bypassing memoryCache & Cache::remember:
        $accessRecords = HrisUserAccess::query()
            ->where('user_id', $user->id)
            ->with('module:id,mkey')
            ->get();

        $map = [];
        foreach ($accessRecords as $record) {
            $moduleKey = $record->module?->mkey;
            if (! $moduleKey) {
                continue;
            }
            $map[$moduleKey] = [
                ModuleAction::View->value   => (bool) $record->tview,
                ModuleAction::Add->value    => (bool) $record->tadd,
                ModuleAction::Edit->value   => (bool) $record->tedit,
                ModuleAction::Delete->value => (bool) $record->tdelete,
                ModuleAction::Print->value  => (bool) $record->tprint,
            ];
        }

        return $map;
    }

    /**
     * Determine whether the user can perform an action on a module.
     */
    public function can(HrisUser $user, string $mkey, ModuleAction|string $action): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $actionEnum = is_string($action) ? ModuleAction::tryFrom($action) : $action;

        if (! $actionEnum) {
            return false;
        }

        $permissions = $this->getPermissions($user);

        return ! empty($permissions[$mkey][$actionEnum->value]);
    }

    /**
     * Flush cached permissions for the given user.
     */
    public function flush(HrisUser|int $user): void
    {
        $userId = $user instanceof HrisUser ? $user->id : $user;

        unset($this->memoryCache[$userId]);

        Cache::forget($this->cacheKey($userId));
    }

    /**
     * Build the cache key for a given user ID.
     */
    protected function cacheKey(int $userId): string
    {
        return "permissions:user:{$userId}";
    }
}
