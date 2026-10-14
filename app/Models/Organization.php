<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class Organization extends Model
{
    use LogsActivity;

    protected $table = 'xOrganization';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'Organization',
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
                    return "User '{$actor}' added organization '{$this->Organization}' to '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated organization '{$this->Organization}' of '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted organization '{$this->Organization}' of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} organization '{$this->Organization}' of '{$subject}'.";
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
