<?php

namespace App\Http\Resources\ServiceRecord;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'pmid' => $this->PMID,
            'control_no' => $this->ControlNo,
            'from_date' => $this->FromDate?->format('Y-m-d') ?? $this->FromDate,
            'to_date' => $this->ToDate?->format('Y-m-d') ?? $this->ToDate,
            'designation_code' => $this->DesigCode,
            'designation' => $this->Designation,
            'status_code' => $this->StatCode,
            'status' => $this->Status,
            'office_code' => $this->OffCode,
            'office' => $this->Office,
            'branch_code' => $this->BranCode,
            'branch' => $this->Branch,
            'lv_remarks' => $this->LVRemarks,
            'rate_day' => $this->RateDay,
            'rate_month' => $this->RateMon,
            'rate_year' => $this->RateYear,
            'separation_date' => $this->SepData?->format('Y-m-d') ?? $this->SepData,
            'separation_cause' => $this->SepCause,
            'app_code' => $this->AppCode,
            'division_code' => $this->DivCode,
            'division' => $this->Divisions,
            'section_code' => $this->SecCode,
            'section' => $this->Sections,
            'plant_code' => $this->PlantCode,
            'renew' => $this->Renew,
            'grade' => $this->Grades,
            'step' => $this->Steps,
            'charges' => $this->Charges,
        ];
    }
}
