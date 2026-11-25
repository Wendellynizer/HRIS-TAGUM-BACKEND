<?php

namespace App\Services\Drafts\Payloads;

use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Interfaces\Drafts\DraftModulePayloadInterface;
use Illuminate\Validation\Rule;

class AppointmentsDraftPayload implements DraftModulePayloadInterface
{
    public function module(): DraftModule
    {
        return DraftModule::Appointments;
    }

    public function payloadRules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(PlantCodeType::class)],
            'office_code' => ['nullable', 'string'],
            'division_code' => ['nullable', 'string'],
            'section_code' => ['nullable', 'string'],
            'nature_of_appointment' => ['nullable', 'string'],
            'charge' => ['nullable', 'string'],
            'fund_code' => ['nullable', 'string'],
            'head' => ['nullable', 'string'],
            'hrm' => ['nullable', 'string'],
            'mayor' => ['nullable', 'string'],
            'date_prepared' => ['nullable', 'date'],
            'date_issued' => ['nullable', 'date'],

            'appointments' => ['nullable', 'array'],
            'appointments.*' => ['array'],
            'appointments.*.control_no' => ['nullable', 'string'],
            'appointments.*.fullname' => ['nullable', 'string'],
            'appointments.*.designation' => ['nullable', 'string'],
            'appointments.*.salary_grade' => ['nullable', 'string'],
            'appointments.*.step' => ['nullable', 'string'],
            'appointments.*.rate_day' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.rate_monthly' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.rate_yearly' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.appointment_period' => ['nullable', 'array'],
            'appointments.*.appointment_period.from' => ['nullable', 'date'],
            'appointments.*.appointment_period.to' => ['nullable', 'date'],
            'appointments.*.separation_date' => ['nullable', 'date'],
            'appointments.*.separation_cause' => ['nullable', 'string'],
        ];
    }
}
