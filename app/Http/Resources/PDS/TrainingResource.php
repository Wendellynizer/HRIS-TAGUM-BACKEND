<?php

namespace App\Http\Resources\PDS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrainingResource extends JsonResource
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
            'training_name' => $this->Training,
            'dates' => $this->Dates,
            'num_hours' => $this->NumHours,
            'conductor' => $this->Conductor,
            'date_from' => $this->DateFrom,
            'date_to' => $this->DateTo,
            'type' => $this->type,
        ];
    }
}
