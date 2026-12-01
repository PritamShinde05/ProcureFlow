<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'organization' => [
                'id' => $this->organization_id,
                'name' => $this->organization?->name,
            ],
            'status' => $this->status->value,
            'total' => $this->total,
            'expected_delivery_date' => $this->expected_delivery_date?->toDateString(),
            'delivery_terms' => $this->delivery_terms,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(fn ($item) => [
                    'po_item_id' => $item->id,
                    'description' => $item->description,
                    'ordered_quantity' => $item->quantity,
                    'accepted_grn_quantity' => $item->acceptedQuantity(),
                    'billed_quantity' => $item->billedQuantity(),
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ]);
            }),
        ];
    }
}
