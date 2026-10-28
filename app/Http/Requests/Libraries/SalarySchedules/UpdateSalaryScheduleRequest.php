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
            'step1' => $currencyRule,
            'step2' => $currencyRule,
            'step3' => $currencyRule,
            'step4' => $currencyRule,
            'step5' => $currencyRule,
            'step6' => $currencyRule,
            'step7' => $currencyRule,
            'step8' => $currencyRule,
        ];
    }

    public function messages(): array
    {
        return [
            'step*.required' => 'All 8 steps are required.',
            'step*.numeric' => 'Step salary must be a valid number.',
            'step*.min' => 'Step salary cannot be negative.',
            'step*.regex' => 'Step salary must have at most 2 decimal places.',
        ];
    }
}
