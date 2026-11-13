<?php

namespace App\Http\Requests\Draft;

use App\Enums\DraftModule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDraftRequest extends FormRequest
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
            'module' => ['required', Rule::enum(DraftModule::class)],
            'title' => ['nullable', 'string', 'max:255'],
            'payload' => ['required', 'array'],
        ];
    }
}
