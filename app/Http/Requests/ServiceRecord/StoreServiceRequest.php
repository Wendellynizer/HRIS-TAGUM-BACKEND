<?php

namespace App\Http\Requests\ServiceRecord;

use App\Constants\ServiceFieldMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequest extends FormRequest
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
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date'],
            'desig_code' => ['required', 'string', 'max:50'],
            'designation' => ['required', 'string', 'max:255'],
            'stat_code' => ['required', 'string', 'max:50'],
            'status' => ['required', 'string', 'max:100'],
            'off_code' => ['required', 'string', 'max:50'],
            'office' => ['required', 'string', 'max:255'],
            'bran_code' => ['required', 'string', 'max:50'],
            'branch' => ['required', 'string', 'max:100'],
            'lv_remarks' => ['nullable', 'string', 'max:255'],
            'rate_day' => ['required', 'decimal:0,2'],
            'rate_mon' => ['required', 'decimal:0,2'],
            'rate_year' => ['required', 'decimal:0,2'],
            'sep_date' => ['nullable', 'date'],
            'sep_cause' => ['nullable', 'string', 'max:255'],
            'app_code' => ['required', 'numeric ', 'max:50'],
            'div_code' => ['required', 'string', 'max:50'],
            'divisions' => ['required', 'string', 'max:255'],
            'sec_code' => ['required', 'string', 'max:50'],
            'sections' => ['required', 'string', 'max:255'],
            'plant_code' => ['nullable', 'string', 'max:50'],
            'renew' => ['nullable', 'string', 'max:50'],
            'grades' => ['required', 'string', 'max:50'],
            'steps' => ['required', 'string', 'max:50'],
            'charges' => ['nullable', 'string', 'max:100'],
        ];
    }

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
