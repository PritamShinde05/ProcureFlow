<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pr_item_id' => ['required', 'integer', 'exists:pr_items,id'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
        ];
    }
}
