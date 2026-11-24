<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ActiveEmployee extends Model
{
    protected $table = 'vwActive';

    protected $primaryKey = 'ControlNo';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'BirthDate' => 'date:Y-m-d',
            'FromDate' => 'date:Y-m-d',
            'ToDate' => 'date:Y-m-d',
        ];
    }

    public function getName1Attribute(): ?string
    {
        return $this->attributes['Name1'] ?? null;
    }

    public function getName2Attribute(): ?string
    {
        return $this->attributes['Name2'] ?? null;
    }

    public function getName3Attribute(): ?string
    {
        return $this->attributes['Name3'] ?? null;
    }

    public function getName4Attribute(): ?string
    {
        return $this->attributes['Name4'] ?? null;
    }


    public function personalInfo(): HasOne
    {
        return $this->hasOne(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }

    public function services(): HasMany
    {
        // return $this->hasMany(Service::class, 'ControlNo', 'ControlNo')->orderBy('FromDate', 'desc');
        return $this->hasMany(Service::class, 'ControlNo', 'ControlNo');
    }

    public function latestService(): HasOne
    {
        return $this->hasOne(Service::class, 'ControlNo', 'ControlNo')->ofMany('FromDate', 'max');
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'ControlNo', 'ControlNo');
    }

    public function currentService(): HasOne
    {
        return $this->hasOne(Service::class, 'ControlNo', 'ControlNo')
            ->whereColumn('FromDate', '<>', 'ToDate')
            ->where('FromDate', '<=', now()->toDateString())
            ->where('ToDate', '>=', now()->toDateString());
    }

    public function getLengthOfCurrentServiceAttribute(): array
    {
        return $this->getLengthOfCurrentService();
    }

    public function getLengthOfCurrentService(CarbonInterface|string|null $asOfDate = null): array
    {
        $startDate = $this->services()
            ->where('Designation', $this->Designation)
            ->min('FromDate');

        if (! $startDate) {
            $startDate = $this->FromDate;
        }

        if (! $startDate) {
            return [
                'years' => 0,
                'months' => 0,
                'days' => 0,
                'formatted' => '0 DAY(S)',
            ];
        }

        $start = Carbon::parse($startDate);
        $end = $asOfDate ? Carbon::parse($asOfDate) : now();

        if ($start->gt($end)) {
            return [
                'years' => 0,
                'months' => 0,
                'days' => 0,
                'formatted' => '0 DAY(S)',
            ];
        }

        $diff = $start->diff($end);

        $yearsStr = $diff->y === 1 ? '1 YEAR' : "{$diff->y} YEAR(S)";
        $monthsStr = $diff->m === 1 ? '1 MONTH' : "{$diff->m} MONTH(S)";
        $daysStr = $diff->d === 1 ? '1 DAY' : "{$diff->d} DAY(S)";

        return [
            'years' => $diff->y,
            'months' => $diff->m,
            'days' => $diff->d,
            'formatted' => "{$yearsStr}, {$monthsStr}, AND {$daysStr}",
        ];
    }
}
