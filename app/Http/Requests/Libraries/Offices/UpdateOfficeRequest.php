<?php

namespace App\Http\Requests\Libraries\Offices;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOfficeRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:255'],
            'abbr' => ['nullable', 'string', 'max:255'],
            'ncode' => ['nullable', 'string', 'max:255'],
            'active' => ['boolean'],
        ];
    }
}
