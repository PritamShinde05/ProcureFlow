<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RfqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $actor = $request->user();
        $orgTz = $this->organization?->timezone ?? 'UTC';

        return [
            'id' => $this->id,
            'number' => $this->number,
            'title' => $this->title,
            'organization' => [
                'id' => $this->organization_id,
                'name' => $this->organization?->name,
                'timezone' => $orgTz,
            ],
            'status' => $this->status->value,
            'specifications' => $this->specifications,
            'delivery_terms' => $this->delivery_terms,
            'deadline_at_utc' => $this->deadline_at?->toIso8601String(),
            'deadline_at_org_tz' => $this->deadline_at?->copy()->setTimezone($orgTz)->toIso8601String(),
            'items' => $this->whenLoaded('purchaseRequisition', function () {
                return $this->purchaseRequisition->items->map(fn ($item) => [
                    'pr_item_id' => $item->id,
                    'description' => $item->description,
                    'specifications' => $item->specifications,
                    'quantity' => $item->quantity,
                ]);
            }),
            'my_quote' => $this->when(
                $actor instanceof Vendor && $this->relationLoaded('quotes'),
                fn () => $this->quotes->firstWhere('vendor_id', $actor->id)
                    ? new RfqQuoteResource($this->quotes->firstWhere('vendor_id', $actor->id))
                    : null
            ),
        ];
    }
}
