<?php

namespace App\Http\Resources\Appointment;

use Illuminate\Http\Request;

class HonorariumPlantCodeResource extends BasePlantCodeResource
{
    public function toArray(Request $request): array
    {
        $charge = $this->services->first()?->Charges;

        return array_merge($this->baseData(), [
            'charge' => $charge !== null
                ? trim((string) preg_replace('/^(?:HON|HMO)\s*-\s*/i', '', $charge))
                : null,
            'services' => $this->services
                ->sortBy(fn($service) => "{$service->Surname}, {$service->Firstname}")
                ->values()
                ->map(fn($service) => [
                    'id' => $service->PMID,
                    'control_no' => $service->ControlNo,
                    'fullname1' => "{$service->Surname}, {$service->Firstname} {$service->MIddlename}",
                    'designation' => $service->Designation,

                    'fullname2' => trim("{$service->Surname}, {$service->Firstname} " . ($service->MIddlename ? mb_substr((string) $service->MIddlename, 0, 1) . '.' : '')),
                    'renew' => $service->Renew,
                    'rate_per_month' => $service->RateMon,
                    'period_from' => $service->FromDate?->format('M. d, Y'),
                    'period_to' => $service->ToDate?->format('M. d, Y'),
                    'period_from_raw' => $service->FromDate?->format('Y-m-d'),
                    'period_to_raw' => $service->ToDate?->format('Y-m-d'),
                ]),
        ]);
    }
}
