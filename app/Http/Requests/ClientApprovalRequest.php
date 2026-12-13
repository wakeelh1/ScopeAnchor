<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClientApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // The secret link is the permission.
    }

    protected function prepareForValidation(): void
    {
        foreach (['signed_name', 'note'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,changes,reject'],
            'signed_name' => ['required_if:decision,approve', 'nullable', 'string', 'min:2', 'max:100'],
            'note' => ['required_if:decision,changes,reject', 'nullable', 'string', 'max:1000'],
            'confirm' => ['accepted_if:decision,approve'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Please choose one of the options.',
            'signed_name.required_if' => 'Please type your full name to sign.',
            'note.required_if' => 'Please write a short note.',
            'confirm.accepted_if' => 'Please tick the box to confirm that you agree.',
        ];
    }
}
