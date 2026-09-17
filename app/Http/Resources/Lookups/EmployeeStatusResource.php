<?php

namespace App\Http\Resources\Lookups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeStatusResource extends JsonResource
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
            'description' => $this->Descriptions,
            'designations' => DesignationResource::collection($this->whenLoaded('designations')),
        ];
    }
}
