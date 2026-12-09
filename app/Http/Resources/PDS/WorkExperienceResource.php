<?php

namespace App\Http\Resources\PDS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkExperienceResource extends JsonResource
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
            'date_from' => $this->WFrom,
            'date_to' => ($this->WFrom && $this->WTo && now()->between($this->WFrom, $this->WTo)) ? 'PRESENT' : $this->WTo,
            'position' => $this->WPosition,
            'company' => $this->WCompany,
            'salary' => $this->WSalary,
            'grade' => $this->WGrade,
            'status' => $this->Status,
            'is_government' => $this->WGov,
        ];
    }
}
