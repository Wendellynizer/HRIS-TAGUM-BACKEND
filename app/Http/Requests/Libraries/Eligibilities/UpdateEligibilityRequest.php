<?php

namespace App\Http\Requests\Libraries\Eligibilities;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEligibilityRequest extends FormRequest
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
