<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'received_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'parent_grn_id' => ['nullable', 'integer', 'exists:goods_receipt_notes,id'],
            'type' => ['nullable', 'in:RECEIPT,ADJUSTMENT'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_item_id' => ['required', 'integer', 'exists:po_items,id'],
            'items.*.qty_intact' => ['required', 'integer'],
            'items.*.qty_damaged' => ['required', 'integer'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
