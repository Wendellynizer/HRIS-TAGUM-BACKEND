<?php

namespace App\Services\Drafts\Payloads;

use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Interfaces\Drafts\DraftModulePayloadInterface;
use Illuminate\Validation\Rule;

class RenewalDraftPayload implements DraftModulePayloadInterface
{
    public function module(): DraftModule
    {
        return DraftModule::Renewal;
    }

    public function payloadRules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(PlantCodeType::class)],
            'charge' => ['nullable', 'string'],
            'fund_code' => ['nullable', 'string'],
            'head' => ['nullable', 'string'],
            'hrm' => ['nullable', 'string'],

            'office_code' => ['nullable', 'string'],
            'division_code' => ['nullable', 'string'],
            'section_code' => ['nullable', 'string'],

            'date_prepared' => ['nullable', 'date'],
            'date_issued' => ['nullable', 'date'],
            'appointment_from' => ['nullable', 'date'],
            'appointment_to' => ['nullable', 'date'],
            'new_appointment_from' => ['nullable', 'date'],
            'new_appointment_to' => ['nullable', 'date'],

            'control_no' => ['nullable', 'array'],
            'control_no.*' => ['nullable', 'string'],
            'employees' => ['nullable', 'array'],
            'employees.*' => ['array'],
            'employees.*.control_no' => ['nullable', 'string'],
            'employees.*.fullname' => ['nullable', 'string'],
        ];
    }
}
