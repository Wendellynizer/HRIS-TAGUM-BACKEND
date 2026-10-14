<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SignatoryAppointment extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'libSignatoryAppointment';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Signatory1',
        'Position1',
        'Signatory2',
        'Position2',
        'Signatory3',
        'Position3',
        'Signatory4',
        'Position4',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Signatory Appointment Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Signatory1 ?: "ID {$this->ID}";

                if ($eventName === 'created') {
                    return "User '{$actor}' added appointment signatory '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated appointment signatory '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted appointment signatory '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} appointment signatory '{$subject}'.";
            });
    }
}
