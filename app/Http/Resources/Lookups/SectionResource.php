<?php

namespace App\Http\Resources\Lookups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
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
            'office_code' => $this->OffCodes,
            'office_name' => $this->office_name ?? $this->office?->Descriptions,
            'division_code' => $this->DivCodes,
            'division_name' => $this->division_name ?? $this->division?->Descriptions,
            'section_code' => $this->Codes,
            'description' => $this->Descriptions,
            'abbr' => $this->Abbr,
        ];
    }
}
