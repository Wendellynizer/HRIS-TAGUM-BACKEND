<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SalarySchedule extends Model
{
    use LogsActivity;

    // protected $connection = 'prod_db';

    protected $table = 'tblSalarySchedule';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Status',
        'Grade',
        'Steps',
        'Salary',
        'Tranche',
        'EffectivityDate'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Salary Schedule Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = "Grade {$this->Grade} Step {$this->Steps} ({$this->Status})";

                if ($eventName === 'created') {
                    return "User {$actor} added salary schedule {$subject}.";
                }

                if ($eventName === 'updated') {
                    return "User {$actor} updated salary schedule {$subject}.";
                }

                if ($eventName === 'deleted') {
                    return "User {$actor} deleted salary schedule {$subject}.";
                }

                return "User {$actor} {$eventName} salary schedule {$subject}.";
            });
    }
}
