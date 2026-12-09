<?php

namespace App\Http\Resources\PDS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PWDResource extends JsonResource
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
            'chronic' => $this->chronic,
            'psychosocial' => $this->Psychosocial,
            'orthopedic' => $this->Orthopedic,
            'communication' => $this->Communication,
            'learning' => $this->Learning,
            'mental' => $this->Mental,
            'visual' => $this->Visual,
        ];
    }
}
