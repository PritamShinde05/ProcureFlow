<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PurchaseOrderResource;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('orders:read'), 403);

        $pos = $actor->purchaseOrders()
            ->with(['organization', 'items.grnItems'])
            ->latest()
            ->paginate(25);

        return PurchaseOrderResource::collection($pos);
    }
}
