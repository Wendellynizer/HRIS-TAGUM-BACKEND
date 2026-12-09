<?php

namespace App\Http\Resources\PDS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NGOResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ID,
            'org_name' => $this->OrgName,
            'date_from' => $this->DateFrom,
            'date_to' => $this->DateTo,
            'no_hours' => $this->NoHours,
            'org_position' => $this->OrgPosition,
        ];
    }
}
