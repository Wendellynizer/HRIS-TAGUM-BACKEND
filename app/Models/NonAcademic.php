<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class NonAcademic extends Model
{
    use LogsActivity;

    protected $table = 'xNonAcademic';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'NonAcademic',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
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
                $subject = $this->employee?->getFullName() ?: $this->ControlNo;

                if ($eventName === 'created') {
                    return "User '{$actor}' added non-academic distinction '{$this->NonAcademic}' of '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated non-academic distinction '{$this->NonAcademic}' of '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted non-academic distinction '{$this->NonAcademic}' of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} non-academic distinction '{$this->NonAcademic}' of '{$subject}'.";
            });
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->event = $eventName;

        $properties = $activity->properties ? $activity->properties->toArray() : [];
        $properties['control_no'] = $this->ControlNo;
        $properties['user_agent'] = request()->userAgent();
        $properties['ip'] = request()->ip();

        $activity->properties = collect($properties);
    }
}
