<?php

namespace App\Http\Requests\Appointment;

use App\Enums\PlantCodeType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isContractual = $this->input('status') === PlantCodeType::Contractual->value;

        return [
            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'plant_code' => ['nullable', 'string'],
            'office_code' => ['required', 'string'],
            'division_code' => ['required', 'string'],
            'section_code' => ['required', 'string'],
            'nature_of_appointment' => ['nullable', 'string'],
            'charge' => [
                'nullable',
                'string',
                Rule::prohibitedIf($this->input('status') === PlantCodeType::Casual->value),
            ],
            'fund_code' => ['required', 'string'],
            'head' => ['nullable', 'string'],
            'hrm' => ['required', 'string'],
            'mayor' => ['required', 'string'],
            'date_prepared' => ['required', 'date', 'before_or_equal:date_issued'],
            'date_issued' => ['required', 'date'],
            'heading' => [
                'nullable',
                'string',
                Rule::prohibitedIf(! $isContractual && $this->filled('heading')),
            ],

            'appointments' => ['required', 'array', 'min:1'],
            'appointments.*.control_no' => ['required', 'string', 'distinct'],
            'appointments.*.designation' => ['required', 'string'],
            'appointments.*.salary_grade' => ['nullable', 'string'],
            'appointments.*.step' => ['nullable', 'string'],
            'appointments.*.rate_day' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.rate_monthly' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.rate_yearly' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.appointment_period.from' => ['required', 'date'],
            'appointments.*.appointment_period.to' => ['required', 'date', 'after_or_equal:appointments.*.appointment_period.from'],
            'appointments.*.separation_date' => ['nullable', 'date'],
            'appointments.*.separation_cause' => ['nullable', 'string'],
            'appointments.*.renew' => ['nullable', 'string', Rule::in(['ORIGINAL', 'RENEWAL'])],
            'appointments.*.prior_pmid' => ['nullable', 'integer'],
        ];
    }
}
