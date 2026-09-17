<?php

namespace App\Http\Requests\Libraries\Sections;

use App\Models\Division;
use App\Models\Office;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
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
            'office_code' => ['required', 'string', 'max:255', Rule::exists(Office::class, 'Codes')],
            'division_code' => ['required', 'string', 'max:255', Rule::exists(Division::class, 'Codes')],
            'description' => ['required', 'string', 'max:255'],
            'abbr' => ['nullable', 'string', 'max:255'],
        ];
    }
}
