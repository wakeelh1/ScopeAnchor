<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ownership is checked in the controller with the policy.
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:included,dismiss,extra'],
            'title' => ['required_if:decision,extra', 'nullable', 'string', 'max:150'],
            'extra_cost' => ['required_if:decision,extra', 'nullable', 'numeric', 'min:0', 'max:999999999'],
            'extra_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'freelancer_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Please choose a decision.',
            'title.required_if' => 'Give the extra work a short title.',
            'extra_cost.required_if' => 'Enter the cost of the extra work.',
        ];
    }
}
