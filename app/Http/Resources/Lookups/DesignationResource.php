<?php

namespace App\Http\Resources\Lookups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignationResource extends JsonResource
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
            'designation_code' => $this->Codes,
            'description' => $this->Descriptions,
            'status' => $this->Status,
            'grade' => $this->Grade,
            'monthly_salary' => $this->when(
                array_key_exists('monthly_salary', $this->resource->getAttributes()),
                fn () => $this->monthly_salary
            ),
        ];
    }
}
