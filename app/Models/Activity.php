<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    public function getTable()
    {
        return config('activitylog.table_name', 'hris_activity_logs');
    }

    /**
     * Scope to filter logs by causer ID when causer is HrisUser.
     */
    public function scopeCausedByHrisUser(Builder $query, int $hrisUserId): Builder
    {
        return $query->where('causer_type', HrisUser::class)
            ->where('causer_id', $hrisUserId);
    }

    /**
     * Scope to filter logs by log name.
     */
    public function scopeLogName(Builder $query, string $logName): Builder
    {
        return $query->where('log_name', $logName);
    }

    protected static function booted(): void
    {
        static::creating(function (Activity $activity) {
            $ip = $activity->properties['ip'] ?? request()->ip() ?? '127.0.0.1';

            // Ensure properties has ip recorded
            $properties = $activity->properties ? $activity->properties->toArray() : [];
            if (! isset($properties['ip'])) {
                $properties['ip'] = $ip;
                $activity->properties = collect($properties);
            }

            if (! empty($activity->description) && ! str_starts_with($activity->description, "({$ip}) ")) {
                $activity->description = "({$ip}) {$activity->description}";
            }
        });
    }
}
