<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $userId = $this->route('user')?->id ?? $this->user()?->id;

        $photoRules = $this->hasFile('profile_pic')
            ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
            : ['string', 'max:2048'];

        return [
            'firstname' => ['sometimes', 'string', 'max:100'],
            'lastname' => ['sometimes', 'string', 'max:100'],
            'username' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('tblHrisUser', 'username')->ignore($userId),
            ],
            'user_position' => ['sometimes', 'string', 'max:255'],
            'profile_pic' => ['sometimes', 'nullable', ...$photoRules],
        ];
    }
}
