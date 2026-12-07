<?php

namespace App\Services;

use App\Enums\DailyTimeRecordType;
use App\Models\ActiveEmployee;
use App\Models\Announcement;
use App\Models\AttendanceRawLog;
use App\Models\DailyTimeRecord;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Pagination\CursorPaginator;

class DashboardService
{
    private const LIST_LIMIT = 5;

    private const EMPLOYEE_LIST_COLUMNS = [
        'ControlNo',
        'Status',
        'Designation',
        'Office',
        'Name1',
        'Name3',
        'Surname',
        'Firstname',
    ];

    public function getDashboardData(?string $asOfDate = null, ?int $perPage = null): array
    {
        $refDate = $asOfDate ? Carbon::parse($asOfDate) : Carbon::today();
        $listLimit = $perPage ?? self::LIST_LIMIT;
        $counts = $this->getWorkforceCounts($refDate);
        $contractData = $this->getContractMonitoring($refDate, $listLimit);
        $approachingRetirement = $this->getApproachingRetirement($refDate, $listLimit);
        $seniorEmployees = $this->getSeniorEmployees($refDate, $listLimit);
        $announcements = $this->getRecentAnnouncements(self::LIST_LIMIT);
        $dtrToday = $this->getDailyWorkforce($refDate);

        return [
            'as_of_date' => $refDate->toDateString(),
            'dtr_today' => $dtrToday,
            'total_active_employees' => $counts['total_active'],
            'total_active_elective' => $counts['elective'],
            'total_active_appointed' => $counts['appointed'],
            'total_active_coterminous' => $counts['coterminous'],
            'total_active_permanent' => $counts['permanent'],
            'total_active_casual' => $counts['casual'],
            'total_active_contractual' => $counts['contractual'],
            'total_active_honorarium' => $counts['honorarium'],
            'gender_counts' => $counts['gender_counts'],
            'age_distribution' => $counts['age_distribution'],
            'contract_monitoring' => $contractData['summary'],
            'contracts_ending_soon' => $contractData['ending_soon'],
            'approaching_retirement' => $approachingRetirement,
            'senior_employees' => $seniorEmployees,
            'announcements' => $announcements,
        ];
    }

    private function getWorkforceCounts(Carbon $refDate): array
    {
        $asOfDate = $refDate->toDateString();
        $nextDay = $refDate->copy()->addDay()->toDateString();
        $cutoff = fn(int $years): string => $refDate->copy()->subYears($years)->addDay()->toDateString();

        $ageRanges = [
            '18_below' => [$cutoff(18), $nextDay],
            '18_30' => [$cutoff(31), $cutoff(18)],
            '31_40' => [$cutoff(41), $cutoff(31)],
            '41_50' => [$cutoff(51), $cutoff(41)],
            '51_60' => [$cutoff(61), $cutoff(51)],
            '61_64' => [$cutoff(65), $cutoff(61)],
            '65_68' => [$cutoff(69), $cutoff(65)],
        ];

        $ageSelects = [];
        $bindings = [];

        foreach ($ageRanges as $key => [$start, $end]) {
            $ageSelects[] = "SUM(CASE WHEN xPersonal.BirthDate IS NOT NULL AND xPersonal.BirthDate >= ? AND xPersonal.BirthDate < ? THEN 1 ELSE 0 END) as age_{$key}";
            $bindings[] = $start;
            $bindings[] = $end;
        }

        $ageSelects[] = 'SUM(CASE WHEN xPersonal.BirthDate IS NOT NULL AND xPersonal.BirthDate < ? THEN 1 ELSE 0 END) as age_69_plus';
        $bindings[] = $cutoff(69);

        $row = Service::query()
            ->toBase()
            ->leftJoin('xPersonal', 'xPersonal.ControlNo', '=', 'xService.ControlNo')
            ->selectRaw("
                COUNT(xService.ControlNo) as total_active,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) = 'ELECTIVE' THEN 1 ELSE 0 END) as elective,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) = 'APPOINTED' THEN 1 ELSE 0 END) as appointed,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) = 'CO-TERMINOUS' THEN 1 ELSE 0 END) as coterminous,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) = 'REGULAR' THEN 1 ELSE 0 END) as permanent,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) = 'CASUAL' THEN 1 ELSE 0 END) as casual,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) IN ('CONTRACTUAL', 'JOB ORDER') THEN 1 ELSE 0 END) as contractual,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xService.Status))) = 'HONORARIUM' THEN 1 ELSE 0 END) as honorarium,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xPersonal.Sex))) = 'MALE' THEN 1 ELSE 0 END) as male,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(xPersonal.Sex))) = 'FEMALE' THEN 1 ELSE 0 END) as female,
                " . implode(",\n                ", $ageSelects) . '
            ', $bindings)
            ->where('xService.FromDate', '<', $nextDay)
            ->where('xService.ToDate', '>=', $asOfDate)
            ->whereIn('xService.BranCode', ['1', '00001', '00065'])
            ->whereColumn('xService.FromDate', '<>', 'xService.ToDate')
            ->first();

        $totalActive = (int) ($row->total_active ?? 0);
        $maleCount = (int) ($row->male ?? 0);
        $femaleCount = (int) ($row->female ?? 0);

        return [
            'total_active' => $totalActive,
            'elective' => (int) ($row->elective ?? 0),
            'appointed' => (int) ($row->appointed ?? 0),
            'coterminous' => (int) ($row->coterminous ?? 0),
            'permanent' => (int) ($row->permanent ?? 0),
            'casual' => (int) ($row->casual ?? 0),
            'contractual' => (int) ($row->contractual ?? 0),
            'honorarium' => (int) ($row->honorarium ?? 0),
            'gender_counts' => [
                'male' => $maleCount,
                'female' => $femaleCount,
            ],
            'age_distribution' => [
                'age_18_below' => (int) ($row->age_18_below ?? 0),
                'age_18_30' => (int) ($row->age_18_30 ?? 0),
                'age_31_40' => (int) ($row->age_31_40 ?? 0),
                'age_41_50' => (int) ($row->age_41_50 ?? 0),
                'age_51_60' => (int) ($row->age_51_60 ?? 0),
                'age_61_64' => (int) ($row->age_61_64 ?? 0),
                'age_65_68' => (int) ($row->age_65_68 ?? 0),
                'age_69_above' => (int) ($row->age_69_plus ?? 0),
            ],
        ];
    }

    private function getRecentAnnouncements(int $limit = 5): array
    {
        return Announcement::query()
            ->select([
                'ID as id',
                'Announcement as announcement',
                'img',
            ])
            ->latest('ID')
            ->limit($limit)
            ->toBase()
            ->get()
            ->map(fn(object $row): array => (array) $row)
            ->all();
    }

    private function getContractMonitoring(Carbon $refDate, int $limit = self::LIST_LIMIT): array
    {
        $startDate = $refDate->toDateString();
        $endDate = $refDate->copy()->addMonths(2)->endOfDay()->toDateString();

        $baseQuery = ActiveEmployee::query()
            ->toBase()
            ->whereNotNull('ToDate')
            ->whereBetween('ToDate', [$startDate, $endDate]);

        $summaryRow = (clone $baseQuery)
            ->selectRaw("
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(Status))) = 'CASUAL' THEN 1 ELSE 0 END) as casual,
                SUM(CASE WHEN UPPER(LTRIM(RTRIM(Status))) IN ('CONTRACTUAL', 'JOB ORDER') AND Charges LIKE 'PROG - %' THEN 1 ELSE 0 END) as contractual
            ")
            ->first();

        $paginator = (clone $baseQuery)
            ->where(function ($query): void {
                $query->whereRaw("UPPER(LTRIM(RTRIM(Status))) = 'CASUAL'")
                    ->orWhere(function ($sub): void {
                        $sub->whereRaw("UPPER(LTRIM(RTRIM(Status))) IN ('CONTRACTUAL', 'JOB ORDER')")
                            ->where('Charges', 'like', 'PROG - %');
                    });
            })
            ->orderBy('ToDate', 'asc')
            ->orderBy('ControlNo', 'asc')
            ->cursorPaginate($limit, [...self::EMPLOYEE_LIST_COLUMNS, 'FromDate', 'ToDate'], 'contracts_cursor');

        $endingSoon = $this->formatCursorPage($paginator, fn(object $emp): array => [
            'control_no' => (string) $emp->ControlNo,
            'name' => $this->formatEmployeeName($emp),
            'status' => (string) $emp->Status,
            'designation' => (string) ($emp->Designation ?? ''),
            'office' => (string) ($emp->Office ?? ''),
            'from_date' => $this->formatDate($emp->FromDate),
            'to_date' => $this->formatDate($emp->ToDate),
        ]);

        $casualCount = (int) ($summaryRow->casual ?? 0);
        $contractualCount = (int) ($summaryRow->contractual ?? 0);

        return [
            'summary' => [
                'casual' => $casualCount,
                'contractual' => $contractualCount,
                'total' => $casualCount + $contractualCount,
            ],
            'ending_soon' => $endingSoon,
        ];
    }

    private function getApproachingRetirement(Carbon $refDate, int $limit = self::LIST_LIMIT): array
    {
        $minBirth = $refDate->copy()->subYears(65)->toDateString();
        $maxBirth = $refDate->copy()->subYears(65)->addMonths(6)->toDateString();

        $paginator = ActiveEmployee::query()
            ->toBase()
            ->whereNotNull('BirthDate')
            ->whereBetween('BirthDate', [$minBirth, $maxBirth])
            ->orderBy('BirthDate', 'asc')
            ->orderBy('ControlNo', 'asc')
            ->cursorPaginate($limit, [...self::EMPLOYEE_LIST_COLUMNS, 'BirthDate'], 'retirement_cursor');

        return $this->formatCursorPage($paginator, function (object $emp) use ($refDate): array {
            $birthDate = Carbon::parse((string) $emp->BirthDate);

            return [
                'control_no' => (string) $emp->ControlNo,
                'name' => $this->formatEmployeeName($emp),
                'birth_date' => $birthDate->toDateString(),
                'retirement_date' => $birthDate->copy()->addYears(65)->toDateString(),
                'current_age' => (int) $birthDate->diffInYears($refDate),
                'status' => (string) $emp->Status,
                'designation' => (string) ($emp->Designation ?? ''),
                'office' => (string) ($emp->Office ?? ''),
            ];
        });
    }

    private function getSeniorEmployees(Carbon $refDate, int $limit = self::LIST_LIMIT): array
    {
        $maxBirth = $refDate->copy()->subYears(65)->toDateString();

        $paginator = ActiveEmployee::query()
            ->toBase()
            ->whereNotNull('BirthDate')
            ->where('BirthDate', '<=', $maxBirth)
            ->orderBy('BirthDate', 'asc')
            ->orderBy('ControlNo', 'asc')
            ->cursorPaginate($limit, [...self::EMPLOYEE_LIST_COLUMNS, 'BirthDate'], 'seniors_cursor');

        return $this->formatCursorPage($paginator, function (object $emp) use ($refDate): array {
            $birthDate = Carbon::parse((string) $emp->BirthDate);

            return [
                'control_no' => (string) $emp->ControlNo,
                'name' => $this->formatEmployeeName($emp),
                'birth_date' => $birthDate->toDateString(),
                'age' => (int) $birthDate->diffInYears($refDate),
                'status' => (string) $emp->Status,
                'designation' => (string) ($emp->Designation ?? ''),
                'office' => (string) ($emp->Office ?? ''),
            ];
        });
    }

    private function getDailyWorkforce(Carbon $asOfDate)
    {
        $totalActive = ActiveEmployee::totalActiveEmployeeCount();

        $toEmployeeKey = static function (?string $controlNo): string {
            $raw = trim((string) ($controlNo ?? ''));
            if ($raw === '') {
                return '';
            }

            $unpadded = ltrim($raw, '0');

            return $unpadded !== '' ? $unpadded : '0';
        };

        $onLeaveKeys = [];
        $presentKeys = [];
        try {
            $todayDtrs = DailyTimeRecord::query()
                ->where('record_date', $asOfDate)
                ->get(['employee_control_no', 'status', 'am_arrival', 'am_departure', 'pm_arrival', 'pm_departure']);


            foreach ($todayDtrs as $dtr) {
                $key = $toEmployeeKey($dtr->employee_control_no);
                if ($key === '') {
                    continue;
                }

                $hasPunches = $dtr->am_arrival !== null
                    || $dtr->am_departure !== null
                    || $dtr->pm_arrival !== null
                    || $dtr->pm_departure !== null;

                if ($hasPunches || in_array($dtr->status, DailyTimeRecordType::getPresentStatuses(), true)) {
                    $presentKeys[$key] = true;
                } elseif (in_array($dtr->status, DailyTimeRecordType::getLeaveStatuses(), true)) {
                    $onLeaveKeys[$key] = true;
                }
            }

            $rawTodayLogs = AttendanceRawLog::query()
                ->active()
                ->whereDate('punch_time', $asOfDate)
                ->get(['employee_control_no', 'biometric_pin']);

            foreach ($rawTodayLogs as $rawLog) {
                $key = $toEmployeeKey($rawLog->employee_control_no ?: $rawLog->biometric_pin);
                if ($key !== '') {
                    $presentKeys[$key] = true;
                }
            }
        } catch (\Throwable) {
            // Keep approved leave snapshot if BIO_DB is unavailable
        }

        $presentCount = count($presentKeys);
        $onLeaveOnlyKeys = array_diff_key($onLeaveKeys, $presentKeys);
        $onLeaveCount = min(count($onLeaveOnlyKeys), max($totalActive - $presentCount, 0));
        $absentCount = max($totalActive - $presentCount - $onLeaveCount, 0);

        return [
            'date' => $asOfDate,
            // 'total_active' => $totalActive,
            'present_count' => $presentCount,
            'absent_count' => $absentCount,
            'on_leave_count' => $onLeaveCount,
            'present_percentage' => $totalActive > 0 ? round(($presentCount / $totalActive) * 100, 2) : 0.0,
            'absent_percentage' => $totalActive > 0 ? round(($absentCount / $totalActive) * 100, 2) : 0.0,
            'on_leave_percentage' => $totalActive > 0 ? round(($onLeaveCount / $totalActive) * 100, 2) : 0.0,
        ];
    }

    private function formatCursorPage(CursorPaginator $paginator, callable $mapper): array
    {
        $payload = $paginator->toArray();
        $payload['data'] = $paginator->getCollection()->map($mapper)->values()->all();

        return $payload;
    }

    private function formatEmployeeName(object $emp): string
    {
        return (string) ($emp->Name1 ?: ($emp->Name3 ?: trim("{$emp->Surname}, {$emp->Firstname}")));
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $str = (string) $value;

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $str) === 1) {
            return substr($str, 0, 10);
        }

        return Carbon::parse($str)->toDateString();
    }
}
