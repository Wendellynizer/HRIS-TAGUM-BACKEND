<?php

namespace App\Http\Requests\Draft;

use App\Enums\DraftModule;
use App\Models\Draft;
use App\Services\Drafts\DraftPayloadResolver;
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
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $draft = $this->route('draft');

        if ($draft instanceof Draft) {
            return $draft->isOwnedBy($user);
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(DraftPayloadResolver $resolver): array
    {
        $rules = [
            'module' => ['required', Rule::enum(DraftModule::class)],
            'title' => ['required', 'string', 'max:255'],
            'payload' => ['present', 'array'],
        ];

        $module = DraftModule::tryFrom((string) $this->input('module'));

        if (! $module) {
            return $rules;
        }

        foreach ($resolver->resolve($module)->payloadRules() as $field => $fieldRules) {
            $rules["payload.{$field}"] = $fieldRules;
        }

        return $rules;
    }
}
