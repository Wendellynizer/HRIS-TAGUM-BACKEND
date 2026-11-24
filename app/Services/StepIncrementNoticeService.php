<?php

namespace App\Services;

use App\Models\ActiveEmployee;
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

    /**
     * Get eligible employees for step increment as of a given date.
     */
    // public function getEligibleEmployees(?string $rawFilterDate = null): Collection
    // {
    //     $filterDate = $rawFilterDate ? $this->parseFilterDate($rawFilterDate) : null;
    //     $targetDate = ($filterDate ?? now())->copy()->startOfMonth();
    //     $effectiveFilterDate = $filterDate ? $filterDate->copy() : Carbon::today();
    //     $targetYear = (int) $targetDate->year;
    //     $targetMonth = (int) $targetDate->month;
    //     $filterDateString = $effectiveFilterDate->toDateString();

    //     $sql = <<<'SQL'
    //         WITH RankedServices AS (
    //             SELECT 
    //                 s.ControlNo,
    //                 s.FromDate,
    //                 s.ToDate,
    //                 s.Grades,
    //                 s.Steps,
    //                 s.SepCause,
    //                 ROW_NUMBER() OVER (PARTITION BY s.ControlNo ORDER BY s.FromDate DESC) AS rn
    //             FROM xService s
    //             INNER JOIN vwActive e ON e.ControlNo = s.ControlNo
    //             WHERE e.Status IN ('ELECTIVE', 'PERMANENT', 'REGULAR', 'CO-TERMINOUS')
    //             AND e.Steps < 8
    //         ),
    //         LatestService AS (
    //             SELECT ControlNo, Grades AS current_grade, Steps AS current_step
    //             FROM RankedServices
    //             WHERE rn = 1
    //         ),
    //         Boundaries AS (
    //             SELECT 
    //                 r.ControlNo,
    //                 MAX(r.FromDate) AS boundary_date
    //             FROM RankedServices r
    //             INNER JOIN LatestService l ON l.ControlNo = r.ControlNo
    //             WHERE r.Grades != l.current_grade
    //             OR r.Steps != l.current_step
    //             OR UPPER(LTRIM(RTRIM(ISNULL(r.SepCause, '')))) = 'STEP INCREMENT'
    //             GROUP BY r.ControlNo
    //         ),
    //         QualifyingServices AS (
    //             SELECT 
    //                 s.ControlNo,
    //                 s.FromDate,
    //                 s.ToDate,
    //                 s.Grades,
    //                 s.Steps,
    //                 s.SepCause,
    //                 s.rn
    //             FROM RankedServices s
    //             LEFT JOIN Boundaries b ON b.ControlNo = s.ControlNo
    //             WHERE b.boundary_date IS NULL OR s.FromDate > b.boundary_date
    //         )
    //         SELECT 
    //             e.ControlNo,
    //             e.ControlNo AS control_no,
    //             e.Name3 AS fullname,
    //             e.Designation AS designation,
    //             e.Status AS status,
    //             e.Steps AS step,
    //             e.Grades AS salary_grade,
    //             agg.earliest_from_date,
    //             agg.total_days,
    //             ROUND(CAST(agg.total_days AS FLOAT) / 365.25, 2) AS total_service_years,
    //             CONVERT(varchar(10), DATEADD(year, 3, agg.earliest_from_date), 120) AS final_eligibility_date
    //         FROM vwActive e
    //         INNER JOIN (
    //             SELECT 
    //                 ControlNo,
    //                 MIN(FromDate) AS earliest_from_date,
    //                 SUM(
    //                     DATEDIFF(
    //                         day, 
    //                         FromDate, 
    //                         CASE 
    //                             WHEN rn = 1 OR ToDate IS NULL THEN ?
    //                             ELSE ToDate 
    //                         END
    //                     ) + 1
    //                 ) AS total_days
    //             FROM QualifyingServices
    //             GROUP BY ControlNo
    //         ) agg ON agg.ControlNo = e.ControlNo
    //         WHERE e.Status IN ('ELECTIVE', 'PERMANENT', 'REGULAR', 'CO-TERMINOUS')
    //         AND e.Steps < 8
    //         AND YEAR(DATEADD(year, 3, agg.earliest_from_date)) = ?
    //         AND MONTH(DATEADD(year, 3, agg.earliest_from_date)) = ?
    //         ORDER BY total_service_years DESC
    //         SQL;


    //     $rows = DB::select($sql, [
    //         $filterDateString,
    //         $targetYear,
    //         $targetMonth,
    //     ]);

    //     if (empty($rows)) {
    //         return collect();
    //     }

    //     $controlNos = array_map(static fn($r) => (string) $r->ControlNo, $rows);

    //     // Fetch service records for eligible employees to set relation
    //     $services = Service::query()
    //         ->select([
    //             'ControlNo',
    //             'FromDate as from_date',
    //             'ToDate as to_date',
    //             'Designation as designation',
    //             'Steps as step',
    //             'Grades as salary_grade',
    //             'SepCause as sep_cause',
    //             'SepDate as sep_date',
    //         ])
    //         ->whereIn('ControlNo', $controlNos)
    //         ->orderBy('FromDate', 'desc')
    //         ->get()
    //         ->groupBy('ControlNo');

    //     $eligibleEmployees = collect();

    //     foreach ($rows as $row) {
    //         $employee = new ActiveEmployee;
    //         $employee->forceFill([
    //             'ControlNo' => $row->ControlNo,
    //             'control_no' => $row->control_no,
    //             'Name3' => $row->fullname,
    //             'fullname' => $row->fullname,
    //             'Designation' => $row->designation,
    //             'designation' => $row->designation,
    //             'Status' => $row->status,
    //             'status' => $row->status,
    //             'Steps' => $row->step,
    //             'step' => $row->step,
    //             'Grades' => $row->salary_grade,
    //             'salary_grade' => $row->salary_grade,
    //         ]);

    //         $records = $services->get($row->ControlNo, collect());
    //         $filteredServices = $this->filterQualifyingServices($records);

    //         $employee->setRelation('services', $filteredServices);
    //         $employee->setAttribute('total_service_years', (float) $row->total_service_years);
    //         $employee->setAttribute('is_eligible_for_step_increment', ((float) $row->total_service_years) >= 3.0);
    //         $employee->setAttribute('is_three_years_this_month', true);
    //         $employee->setAttribute('final_eligibility_date', $row->final_eligibility_date);

    //         $eligibleEmployees->push($employee);
    //     }

    //     return $eligibleEmployees;
    // }

    public function getEligibleEmployees(?string $rawDateFilter = null): Collection
    {
        $dateMonth = $rawDateFilter ? $this->parseFilterDate($rawDateFilter) : now();
        $effectiveFilterDate = ($rawDateFilter ? $dateMonth->copy() : Carbon::today())->startOfDay();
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
            ->where(function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('vwstep.controlno', '002147')
                        ->where('rn', 12);
                })->orWhere(function ($subQuery) {
                    $subQuery->where('vwstep.controlno', '<>', '002147')
                        ->where('rn', 1);
                });
            })
            ->whereMonth('vwstep.fromdate', $month)
            ->whereYear('vwstep.fromdate', $year - 3)
            // ->whereIn('vwActive.Status', ['regular', 'co-terminous', 'elective']);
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
                'service_years' => $duration['years'],
                'service_months' => $duration['months'],
                'service_days' => $duration['days'],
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










    /**
     * Check whether an employee has at least 3 years of qualifying continuous service at their current grade and step.
     */
    public function isEmployeeEligible(string $controlNo, ?string $rawFilterDate = null): bool
    {
        $effectiveFilterDate = ($rawFilterDate ? $this->parseFilterDate($rawFilterDate) : Carbon::today())->startOfDay();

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

        $totalDays = 0;
        foreach ($qualifying as $index => $service) {
            $from = $service->from_date ? Carbon::parse($service->from_date)->startOfDay() : null;
            $to = ($index === 0 || $service->to_date === null)
                ? $effectiveFilterDate
                : Carbon::parse($service->to_date)->startOfDay();

            if (! $from || $to->lt($from)) {
                continue;
            }

            $totalDays += $from->diffInDays($to) + 1;
        }

        return round($totalDays / 365.25, 2) >= 3.0;
    }

    private function parseServiceCarbon(mixed $rawDate): ?Carbon
    {
        $value = trim((string) $rawDate);

        if ($value === '') {
            return null;
        }

        return Carbon::parse($value)->startOfDay();
    }

    private function parseFilterDate(string $rawFilterDate): Carbon
    {
        if (Carbon::hasFormat($rawFilterDate, 'm-Y')) {
            return Carbon::createFromFormat('!m-Y', $rawFilterDate)->endOfMonth();
        }

        if (Carbon::hasFormat($rawFilterDate, 'Y-m-d')) {
            return Carbon::createFromFormat('!Y-m-d', $rawFilterDate);
        }

        return Carbon::parse($rawFilterDate);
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
}
