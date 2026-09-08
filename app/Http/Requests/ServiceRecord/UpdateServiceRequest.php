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
            'from_date' => ['sometimes', 'required', 'date'],
            'to_date' => ['sometimes', 'required', 'date', 'after_or_equal:from_date'],
            'designation_code' => ['sometimes', 'required', 'string', 'max:50'],
            'designation' => ['sometimes', 'required', 'string', 'max:255'],
            'status_code' => ['sometimes', 'required', 'string', 'max:50'],
            'status' => ['sometimes', 'required', 'string', 'max:100'],
            'office_code' => ['sometimes', 'required', 'string', 'max:50'],
            'office' => ['sometimes', 'required', 'string', 'max:255'],
            'branch_code' => ['sometimes', 'required', 'string', 'max:50'],
            'branch' => ['sometimes', 'required', 'string', 'max:100'],
            'lv_remarks' => ['sometimes', 'nullable', 'string', 'max:255'],
            'rate_day' => ['sometimes', 'required', 'decimal:0,2'],
            'rate_month' => ['sometimes', 'required', 'decimal:0,2'],
            'rate_year' => ['sometimes', 'required', 'decimal:0,2'],
            'separation_date' => ['sometimes', 'nullable', 'date'],
            'separation_cause' => ['sometimes', 'nullable', 'string', 'max:255'],
            'app_code' => ['sometimes', 'required', 'integer'],
            'division_code' => ['sometimes', 'required', 'string', 'max:50'],
            'division' => ['sometimes', 'required', 'string', 'max:255'],
            'section_code' => ['sometimes', 'required', 'string', 'max:50'],
            'section' => ['sometimes', 'required', 'string', 'max:255'],
            'plant_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'renew' => ['sometimes', 'nullable', 'string', 'max:50'],
            'grade' => ['sometimes', 'required', 'string', 'max:50'],
            'step' => ['sometimes', 'required', 'string', 'max:50'],
            'charges' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $validKeys = array_keys(ServiceFieldMap::SERVICE_MAP);
            if (empty(array_intersect(array_keys($this->all()), $validKeys))) {
                $validator->errors()->add('fields', 'At least one field must be provided for update.');
            }
        });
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
