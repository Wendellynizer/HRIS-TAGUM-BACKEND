<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class WorkExperience extends Model
{
    use LogsActivity;

    protected $table = 'xExperience';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'CONTROLNO',
        'WFrom',
        'WTo',
        'WPosition',
        'WCompany',
        'WSalary',
        'WGrade',
        'Status',
        'WGov',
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
                    return "User '{$actor}' added new work experience of '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated work experience of '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted work experience of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} work experience of '{$subject}'.";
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
