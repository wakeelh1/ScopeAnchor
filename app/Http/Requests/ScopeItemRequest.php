<?php

namespace App\Http\Requests;

use App\Enums\ScopeItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScopeItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ownership is checked in the controller with the policy.
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ScopeItemType::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
