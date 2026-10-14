<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Unit extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'yUnit';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'OffCodes',
        'DivCodes',
        'SecCodes',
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
            ->useLogName('Unit Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added unit '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated unit '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted unit '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} unit '{$subject}'.";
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

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'SecCodes', 'Codes');
    }
}
