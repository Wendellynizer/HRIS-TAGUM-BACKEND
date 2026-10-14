<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Branch extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'yBranch';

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
            ->useLogName('Branch Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added branch '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated branch '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted branch '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} branch '{$subject}'.";
            });
    }
}
