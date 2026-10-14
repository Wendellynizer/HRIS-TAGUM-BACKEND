<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Division extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'yDivision';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'OffCodes',
        'Codes',
        'Descriptions',
        'Abbr',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Division Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added division '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated division '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted division '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} division '{$subject}'.";
            });
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'OffCodes', 'Codes');
    }
}
