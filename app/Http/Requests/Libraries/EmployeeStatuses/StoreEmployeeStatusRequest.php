<?php

namespace App\Http\Requests\Libraries\EmployeeStatuses;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
        ];
    }
}
