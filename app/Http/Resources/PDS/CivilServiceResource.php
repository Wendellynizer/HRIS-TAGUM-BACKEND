<?php

namespace App\Http\Resources\PDS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CivilServiceResource extends JsonResource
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
            'code' => $this->Codes,
            'service' => $this->CivilServe,
            'dates' => $this->Dates,
            'rates' => $this->Rates,
            'place' => $this->Place,
            'license_no' => $this->LNumber,
            'license_date' => $this->LDate,
        ];
    }
}
