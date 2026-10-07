<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
        $photoRules = $this->hasFile('profile_pic')
            ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
            : ['string', 'max:2048'];

        return [
            'control_no' => ['required', 'string', 'max:20', Rule::unique('tblHrisUser', 'control_no')],
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tblHrisUser', 'username'),
            ],
            'profile_pic' => ['nullable', ...$photoRules],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.uncompromised' => 'Password is too common. Please choose a different password.',
            'control_no.unique' => 'Employee already have an account.',
        ];
    }
}
