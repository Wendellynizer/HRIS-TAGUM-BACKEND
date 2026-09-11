<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdateUserPasswordRequest extends FormRequest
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
            'old_password' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $targetUser = $this->user();

                    if (! $targetUser) {
                        $fail('User not found.');

                        return;
                    }

                    if (! Hash::check($value, $targetUser->password)) {
                        $fail('The provided old password does not match the current password.');
                    }
                },
            ],
            'new_password' => ['required', 'confirmed', 'max:50', 'different:old_password'],
        ];
    }
}
