<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRfqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'specifications' => ['nullable', 'string', 'max:3000'],
            'delivery_terms' => ['nullable', 'string', 'max:1000'],
            'deadline_at' => ['required', 'date'],
            'vendor_ids' => ['required', 'array', 'min:3', 'max:5'],
            'vendor_ids.*' => ['integer', 'distinct', 'exists:vendors,id'],
            'publish' => ['sometimes', 'boolean'],
        ];
    }
}
