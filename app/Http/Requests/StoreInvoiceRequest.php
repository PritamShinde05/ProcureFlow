<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vendor = $this->user('vendor') ?? $this->user('sanctum');

        return [
            'invoice_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('vendor_invoices', 'invoice_number')
                    ->where('vendor_id', $vendor?->id),
            ],
            'invoice_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'resubmission_of_id' => ['nullable', 'integer', 'exists:vendor_invoices,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_item_id' => ['required', 'integer', 'exists:po_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
        ];
    }
}
