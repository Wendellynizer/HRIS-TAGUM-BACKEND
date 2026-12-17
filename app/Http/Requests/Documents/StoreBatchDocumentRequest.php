<?php

namespace App\Http\Requests\Documents;

use App\Constants\Constants;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreBatchDocumentRequest extends FormRequest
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
            'document_category_id' => ['required', 'exists:tblDocumentCategory,id'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => [
                'required',
                'file',
                File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(Constants::MAX_FILE_SIZE_UPLOAD),
            ]
        ];
    }
}
