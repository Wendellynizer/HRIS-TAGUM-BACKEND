<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SalarySchedule extends Model
{
    use LogsActivity;

    protected $table = 'tblSalarySchedule';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Status',
        'Grade',
        'Steps',
        'Salary',
        'Tranche',
        'EffectivityDate',
        'IssuanceReference',
    ];

    // return distinct statuses in desc order
    public function statuses()
    {
        return self::whereNotNull('Status')
            ->distinct()
            ->orderByDesc('Status')
            ->pluck('Status')
            ->toArray();
    }

    public function getCurrentTranche()
    {
        $year = now()->year;

        $record = self::whereYear('EffectivityDate', '=', $year)
            ->orderByDesc('EffectivityDate')
            ->orderByDesc('Tranche')
            ->first(['IssuanceReference', 'Tranche'])
            ?? self::orderByDesc('EffectivityDate')
            ->orderByDesc('Tranche')
            ->first(['IssuanceReference', 'Tranche']);

        if (!$record) {
            return [];
        }

        return [
            'issuance_reference' => $record->IssuanceReference,
            'tranche' => $record->Tranche
        ];
    }

    public function getCurrentSalaraySchedule()
    {
        $record = self::whereYear('EffectivityDate', '=', '2027')
            ->orderByDesc('EffectivityDate')
            ->orderByDesc('Tranche')
            ->get();

        return $record;
    }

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
