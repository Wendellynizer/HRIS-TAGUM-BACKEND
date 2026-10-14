<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class NGO extends Model
{
    use LogsActivity;

    protected $table = 'xNGO';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'CONTROLNO',
        'OrgName',
        'DateFrom',
        'DateTo',
        'NoHours',
        'OrgPosition',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'CONTROLNO', 'ControlNo');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('PDS')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->employee?->getFullName() ?: $this->CONTROLNO;

                if ($eventName === 'created') {
                    return "User '{$actor}' added voluntary work '{$this->OrgName}' of '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated voluntary work '{$this->OrgName}' of '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted voluntary work '{$this->OrgName}' of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} voluntary work '{$this->OrgName}' of '{$subject}'.";
            });
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->event = $eventName;

        $properties = $activity->properties ? $activity->properties->toArray() : [];
        $properties['control_no'] = $this->CONTROLNO;
        $properties['user_agent'] = request()->userAgent();
        $properties['ip'] = request()->ip();

        $activity->properties = collect($properties);
    }
}
