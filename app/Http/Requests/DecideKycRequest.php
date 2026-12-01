<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideKycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000'],
            'rating_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
