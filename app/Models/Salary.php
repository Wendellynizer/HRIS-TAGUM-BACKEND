<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Salary extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'ySalary';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Grade',
        'Step',
        'Rate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Step' => 'integer',
            'Rate' => 'float',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Salary Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = trim("Grade {$this->Grade} Step {$this->Step}");

                if ($eventName === 'created') {
                    return "User '{$actor}' added salary '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated salary '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted salary '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} salary '{$subject}'.";
            });
    }
}
