<?php

namespace App\Http\Requests\Libraries\SalarySchedules;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalaryScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('issuanceReference') && ! $this->has('issuance_reference')) {
            $merge['issuance_reference'] = $this->input('issuanceReference');
        }

        if ($this->has('effectivityDate') && ! $this->has('effectivity_date')) {
            $merge['effectivity_date'] = $this->input('effectivityDate');
        }

        if ($this->has('employeeStatus') && ! $this->has('employee_status')) {
            $merge['employee_status'] = $this->input('employeeStatus');
        }

        if ($this->has('salarySchedules') && ! $this->has('salary_schedules')) {
            $merge['salary_schedules'] = $this->input('salarySchedules');
        }

        if (! empty($merge)) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'issuance_reference' => ['nullable', 'string'],
            'tranche' => ['required', 'integer', 'min:1', 'max:32767'],
            'effectivity_date' => ['required', 'date'],
            'employee_status' => ['required', 'string', 'max:255'],
            'salary_schedules' => ['required', 'array', 'min:1'],
            'salary_schedules.*.salary_grade' => ['required', 'string', 'distinct', 'max:255'],
            'salary_schedules.*.step1' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step2' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step3' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step4' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step5' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step6' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step7' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salary_schedules.*.step8' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }
}
