<?php

namespace App\Models;

use App\Enums\PlantCodeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class Service extends Model
{
    use LogsActivity;

    protected $table = 'xService';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'FromDate',
        'ToDate',
        'DesigCode',
        'Designation',
        'StatCode',
        'Status',
        'OffCode',
        'Office',
        'BranCode',
        'Branch',
        'LVRemarks',
        'RateDay',
        'RateMon',
        'RateYear',
        'SepDate',
        'SepCause',
        'AppCode',
        'DivCode',
        'Divisions',
        'SecCode',
        'Sections',
        'PlantCode',
        'Renew',
        'Grades',
        'Steps',
        'Charges',
    ];

    #[Override]
    public function casts(): array
    {
        return [
            'FromDate' => 'date:Y-m-d',
            'ToDate' => 'date:Y-m-d',
            'SepDate' => 'date:Y-m-d',
            'RateDay' => 'decimal:2',
            'RateMon' => 'decimal:2',
            'RateYear' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Service Record')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->personalInfo?->getFullName() ?: $this->ControlNo;
                $designation = $this->Designation ?: 'service record';

                if ($eventName === 'created') {
                    return "User '{$actor}' added service record '{$designation}' to '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated service record '{$designation}' of '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted service record '{$designation}' of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} service record '{$designation}' of '{$subject}'.";
            });
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $activity->event = $eventName;

        $properties = $activity->properties ? $activity->properties->toArray() : [];
        $properties['control_no'] = $this->ControlNo;
        $properties['designation'] = $this->Designation;
        $properties['user_agent'] = request()->userAgent();
        $properties['ip'] = request()->ip();

        $activity->properties = collect($properties);
    }

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }

    public function scopeExpiringWithinMonths(Builder $query, int $months = 2, ?PlantCodeType $status = null): Builder
    {
        $today = now()->toDateString();
        $endDate = now()->addMonthsNoOverflow($months)->endOfMonth()->toDateString();

        $query->whereDate($query->qualifyColumn('FromDate'), '<=', $today)
            ->whereDate($query->qualifyColumn('ToDate'), '>=', $today)
            ->whereDate($query->qualifyColumn('ToDate'), '<=', $endDate)
            ->whereIn($query->qualifyColumn('BranCode'), ['1', '00001', '00065'])
            ->whereColumn($query->qualifyColumn('FromDate'), '<>', $query->qualifyColumn('ToDate'));

        if ($status === PlantCodeType::Contractual) {
            return $query->where($query->qualifyColumn('Status'), $status->value)
                ->where($query->qualifyColumn('Charges'), 'like', 'PROG - %');
        }

        if ($status !== null) {
            return $query->where($query->qualifyColumn('Status'), $status->value);
        }

        return $query->where(function (Builder $q) {
            $q->whereIn($q->qualifyColumn('Status'), [
                PlantCodeType::Casual->value,
                PlantCodeType::Honorarium->value,
            ])->orWhere(function (Builder $sub) {
                $sub->where($sub->qualifyColumn('Status'), PlantCodeType::Contractual->value)
                    ->where($sub->qualifyColumn('Charges'), 'like', 'PROG - %');
            });
        });
    }

    public function scopeForCharge(Builder $query, ?string $charge): Builder
    {
        if (!$charge) {
            return $query;
        }

        $val = trim(urldecode($charge));

        return $val === '0'
            ? $query->where(fn($s) => $s->whereNull('xService.Charges')->orWhere('xService.Charges', '')->orWhere('xService.Charges', '0'))
            : $query->where('xService.Charges', $val);
    }
}
