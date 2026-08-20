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
            'from_date' => $this->FromDate,
            'to_date' => $this->ToDate,
            'desig_code' => $this->DesigCode,
            'designation' => $this->Designation,
            'stat_code' => $this->StatCode,
            'status' => $this->Status,
            'off_code' => $this->OffCode,
            'office' => $this->Office,
            'bran_code' => $this->BranCode,
            'branch' => $this->Branch,
            'lv_remarks' => $this->LVRemarks,
            'rate_day' => $this->RateDay,
            'rate_mon' => $this->RateMon,
            'rate_year' => $this->RateYear,
            'sep_date' => $this->SepData,
            'sep_cause' => $this->SepCause,
            'app_code' => $this->AppCode,
            'div_code' => $this->DivCode,
            'divisions' => $this->Divisions,
            'sec_code' => $this->SecCode,
            'sections' => $this->Sections,
            'plant_code' => $this->PlantCode,
            'renew' => $this->Renew,
            'grades' => $this->Grades,
            'steps' => $this->Steps,
            'charges' => $this->Charges,
        ];
    }
}
