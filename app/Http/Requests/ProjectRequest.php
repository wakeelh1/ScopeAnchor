<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ownership is checked in the controller with the policy.
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'client_name' => ['required', 'string', 'max:100'],
            'client_email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', Rule::in(['PKR', 'USD'])],
            'deadline' => ['nullable', 'date'],
        ];
    }
}
