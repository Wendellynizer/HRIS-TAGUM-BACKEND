<?php

namespace App\Http\Requests\PDS;

use App\Mappers\PersonalInfoMapper;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StorePdsPersonalUpdateRequest extends FormRequest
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
    public function rules(PersonalInfoMapper $mapper): array
    {
        $allowedFields = $mapper->getNormalizedFields();

        return [
            '*' => ['required', 'array'],
            '*.field' => ['required', 'string', Rule::in($allowedFields)],
            '*.label' => ['nullable', 'string', 'max:255'],
            '*.dfrom' => ['nullable', 'string'],
            '*.dto' => ['nullable', 'string'],
            '*.type' => ['required', 'in:Edit,Add,Delete'],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            '*.field.in' => 'The selected :attribute is an unknown or unsupported field.',
        ];
    }
}
