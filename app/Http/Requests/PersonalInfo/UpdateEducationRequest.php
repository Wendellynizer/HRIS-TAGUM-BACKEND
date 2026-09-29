<?php

namespace App\Http\Requests\PersonalInfo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEducationRequest extends FormRequest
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
            'created.*.education' => ['required', 'string', 'max:255'],
            'created.*.school' => ['required', 'string', 'max:255'],
            'created.*.code' => ['required', 'string', 'max:100'],
            'created.*.degree' => ['required', 'string', 'max:255'],
            'created.*.num_units' => ['nullable', 'numeric'],
            'created.*.year_level' => ['nullable', 'string', 'max:100'],
            'created.*.date_attended' => ['required', 'string', 'max:100'],
            'created.*.honors' => ['nullable', 'string', 'max:255'],
            'created.*.graduated' => ['required', 'string', 'max:50', Rule::in(['YES', 'NO'])],
            'created.*.orders' => ['nullable', 'integer'],

            'updated' => ['sometimes', 'array'],
            'updated.*.pmid' => ['required', 'integer'],
            'updated.*.education' => ['sometimes', 'required', 'string', 'max:255'],
            'updated.*.school' => ['sometimes', 'required', 'string', 'max:255'],
            'updated.*.code' => ['sometimes', 'required', 'string', 'max:100'],
            'updated.*.degree' => ['sometimes', 'required', 'string', 'max:255'],
            'updated.*.num_units' => ['sometimes', 'nullable', 'numeric'],
            'updated.*.year_level' => ['sometimes', 'nullable', 'string', 'max:100'],
            'updated.*.date_attended' => ['sometimes', 'required', 'string', 'max:100'],
            'updated.*.honors' => ['sometimes', 'nullable', 'string', 'max:255'],
            'updated.*.graduated' => ['sometimes', 'required', 'string', 'max:50', Rule::in(['YES', 'NO'])],
            'updated.*.orders' => ['sometimes', 'nullable', 'integer'],

            'deleted' => ['sometimes', 'array'],
            'deleted.*' => ['required', 'integer'],
        ];
    }
}
