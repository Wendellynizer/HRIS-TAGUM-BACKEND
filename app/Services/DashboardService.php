<?php

namespace App\Services;

use App\Models\ActiveEmployee;
use App\Models\Announcement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    /**
     * Fetch complete dashboard statistics and lists.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(?string $asOfDate = null): array
    {
        $refDate = $asOfDate ? Carbon::parse($asOfDate) : Carbon::today();

        $statusData = $this->getStatusCounts();
        $genderData = $this->getGenderCounts($statusData['total_active']);
        $contractData = $this->getContractMonitoring($refDate);
        $approachingRetirement = $this->getApproachingRetirement($refDate);
        $seniorEmployees = $this->getSeniorEmployees($refDate);
        $announcements = $this->getRecentAnnouncements(5);

        return [
            'as_of_date' => $refDate->toDateString(),
            'total_active_employees' => $statusData['total_active'],
            'total_active_elective' => $statusData['elective'],
            'total_active_appointed' => $statusData['appointed'],
            'total_active_coterminous' => $statusData['coterminous'],
            'total_active_permanent' => $statusData['permanent'],
            'total_active_casual' => $statusData['casual'],
            'total_active_job_order' => $statusData['job_order'],
            'total_active_honorarium' => $statusData['honorarium'],
            // 'active_counts_by_type' => $statusData['active_counts_by_type'],
            'gender_counts' => $genderData,
            'contract_monitoring' => $contractData['summary'],
            'contracts_ending_soon' => $contractData['ending_soon'],
            'approaching_retirement' => $approachingRetirement,
            'senior_employees' => $seniorEmployees,
            'announcements' => $announcements,
        ];
    }

    /**
     * Compute active employee totals grouped by employment status.
     *
     * @return array{
     *     total_active: int,
     *     elective: int,
     *     appointed: int,
     *     coterminous: int,
     *     permanent: int,
     *     casual: int,
     *     job_order: int,
     *     honorarium: int,
     *     active_counts_by_type: array<string, int>
     * }
     */
    private function getStatusCounts(): array
    {
        $statusCounts = ActiveEmployee::query()
            ->selectRaw('UPPER(TRIM(Status)) as status, count(*) as total')
            ->groupByRaw('UPPER(TRIM(Status))')
            ->pluck('total', 'status')
            ->map(fn($val) => (int) $val)
            ->toArray();

        $totalActive = ActiveEmployee::query()->count();

        $coTerminousCount = 0;
        foreach ($statusCounts as $status => $count) {
            if (in_array($status, ['CO-TERMINOUS', 'COTERMINOUS', 'CO-TERMINUS', 'CO TERMINOUS'], true)) {
                $coTerminousCount += $count;
            }
        }

        $permanentCount = ($statusCounts['PERMANENT'] ?? 0) + ($statusCounts['REGULAR'] ?? 0);
        $casualCount = $statusCounts['CASUAL'] ?? 0;
        $jobOrderCount = $statusCounts['JOB ORDER'] ?? 0;
        $electiveCount = $statusCounts['ELECTIVE'] ?? 0;
        $appointedCount = $statusCounts['APPOINTED'] ?? 0;
        $honorariumCount = $statusCounts['HONORARIUM'] ?? 0;

        // $activeCountsByType = [
        //     'elective' => $electiveCount,
        //     'appointed' => $appointedCount,
        //     'coterminous' => $coTerminousCount,
        //     'permanent' => $permanentCount,
        //     'casual' => $casualCount,
        //     'job_order' => $jobOrderCount,
        //     'honorarium' => $honorariumCount,
        // ] + $statusCounts;

        return [
            'total_active' => $totalActive,
            'elective' => $electiveCount,
            'appointed' => $appointedCount,
            'coterminous' => $coTerminousCount,
            'permanent' => $permanentCount,
            'casual' => $casualCount,
            'job_order' => $jobOrderCount,
            'honorarium' => $honorariumCount,
            // 'active_counts_by_type' => $activeCountsByType,
        ];
    }

    /**
     * Compute gender distribution among active employees.
     *
     * @return array{male: int, female: int, unspecified: int}
     */
    private function getGenderCounts(int $totalActive): array
    {
        $genderCounts = ActiveEmployee::query()
            ->selectRaw('UPPER(TRIM(Sex)) as sex, count(*) as total')
            ->groupByRaw('UPPER(TRIM(Sex))')
            ->pluck('total', 'sex')
            ->map(fn($val) => (int) $val)
            ->toArray();

        $maleCount = $genderCounts['MALE'] ?? 0;
        $femaleCount = $genderCounts['FEMALE'] ?? 0;
        $unspecifiedCount = max(0, $totalActive - ($maleCount + $femaleCount));

        return [
            'male' => $maleCount,
            'female' => $femaleCount,
            'unspecified' => $unspecifiedCount,
        ];
    }

    /**
     * Fetch recent announcements up to the specified limit.
     *
     * @return Collection<int, Announcement>
     */
    private function getRecentAnnouncements(int $limit = 5): Collection
    {
        return Announcement::query()
            ->select([
                'ID as id',
                'Announcement as announcement',
                'img',
            ])
            ->latest('ID')
            ->limit($limit)
            ->get();
    }

    /**
     * Fetch contract monitoring counts and contracts ending within 2 months.
     *
     * @return array{
     *     summary: array{casual: int, job_order: int, total: int},
     *     ending_soon: array<int, array<string, mixed>>
     * }
     */
    private function getContractMonitoring(Carbon $refDate): array
    {
        $startDate = $refDate->toDateString();
        $endDate = $refDate->copy()->addMonths(2)->endOfDay()->toDateString();

        $employees = ActiveEmployee::query()
            ->whereNotNull('ToDate')
            ->whereBetween('ToDate', [$startDate, $endDate])
            ->orderBy('ToDate', 'asc')
            ->get();

        $casualCount = $employees
            ->filter(fn($emp) => strtoupper(trim((string) $emp->Status)) === 'CASUAL')
            ->count();

        $jobOrderCount = $employees
            ->filter(fn($emp) => strtoupper(trim((string) $emp->Status)) === 'JOB ORDER')
            ->count();

        $endingSoon = $employees->map(function (ActiveEmployee $emp) {
            $toDate = $emp->ToDate ? Carbon::parse($emp->ToDate)->toDateString() : null;
            $fromDate = $emp->FromDate ? Carbon::parse($emp->FromDate)->toDateString() : null;

            return [
                'control_no' => (string) $emp->ControlNo,
                'name' => $this->formatEmployeeName($emp),
                'status' => (string) $emp->Status,
                'designation' => (string) ($emp->Designation ?? ''),
                'office' => (string) ($emp->Office ?? ''),
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ];
        })->values()->all();

        return [
            'summary' => [
                'casual' => $casualCount,
                'job_order' => $jobOrderCount,
                'total' => $casualCount + $jobOrderCount,
            ],
            'ending_soon' => $endingSoon,
        ];
    }

    /**
     * Fetch active employees turning 65 within 6 months.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getApproachingRetirement(Carbon $refDate): array
    {
        $minBirth = $refDate->copy()->subYears(65)->toDateString();
        $maxBirth = $refDate->copy()->subYears(65)->addMonths(6)->toDateString();

        $employees = ActiveEmployee::query()
            ->whereNotNull('BirthDate')
            ->whereBetween('BirthDate', [$minBirth, $maxBirth])
            ->orderBy('BirthDate', 'asc')
            ->get();

        return $employees->map(function (ActiveEmployee $emp) use ($refDate) {
            $birthDate = Carbon::parse($emp->BirthDate);
            $retirementDate = $birthDate->copy()->addYears(65);
            $currentAge = $birthDate->diffInYears($refDate);

            return [
                'control_no' => (string) $emp->ControlNo,
                'name' => $this->formatEmployeeName($emp),
                'birth_date' => $birthDate->toDateString(),
                'retirement_date' => $retirementDate->toDateString(),
                'current_age' => (int) $currentAge,
                'status' => (string) $emp->Status,
                'designation' => (string) ($emp->Designation ?? ''),
                'office' => (string) ($emp->Office ?? ''),
            ];
        })->values()->all();
    }

    /**
     * Fetch active employees aged 65 and above.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getSeniorEmployees(Carbon $refDate): array
    {
        $maxBirth = $refDate->copy()->subYears(65)->toDateString();

        $records = ActiveEmployee::query()
            ->whereNotNull('BirthDate')
            ->where('BirthDate', '<=', $maxBirth)
            ->orderBy('BirthDate', 'asc')
            ->get();

        return $records->map(function (ActiveEmployee $emp) use ($refDate) {
            $birthDate = Carbon::parse($emp->BirthDate);
            $age = $birthDate->diffInYears($refDate);

            return [
                'control_no' => (string) $emp->ControlNo,
                'name' => $this->formatEmployeeName($emp),
                'birth_date' => $birthDate->toDateString(),
                'age' => (int) $age,
                'status' => (string) $emp->Status,
                'designation' => (string) ($emp->Designation ?? ''),
                'office' => (string) ($emp->Office ?? ''),
            ];
        })->values()->all();
    }

    /**
     * Resolve best display name for an active employee.
     */
    private function formatEmployeeName(ActiveEmployee $emp): string
    {
        return (string) ($emp->Name1 ?: ($emp->Name3 ?: trim("{$emp->Surname}, {$emp->Firstname}")));
    }
}
