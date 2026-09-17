<?php

namespace App\Http\Requests\Libraries\Units;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'abbr' => ['nullable', 'string', 'max:255'],
        ];
    }
}
