<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Designation extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'yDesignation';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Codes',
        'Descriptions',
        'Status',
        'Grade',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Designation Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added designation '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated designation '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted designation '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} designation '{$subject}'.";
            });
    }
}
