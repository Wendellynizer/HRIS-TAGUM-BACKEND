<?php

namespace App\Http\Resources\Appointment;

use App\Models\SignatoryBudget;
use Illuminate\Http\Request;

class ContractualPlantCodeResource extends BasePlantCodeResource
{
    public function toArray(Request $request): array
    {
        $budgetOfficer = self::cityBudgetOfficer();

        return array_merge($this->baseData(), [
            'city_budget_officer' => $budgetOfficer?->FName,
            'charge' => $this->services->first()?->Charges,
            'services' => $this->services
                ->sortBy(fn($service) => "{$service->Surname}, {$service->Firstname}")
                ->values()
                ->map(fn($service) => [
                    'id' => $service->PMID,
                    'control_no' => $service->ControlNo,
                    'fullname1' => "{$service->Surname}, {$service->Firstname} {$service->MIddlename}",
                    'designation' => $service->Designation,

                    'fullname2' => trim("{$service->Surname}, {$service->Firstname} " . ($service->MIddlename ? mb_substr((string) $service->MIddlename, 0, 1) . '.' : '')),
                    'rate_per_day' => $service->RateDay,
                    'period_from' => $service->FromDate?->format('M. d, Y'),
                    'period_to' => $service->ToDate?->format('M. d, Y'),
                    'period_from_raw' => $service->FromDate?->format('Y-m-d'),
                    'period_to_raw' => $service->ToDate?->format('Y-m-d'),
                ]),
        ]);
    }

    private static function cityBudgetOfficer(): ?SignatoryBudget
    {
        return once(fn() => SignatoryBudget::query()->first(['FName', 'Position']));
    }
}
