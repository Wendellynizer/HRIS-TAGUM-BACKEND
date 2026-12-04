<?php

namespace App\Services;

use App\Models\ActiveEmployee;
use App\Models\LeaveApplication;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class StepIncrementNoticeService
{
    public const ELIGIBLE_STATUS = [
        'ELECTIVE',
        'PERMANENT',
        'REGULAR',
        'CO-TERMINOUS',
    ];

    private const DEFERMENT_THRESHOLD_DAYS = 90;


    public function getEligibleEmployees(?string $rawDateFilter = null): Collection
    {
        $dateMonth = $rawDateFilter ? $this->parseFilterDate($rawDateFilter) : now()->endOfMonth();
        $effectiveFilterDate = $dateMonth->copy()->startOfDay();
        $month = (int) $dateMonth->month;
        $year = (int) $dateMonth->year;

        $stepCandidates = ActiveEmployee::query()
            ->join('vwstep', 'vwActive.ControlNo', '=', 'vwstep.controlno')
            ->select([
                'vwActive.Surname as surname',
                'vwActive.Firstname as firstname',
                'vwActive.MiddleName as middlename',
                'vwActive.ControlNo as control_no',
                'vwActive.Designation as designation',
                'vwActive.sex as sex',
                'vwstep.steps as step',
                'vwstep.grades as salary_grade',
                'vwstep.fromdate as from_date',
                DB::raw('0 AS new_step'),
            ])
            ->whereMonth('vwstep.fromdate', $month)
            ->whereYear('vwstep.fromdate', $year - 3)
            ->whereIn('vwActive.Status', self::ELIGIBLE_STATUS);


        $stepIncrements = ActiveEmployee::query()
            ->join('xService', 'vwActive.ControlNo', '=', 'xService.ControlNo')
            ->select([
                'vwActive.Surname as surname',
                'vwActive.Firstname as firstname',
                'vwActive.MiddleName as middlename',
                'vwActive.ControlNo as control_no',
                'vwActive.Designation as designation',
                'vwActive.sex as sex',
                'xService.steps as step',
                'xService.grades as salary_grade',
                'xService.fromdate as from_date',
                'xService.steps as new_step',
            ])
            ->whereMonth('xService.fromdate', $month)
            ->whereYear('xService.fromdate', $year)
            ->where('xService.SepCause', 'STEP INCREMENT');


        $rows = $stepCandidates
            ->union($stepIncrements)
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $controlNos = $rows
            ->pluck('control_no')
            ->map(fn($controlNo) => trim((string) $controlNo))
            ->unique()
            ->values();

        $services = Service::query()
            ->select([
                'ControlNo',
                'FromDate as from_date',
                'ToDate as to_date',
                'Steps as step',
                'Grades as salary_grade',
                'SepCause as sep_cause',
            ])
            ->whereIn('ControlNo', $controlNos)
            ->orderBy('FromDate', 'desc')
            ->orderBy('PMID', 'desc')
            ->get()
            ->groupBy(fn(Service $service) => trim((string) $service->ControlNo));


        return $rows->map(function (ActiveEmployee $row) use ($services, $effectiveFilterDate): array {
            $controlNo = trim((string) $row->control_no);
            $qualifyingServices = $this->filterQualifyingServices(
                $services->get($controlNo, collect())
            )->values();

            $duration = $this->calculateServiceDuration($qualifyingServices, $effectiveFilterDate);


            $earliestFromDate = $qualifyingServices
                ->map(fn($service) => $this->parseServiceCarbon($service->from_date))
                ->filter()
                ->min();

            $totalLeaveDays = $earliestFromDate
                ? $this->getTotalLeaveDays($controlNo, $earliestFromDate, $earliestFromDate->copy()->addYears(3))
                : 0.0;

            $isDeferred = $totalLeaveDays > self::DEFERMENT_THRESHOLD_DAYS;

            return [
                'control_no' => $controlNo,
                'surname' => trim((string) $row->surname),
                'firstname' => trim((string) $row->firstname),
                'middlename' => $row->middlename !== null ? trim((string) $row->middlename) : null,
                'designation' => $row->designation !== null ? trim((string) $row->designation) : null,
                'sex' => $row->sex !== null ? trim((string) $row->sex) : null,
                'step' => (int) $row->step,
                'salary_grade' => (int) $row->salary_grade,
                'from_date' => $row->from_date ? Carbon::parse($row->from_date)->toDateString() : null,
                'new_step' => (int) $row->new_step,
                'is_eligible' => $row->new_step !== 0,
                'service_years' => $duration['years'],
                'service_months' => $duration['months'],
                'service_days' => $duration['days'],
                'is_deferred' => $isDeferred,
                'total_deferred_days' => $this->formatDeferredDays($totalLeaveDays),
            ];
        });
    }


    private function calculateServiceDuration(Collection $qualifyingServices, Carbon $asOfDate): array
    {
        $totalServiceDays = 0;
        $earliestStartDate = null;

        foreach ($qualifyingServices as $serviceRecord) {
            $startDate = $this->parseServiceCarbon($serviceRecord->from_date);
            $recordEndDate = $this->parseServiceCarbon($serviceRecord->to_date);
            $endDate = ($recordEndDate === null || $recordEndDate->gt($asOfDate))
                ? $asOfDate
                : $recordEndDate;

            if (! $startDate || $endDate->lt($startDate)) {
                continue;
            }

            if ($earliestStartDate === null || $startDate->lt($earliestStartDate)) {
                $earliestStartDate = $startDate->copy();
            }

            $totalServiceDays += $startDate->diffInDays($endDate) + 1;
        }

        if ($earliestStartDate === null || $totalServiceDays <= 0) {
            return ['years' => 0, 'months' => 0, 'days' => 0];
        }

        $adjustedEndDate = $earliestStartDate->copy()->addDays($totalServiceDays);
        $serviceInterval = $earliestStartDate->diff($adjustedEndDate);

        return [
            'years' => $serviceInterval->y,
            'months' => $serviceInterval->m,
            'days' => $serviceInterval->d,
        ];
    }

    private function getTotalLeaveDays(string $controlNo, Carbon $fromDate, Carbon $toDate): float
    {
        return (float) LeaveApplication::query()
            ->where('employee_control_no', $controlNo)
            ->where('status', 'APPROVED')
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereDate('start_date', '>=', $fromDate->toDateString())
            ->whereDate('end_date', '<=', $toDate->toDateString())
            ->sum('total_days');
    }

    public function isEmployeeEligible(string $controlNo, ?string $rawFilterDate = null): bool
    {
        $effectiveFilterDate = ($rawFilterDate ? $this->parseFilterDate($rawFilterDate) : now()->endOfMonth())->startOfDay();

        $records = Service::query()
            ->select([
                'FromDate as from_date',
                'ToDate as to_date',
                'Steps as step',
                'Grades as salary_grade',
                'SepCause as sep_cause',
            ])
            ->where('ControlNo', $controlNo)
            ->orderBy('FromDate', 'desc')
            ->orderBy('PMID', 'desc')
            ->get();

        $qualifying = $this->filterQualifyingServices($records)->values();
        if ($qualifying->isEmpty() || (int) $qualifying->first()->step >= 8) {
            return false;
        }

        $duration = $this->calculateServiceDuration($qualifying, $effectiveFilterDate);

        return $duration['years'] >= 3;
    }



    private function filterQualifyingServices(Collection $records): Collection
    {
        if ($records->isEmpty()) {
            return collect();
        }

        $first = $records->first();

        return $records->takeUntil(function ($service) use ($first) {
            $grade = $service->salary_grade;
            $step = $service->step;
            $sepCause = strtoupper(trim((string) $service->sep_cause));

            return $grade != $first->salary_grade
                || $step != $first->step
                || $sepCause === 'STEP INCREMENT';
        });
    }

    private function parseServiceCarbon(mixed $rawDate): ?Carbon
    {
        $value = trim((string) $rawDate);

        if ($value === '') {
            return null;
        }

        return Carbon::parse($value)->startOfDay();
    }

    private function formatDeferredDays(float $totalDays): string
    {
        $wholeDays = (int) floor(round($totalDays, 2));

        if ($wholeDays <= 0) {
            return '0 days';
        }

        $totalMonths = intdiv($wholeDays, 30);
        $years = intdiv($totalMonths, 12);
        $months = $totalMonths % 12;
        $days = $wholeDays % 30;

        $parts = [];

        if ($years > 0) {
            $parts[] = $years === 1 ? '1 year' : "{$years} years";
        }

        if ($months > 0) {
            $parts[] = $months === 1 ? '1 month' : "{$months} months";
        }

        if ($days > 0) {
            $parts[] = $days === 1 ? '1 day' : "{$days} days";
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        $last = array_pop($parts);

        return implode(', ', $parts) . " and {$last}";
    }

    private function parseFilterDate(string $rawFilterDate): Carbon
    {
        return Carbon::createFromFormat('!m-Y', $rawFilterDate)->endOfMonth();
    }
}
