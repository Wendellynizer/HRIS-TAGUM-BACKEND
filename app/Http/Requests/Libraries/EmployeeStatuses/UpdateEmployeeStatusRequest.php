<?php

namespace App\Http\Requests\Libraries\EmployeeStatuses;

use App\Models\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique(EmployeeStatus::class, 'Codes')->ignore($this->route('employee_status')),
            ],
        ];
    }
}
