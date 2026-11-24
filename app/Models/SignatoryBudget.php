<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SignatoryBudget extends Model
{
    use LogsActivity;

    protected $connection = 'prod_db';

    protected $table = 'libSignatoryBudget';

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
            ->useLogName('Signatory Budget Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->FName ?: $this->Position;

                if ($eventName === 'created') {
                    return "User '{$actor}' added budget signatory '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated budget signatory '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted budget signatory '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} budget signatory '{$subject}'.";
            });
    }

    public static function getName(): ?string
    {
        return self::first()?->FName;
    }
}
