<?php

namespace App\Http\Requests\PersonalInfo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChildrenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'created' => ['sometimes', 'array'],
            'created.*.child_name' => ['required', 'string', 'max:150'],
            'created.*.birthdate' => ['required', 'date'],

            'updated' => ['sometimes', 'array'],
            'updated.*.id' => ['required', 'integer'],
            'updated.*.child_name' => ['sometimes', 'string', 'max:150'],
            'updated.*.birthdate' => ['sometimes', 'date'],

            'deleted' => ['sometimes', 'array'],
            'deleted.*' => ['required', 'integer'],
        ];
    }
}
