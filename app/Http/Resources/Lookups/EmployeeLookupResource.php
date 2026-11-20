<?php

namespace App\Http\Resources\Lookups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeLookupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'control_no' => $this->ControlNo,
            'surname' => $this->Surname,
            'firstname' => $this->Firstname,
            'middlename' => $this->Middlename,
            'fullname' => $this->Name3,
            'name1' => $this->Name1,
            'name2' => $this->Name2,
            'name3' => $this->Name3,
            'name4' => $this->Name4,
            'designation' => $this->latestService?->Designation,
        ];
    }
}
