<?php

namespace App\Http\Requests\Libraries\Salaries;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grade' => ['required', 'string', 'max:100'],
            'step' => ['required', 'integer', 'min:1', 'max:99'],
            'rate' => ['required', 'numeric', 'min:0'],
        ];
    }
}
