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
            'draft_id' => [
                'nullable',
                'integer',
                Rule::exists(Draft::class, 'id')->where('module', DraftModule::Appointments->value),
            ],
            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'office' => ['required', 'string'],
            'division' => ['required', 'string'],
            'section' => ['required', 'string'],
            'charge' => [
                'nullable',
                'string',
                Rule::prohibitedIf($this->input('status') === PlantCodeType::Casual->value),
            ],
            'fund' => [
                'required',
                'string',
                Rule::exists(Fund::class, 'Descriptions'),
            ],
            'head' => ['nullable', 'string'],
            'hrm' => ['required', 'string'],
            'mayor' => ['required', 'string'],
            'date_prepared' => ['required', 'date', 'before_or_equal:date_issued'],
            'date_issued' => ['required', 'date'],

            'appointments' => ['required', 'array', 'min:1'],
            'appointments.*.control_no' => ['required', 'string'],
            'appointments.*.designation' => ['required', 'string'],
            'appointments.*.salary_grade' => ['required', 'string'],
            'appointments.*.step' => ['required', 'string'],
            'appointments.*.rate_day' => ['required', 'string'],
            'appointments.*.rate_monthly' => ['required', 'string'],
            'appointments.*.rate_yearly' => ['required', 'string'],
            'appointments.*.appointment_period.from' => ['required', 'date'],
            'appointments.*.appointment_period.to' => ['required', 'date'],
            'appointments.*.separation_date' => ['required', 'date'],
            'appointments.*.separation_cause' => ['required', 'string'],
        ];
    }
}
