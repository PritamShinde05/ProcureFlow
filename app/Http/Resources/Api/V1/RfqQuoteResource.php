<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class RfqQuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $actor = $request->user();
        $canViewPrices = $actor && Gate::forUser($actor)->allows('view', $this->resource);

        return [
            'id' => $this->id,
            'rfq_id' => $this->rfq_id,
            'vendor_id' => $this->vendor_id,
            'status' => $this->status->value,
            'delivery_days' => $this->delivery_days,
            'validity_days' => $this->validity_days,
            'notes' => $this->notes,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            $this->mergeWhen($canViewPrices, [
                'total' => $this->total,
                'items' => $this->whenLoaded('items', function () {
                    return $this->items->map(fn ($item) => [
                        'pr_item_id' => $item->pr_item_id,
                        'description' => $item->prItem?->description,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'line_total' => $item->line_total,
                    ]);
                }),
            ]),
        ];
    }
}
