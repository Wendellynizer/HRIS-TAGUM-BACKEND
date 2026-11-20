<?php

namespace App\Http\Requests\Appointment;

use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Models\Draft;
use App\Models\Fund;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 'draft_id' => [
            //     'nullable',
            //     'integer',
            //     Rule::exists(Draft::class, 'id')->where('module', DraftModule::Appointments->value),
            // ],
            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'office_code' => ['required', 'string'],
            'division_code' => ['required', 'string'],
            'section_code' => ['required', 'string'],
            'nature_of_appointment' => [
                Rule::requiredIf($this->input('status') !== PlantCodeType::Contractual->value),
                'nullable',
                'string',
            ],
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

            'appointments' => ['required', 'array', 'min:1'],
            'appointments.*.control_no' => ['required', 'string', 'distinct'],
            'appointments.*.designation' => ['required', 'string'],
            'appointments.*.salary_grade' => ['required', 'string'],
            'appointments.*.step' => ['required', 'string'],
            'appointments.*.rate_day' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.rate_monthly' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.rate_yearly' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'appointments.*.appointment_period.from' => ['required', 'date'],
            'appointments.*.appointment_period.to' => ['required', 'date', 'after_or_equal:appointments.*.appointment_period.from'],
            'appointments.*.separation_date' => ['required', 'date'],
            'appointments.*.separation_cause' => ['required', 'string'],
        ];
    }
}
