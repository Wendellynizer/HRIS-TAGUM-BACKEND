<?php

namespace App\Http\Resources\Lookups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfficeResource extends JsonResource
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
            'office_code' => $this->Codes,
            'description' => $this->Descriptions,
            'abbr' => $this->Abbr,
            'ncode' => $this->NCode,
            'active' => $this->Active,
            'divisions' => $this->whenLoaded('divisions', fn () => $this->divisions->map(fn ($division) => [
                'id' => $division->PMID,
                'division_code' => $division->Codes,
                'description' => $division->Descriptions,
                'abbr' => $division->Abbr,
            ])),

        ];
    }
}
