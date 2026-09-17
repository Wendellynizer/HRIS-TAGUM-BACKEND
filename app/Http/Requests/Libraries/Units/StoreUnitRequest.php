<?php

namespace App\Http\Requests\Libraries\Units;

use App\Models\Division;
use App\Models\Office;
use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'office_code' => ['required', 'string', 'max:255', Rule::exists(Office::class, 'Codes')],
            'division_code' => ['required', 'string', 'max:255', Rule::exists(Division::class, 'Codes')],
            'section_code' => ['required', 'string', 'max:255', Rule::exists(Section::class, 'Codes')],
            'description' => ['required', 'string', 'max:255'],
            'abbr' => ['nullable', 'string', 'max:255'],
        ];
    }
}
