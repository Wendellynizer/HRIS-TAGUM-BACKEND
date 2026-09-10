<?php

namespace App\Services;

use App\Models\PersonalInfo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EmployeeProfileService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getEmployeeProfileDetails(PersonalInfo $employee)
    {
        $data = $employee->load([
            'personalInfoAdditional:ID,ControlNo,FatherFirstname,FatherMiddlename,MotherFirstname,MotherMiddlename,Rhouse,Rstreet,Rsubdivision,Rbarangay,Rcity,Rprovince',
            'educations:PMID,ControlNo,Education,School,Degree,Graduated',
            'civilServices:PMID,ControlNo,CivilServe',
            'trainings:PMID,ControlNo,Training,Dates,DateFrom,DateTo',
            'services:PMID,ControlNo,FromDate,ToDate,Designation,Status,Office,RateDay,RateMon,RateYear,SepDate',
            'remarks',
        ]);

        return $data;
    }

    public function getServiceRecordSummary(Collection $serviceRecords): array
    {
        if ($serviceRecords->isEmpty()) {
            return [
                'working_status' => null,
                'position' => null,
                'office' => null,
                'appointment_status' => null,
                'rate_daily' => null,
                'rate_monthly' => null,
                'rate_yearly' => null,
                'assumption_date' => null,
                'separation_date' => null,
                'length_of_service' => 'NO SERVICE RECORD FOUND',
            ];
        }

        $earliestRecord = $serviceRecords->sortBy('FromDate')->first();
        $latestRecord = $serviceRecords->sortByDesc('ToDate')->first();

        $isActive = ! $latestRecord->SepDate
            && now()->betweenIncluded($latestRecord->FromDate, $latestRecord->ToDate);

        $assumptionDate = $earliestRecord->FromDate?->format('Y-m-d');
        $separationDate = $latestRecord->SepDate?->format('Y-m-d');
        // $latestEndDate = $separationDate ?? $latestRecord->ToDate?->format('Y-m-d');

        return [
            'working_status' => $isActive ? 'Active' : 'Inactive',
            'position' => $latestRecord->Designation,
            'office' => $latestRecord->Office,
            'appointment_status' => $latestRecord->Status,
            'rate_daily' => $latestRecord->RateDay,
            'rate_monthly' => $latestRecord->RateMon,
            'rate_yearly' => $latestRecord->RateYear,
            'assumption_date' => $assumptionDate,
            'separation_date' => $separationDate,
            'length_of_service' => $this->generateLengthOfService($assumptionDate, now()),
        ];
    }

    public function getGovernmentRecordSummary(Collection $serviceRecords): array
    {
        $filtered = $serviceRecords->reject(function ($record) {
            $status = strtoupper(trim((string) $record->Status));

            return in_array($status, ['JOB ORDER', 'HONORARIUM'], true);
        });

        if ($filtered->isEmpty()) {
            return [
                'assumption_date' => null,
                'length_of_service' => 'NO GOVERNMENT SERVICE RECORD FOUND',
            ];
        }

        $earliestRecord = $filtered->sortBy('FromDate')->first();
        $latestRecord = $filtered->sortByDesc('ToDate')->first();

        $assumptionDate = $earliestRecord->FromDate?->format('Y-m-d');
        $separationDate = $latestRecord->SepDate?->format('Y-m-d');
        $latestEndDate = $separationDate ?? $latestRecord->ToDate?->format('Y-m-d');

        return [
            'assumption_date' => $assumptionDate,
            'length_of_service' => $this->generateLengthOfService($assumptionDate, $latestEndDate),
        ];
    }

    /**
     * Generates the length of service based on the start and end dates.
     */
    private function generateLengthOfService(?string $startDate, ?string $endDate): ?string
    {
        if (! $startDate || ! $endDate) {
            return null;
        }

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        if ($start > $end) {
            return '0 DAY(S)';
        }

        $diff = $start->diff($end);

        $years = $diff->y === 1 ? '1 YEAR' : "{$diff->y} YEAR(S)";
        $months = $diff->m === 1 ? '1 MONTH' : "{$diff->m} MONTH(S)";
        $days = $diff->d === 1 ? '1 DAY' : "{$diff->d} DAY(S)";

        return "{$years}, {$months}, AND {$days}";
    }
}
