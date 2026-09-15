<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserAccessRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*.key' => ['required', 'string', 'max:100', 'exists:prod_db.libAccess,mkey'],
            'permissions.*.view' => ['required', 'boolean'],
            'permissions.*.add' => ['required', 'boolean'],
            'permissions.*.edit' => ['required', 'boolean'],
            'permissions.*.delete' => ['required', 'boolean'],
            'permissions.*.print' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'permissions.required' => 'Permissions is required',
            'permissions.array' => 'Permissions must be an array',
            'permissions.min' => 'Permissions must have at least one item',
            'permissions.*.key.required' => 'key is required',
            'permissions.*.key.string' => 'key must be a string',
            'permissions.*.key.max' => 'key must be at most 100 characters',
            'permissions.*.view.required' => 'view is required',
            'permissions.*.view.boolean' => 'view must be a boolean',
            'permissions.*.add.required' => 'add is required',
            'permissions.*.add.boolean' => 'add must be a boolean',
            'permissions.*.edit.required' => 'edit is required',
            'permissions.*.edit.boolean' => 'edit must be a boolean',
            'permissions.*.delete.required' => 'delete is required',
            'permissions.*.delete.boolean' => 'delete must be a boolean',
            'permissions.*.print.required' => 'print is required',
            'permissions.*.print.boolean' => 'print must be a boolean',
        ];
    }
}
