<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisNotification;
use App\Models\HrisUser;
use App\Models\PDSUpdate\ChildUpdate;
use App\Models\PDSUpdate\CivilServiceUpdate;
use App\Models\PDSUpdate\EducationUpdate;
use App\Models\PDSUpdate\NonAcademicUpdate;
use App\Models\PDSUpdate\OrganizationUpdate;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PDSUpdate\PicUpdate;
use App\Models\PDSUpdate\ReferenceUpdate;
use App\Models\PDSUpdate\SkillUpdate;
use App\Models\PDSUpdate\TrainingUpdate;
use App\Models\PDSUpdate\VoluntaryUpdate;
use App\Models\PDSUpdate\WorkExperienceUpdate;
use App\Models\PersonalInfo;
use App\Notifications\PDS\PendingPdsUpdateNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class PdsNotificationSyncService
{
    protected const CACHE_KEY_COOLDOWN = 'pds_pending_notif_cooldown';

    protected const CACHE_KEY_LOCK = 'pds_pending_notif_lock';

    protected const COOLDOWN_SECONDS = 60;

    /**
     * @var list<class-string>
     */
    protected array $updateModels = [
        PersonalInfoUpdate::class,
        ChildUpdate::class,
        CivilServiceUpdate::class,
        EducationUpdate::class,
        NonAcademicUpdate::class,
        OrganizationUpdate::class,
        PicUpdate::class,
        ReferenceUpdate::class,
        SkillUpdate::class,
        TrainingUpdate::class,
        VoluntaryUpdate::class,
        WorkExperienceUpdate::class,
    ];

    /**
     * Attempt to sync pending PDS updates if caller is an admin and cooldown expired.
     */
    public function syncOpportunistically(HrisUser $actor): void
    {
        if (! $actor->hasRole(UserType::Admin, UserType::SuperAdmin)) {
            return;
        }

        if (Cache::has(self::CACHE_KEY_COOLDOWN)) {
            return;
        }

        Cache::lock(self::CACHE_KEY_LOCK, 10)->get(function () {
            Cache::put(self::CACHE_KEY_COOLDOWN, true, now()->addSeconds(self::COOLDOWN_SECONDS));
            $this->sync();
        });
    }

    /**
     * Perform the actual synchronization of pending PDS updates to notifications.
     */
    public function sync(): void
    {
        $admins = HrisUser::query()
            ->whereIn('role', [UserType::Admin, UserType::SuperAdmin])
            ->where('status', UserStatus::Active)
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        $pendingControlNos = $this->getPendingControlNumbers();

        if ($pendingControlNos->isEmpty()) {
            return;
        }

        $existingNotifiedControlNos = HrisNotification::query()
            ->where('type', PendingPdsUpdateNotification::class)
            ->whereNull('read_at')
            ->pluck('data')
            ->map(function ($data) {
                $decoded = is_string($data) ? json_decode($data, true) : $data;

                return $decoded['control_no'] ?? null;
            })
            ->filter()
            ->unique()
            ->values();

        $unnotifiedControlNos = $pendingControlNos->diff($existingNotifiedControlNos);

        if ($unnotifiedControlNos->isEmpty()) {
            return;
        }

        $employees = PersonalInfo::query()
            ->whereIn('ControlNo', $unnotifiedControlNos)
            ->get()
            ->keyBy('ControlNo');

        foreach ($unnotifiedControlNos as $controlNo) {
            $employee = $employees->get($controlNo);
            Notification::send($admins, new PendingPdsUpdateNotification($controlNo, $employee));
        }
    }

    /**
     * Get count of unique employees/control numbers with pending updates.
     */
    public function getPendingCount(): int
    {
        return $this->getPendingControlNumbers()->count();
    }

    /**
     * Collect all distinct control numbers with pending updates.
     *
     * @return Collection<int, string>
     */
    public function getPendingControlNumbers(): Collection
    {
        $controlNos = collect();

        foreach ($this->updateModels as $modelClass) {
            $controlNoColumn = (new $modelClass)->isFillable('Controlno') ? 'Controlno' : 'ControlNo';

            $nos = $modelClass::query()
                ->where('status', ApprovalStatus::Pending->value)
                ->distinct()
                ->pluck($controlNoColumn);

            $controlNos = $controlNos->merge($nos);
        }

        return $controlNos->filter()->unique()->values();
    }
}
