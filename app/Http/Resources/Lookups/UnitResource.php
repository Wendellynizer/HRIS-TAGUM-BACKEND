<?php

namespace App\Http\Resources\Lookups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitResource extends JsonResource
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
            'division_code' => $this->DivCodes,
            'section_code' => $this->SecCodes,
            'unit_code' => $this->Codes,
            'description' => $this->Descriptions,
            'abbr' => $this->Abbr,
        ];
    }
}
