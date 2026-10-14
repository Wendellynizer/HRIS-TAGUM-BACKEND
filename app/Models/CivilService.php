<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CivilService extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'yCivilService';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Codes',
        'Descriptions',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Eligibility Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added eligibility '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated eligibility '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted eligibility '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} eligibility '{$subject}'.";
            });
    }
}
