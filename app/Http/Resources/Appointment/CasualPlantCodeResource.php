<?php

namespace App\Http\Resources\Appointment;

use Illuminate\Http\Request;

class CasualPlantCodeResource extends BasePlantCodeResource
{
    public function toArray(Request $request): array
    {
        return array_merge($this->baseData(), [
            'services' => $this->services
                ->sortBy(fn($service) => "{$service->Surname}, {$service->Firstname}")
                ->values()
                ->map(fn($service) => [
                    'id' => $service->PMID,
                    'control_no' => $service->ControlNo,
                    'fullname1' => "{$service->Surname}, {$service->Firstname} {$service->Middlename}",
                    'designation' => $service->Designation,

                    'lastname' => $service->Surname,
                    'firstname' => $service->Firstname,
                    'middlename' => $service->Middlename,
                    'salary_grade' => $service->Grades,
                    'daily_wage' => $service->RateDay,
                    'period_from' => $service->FromDate?->format('d F Y'),
                    'period_to' => $service->ToDate?->format('d F Y'),
                    'period_from_raw' => $service->FromDate?->format('Y-m-d'),
                    'period_to_raw' => $service->ToDate?->format('Y-m-d'),
                    'nature_of_appointment' => $service->Renew, //! NOT FINAL
                ]),
        ]);
    }
}
