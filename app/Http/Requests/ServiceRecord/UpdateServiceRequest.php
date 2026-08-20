<?php

namespace App\Http\Requests\ServiceRecord;

use App\Constants\ServiceFieldMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceRequest extends FormRequest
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
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'desig_code' => ['nullable', 'string', 'max:50'],
            'designation' => ['required', 'string', 'max:255'],
            'stat_code' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:100'],
            'off_code' => ['nullable', 'string', 'max:50'],
            'office' => ['nullable', 'string', 'max:255'],
            'bran_code' => ['nullable', 'string', 'max:50'],
            'branch' => ['nullable', 'string', 'max:100'],
            'lv_remarks' => ['nullable', 'string', 'max:255'],
            'rate_day' => ['nullable', 'string', 'max:50'],
            'rate_mon' => ['nullable', 'string', 'max:50'],
            'rate_year' => ['nullable', 'string', 'max:50'],
            'sep_date' => ['nullable', 'date'],
            'sep_cause' => ['nullable', 'string', 'max:255'],
            'app_code' => ['nullable', 'string', 'max:50'],
            'div_code' => ['nullable', 'string', 'max:50'],
            'divisions' => ['nullable', 'string', 'max:255'],
            'sec_code' => ['nullable', 'string', 'max:50'],
            'sections' => ['nullable', 'string', 'max:255'],
            'plant_code' => ['nullable', 'string', 'max:50'],
            'renew' => ['nullable', 'string', 'max:50'],
            'grades' => ['nullable', 'string', 'max:50'],
            'steps' => ['nullable', 'string', 'max:50'],
            'charges' => ['nullable', 'string', 'max:100'],
        ];
    }

    // maps data from lowercase to correct DB casing
    public function validatedMappedData(): array
    {
        $validatedData = $this->validated();

        $payload = [];
        foreach (ServiceFieldMap::SERVICE_MAP as $reqKey => $dbKey) {
            if (array_key_exists($reqKey, $validatedData)) {
                $payload[$dbKey] = $validatedData[$reqKey];
            }
        }

        return $payload;
    }
}
