<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class Announcement extends Model
{
    use LogsActivity;

    protected $table = 'tblannouncement';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Announcement',
        'announcement',
        'img',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('announcement')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $title = Str::limit(trim(strip_tags((string) $this->Announcement)), 50) ?: 'announcement';

                if ($eventName === 'created') {
                    return "User '{$actor}' created announcement '{$title}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated announcement '{$title}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted announcement '{$title}'.";
                }

                return "User '{$actor}' {$eventName} announcement '{$title}'.";
            });
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->event = $eventName;

        $properties = $activity->properties ? $activity->properties->toArray() : [];
        $properties['announcement_id'] = $this->ID;
        $properties['user_agent'] = request()->userAgent();
        $properties['ip'] = request()->ip();

        $activity->properties = collect($properties);
    }
}
