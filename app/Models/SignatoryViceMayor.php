<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SignatoryViceMayor extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'libSignatoryViceMayor';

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
            ->useLogName('Signatory Vice Mayor Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->FName ?: $this->Position;

                if ($eventName === 'created') {
                    return "User '{$actor}' added vice mayor signatory '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated vice mayor signatory '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted vice mayor signatory '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} vice mayor signatory '{$subject}'.";
            });
    }
}
