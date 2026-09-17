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
        return [
            'salary_grade' => ['nullable', 'string', 'max:255'],
            'step1' => ['nullable', 'numeric', 'min:0'],
            'step2' => ['nullable', 'numeric', 'min:0'],
            'step3' => ['nullable', 'numeric', 'min:0'],
            'step4' => ['nullable', 'numeric', 'min:0'],
            'step5' => ['nullable', 'numeric', 'min:0'],
            'step6' => ['nullable', 'numeric', 'min:0'],
            'step7' => ['nullable', 'numeric', 'min:0'],
            'step8' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
