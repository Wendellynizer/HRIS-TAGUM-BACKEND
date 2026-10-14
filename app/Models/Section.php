<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Section extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'ySection';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'OffCodes',
        'DivCodes',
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
            ->useLogName('Section Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added section '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated section '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted section '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} section '{$subject}'.";
            });
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'OffCodes', 'Codes');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'DivCodes', 'Codes');
    }
}
