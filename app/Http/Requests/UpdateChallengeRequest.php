<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $challenge = $this->route('challenge');
        $challengeId = is_object($challenge) ? $challenge->getKey() : $challenge;

        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'alpha_dash', Rule::unique('challenges', 'slug')->ignore($challengeId)],
            'category' => ['required', 'string', 'max:100'],
            'difficulty' => ['required', 'in:beginner,intermediate,advanced'],
            'description' => ['required', 'string', 'max:5000'],
            'learning_objectives' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['required', 'string', 'max:10000'],
            'educational_explanation' => ['nullable', 'string', 'max:10000'],
            'defensive_explanation' => ['nullable', 'string', 'max:10000'],
            'remediation_guidance' => ['nullable', 'string', 'max:10000'],
            'points' => ['required', 'integer', 'min:1', 'max:1000'],
            'flag' => ['nullable', 'string', 'min:4', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
