<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SignatoryMayor extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'libSignatoryMayor';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'FName',
        'Position',
        'Signature',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Signatory Mayor Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->FName ?: $this->Position;

                if ($eventName === 'created') {
                    return "User '{$actor}' added mayor signatory '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated mayor signatory '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted mayor signatory '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} mayor signatory '{$subject}'.";
            });
    }

    public static function getSignatoryMayorName(): ?string
    {
        return self::first()?->FName;
    }
}
