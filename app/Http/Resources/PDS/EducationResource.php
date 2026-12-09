<?php

namespace App\Http\Resources\PDS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EducationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->PMID,
            'education' => $this->Education,
            'school' => $this->School,
            'code' => $this->Codes,
            'degree' => $this->Degree,
            'num_units' => $this->NumUnits,
            'year_level' => $this->YearLevel,
            'date_attended' => $this->DateAttend,
            'honors' => $this->Honors,
            'graduated' => $this->Graduated,
            'orders' => $this->Orders,
        ];
    }
}
