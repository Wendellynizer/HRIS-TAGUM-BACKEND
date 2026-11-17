<?php

namespace App\Http\Resources\Appointment;

use Illuminate\Http\Resources\Json\JsonResource;

abstract class BasePlantCodeResource extends JsonResource
{
    protected function baseData(): array
    {
        return [
            'id' => $this->PMID,
            'plant_code' => $this->PlantCode,
            'office' => $this->Office,
            'division' => $this->Divisions,
            'section' => $this->Sections,
            'funds' => $this->Funds,
            'department_head' => $this->Head1,
            'hrm' => $this->HRM,
            'mayor' => $this->Mayor,
            'date_issued' => $this->DateIssued,
            'date_issued2' => $this->DateIssued2,
            'date_prepared' => $this->DatePrepared,
            'heading' => $this->Heading,
            'remarks' => $this->Remarks,
        ];
    }
}
