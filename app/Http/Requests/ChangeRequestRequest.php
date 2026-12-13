<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ownership is checked in the controller with the policy.
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('client_message'))) {
            $this->merge(['client_message' => trim($this->input('client_message'))]);
        }
    }

    public function rules(): array
    {
        return [
            'client_message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }
}
