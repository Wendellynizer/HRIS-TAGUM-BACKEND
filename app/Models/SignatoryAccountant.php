<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SignatoryAccountant extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'libSignatoryAcctg';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'FName',
        'Position',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Signatory Accountant Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->FName ?: $this->Position;

                if ($eventName === 'created') {
                    return "User '{$actor}' added accountant signatory '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated accountant signatory '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted accountant signatory '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} accountant signatory '{$subject}'.";
            });
    }
}
