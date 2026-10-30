<?php

namespace App\Http\Requests\Libraries\SalarySchedules;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSalaryScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $currencyRule = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];

        return [
            'issuance' => ['required', 'string'],
            'effectivity_date' => ['required', 'date'],
            'salary_schedules' => ['required', 'array', 'min:1'],
            'salary_schedules.*.employee_status' => ['required', 'string'],
            'salary_schedules.*.salary_grade' => ['required', 'string'],
            'salary_schedules.*.step1' => $currencyRule,
            'salary_schedules.*.step2' => $currencyRule,
            'salary_schedules.*.step3' => $currencyRule,
            'salary_schedules.*.step4' => $currencyRule,
            'salary_schedules.*.step5' => $currencyRule,
            'salary_schedules.*.step6' => $currencyRule,
            'salary_schedules.*.step7' => $currencyRule,
            'salary_schedules.*.step8' => $currencyRule,
        ];
    }

    public function messages(): array
    {
        return [
            'salary_schedules.*.step*.required' => 'All 8 steps are required.',
            'salary_schedules.*.step*.numeric' => 'Step salary must be a valid number.',
            'salary_schedules.*.step*.min' => 'Step salary cannot be negative.',
            'salary_schedules.*.step*.regex' => 'Step salary must have at most 2 decimal places.',
        ];
    }
}
