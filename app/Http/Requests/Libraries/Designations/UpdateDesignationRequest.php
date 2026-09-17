<?php

namespace App\Http\Requests\Libraries\Designations;

use App\Models\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:255', Rule::exists(EmployeeStatus::class, 'Descriptions')],
            'grade' => ['nullable', 'string', 'max:255'],
        ];
    }
}
