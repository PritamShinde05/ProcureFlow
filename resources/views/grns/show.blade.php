@extends('layouts.app')

@section('title', $grn->number)
@section('header', "Goods Receipt Note {$grn->number}")

@section('content')
<div class="space-y-6">
    <div class="bg-white border border-slate-200 rounded-md p-6 flex items-start justify-between">
        <div>
            <div class="text-xs font-mono text-slate-500">{{ $grn->number }} · Type: {{ $grn->type->value }} (Posted / Read-Only)</div>
            <h2 class="text-base font-semibold text-slate-900 mt-1">PO {{ $grn->purchaseOrder->number }} — {{ $grn->purchaseOrder->vendor->company_name }}</h2>
            <p class="text-xs text-slate-500 mt-1">Received on {{ $grn->received_at->format('Y-m-d') }} by {{ $grn->receiver->name }}</p>
            @if($grn->notes)
                <p class="mt-2 text-xs text-slate-700">Notes: {{ $grn->notes }}</p>
            @endif
        </div>
        <span class="px-2 py-0.5 text-xs rounded border bg-slate-100 text-slate-700 border-slate-300">Immutable Record</span>
    </div>

    <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">PO Item</th>
                    <th class="px-4 py-3 text-right">Qty Intact</th>
                    <th class="px-4 py-3 text-right">Qty Damaged</th>
                    <th class="px-4 py-3 text-left">Note</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($grn->items as $item)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $item->poItem->description }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-emerald-700 font-medium">{{ $item->qty_intact }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-rose-700">{{ $item->qty_damaged }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @can('create', [\App\Models\GoodsReceiptNote::class, $grn->purchaseOrder])
        @if($grn->type === \App\Enums\GrnType::RECEIPT)
            <div class="bg-white border border-slate-200 rounded-md p-6">
                <h3 class="text-sm font-semibold text-slate-900 mb-1">Post Adjustment GRN (Correction)</h3>
                <p class="text-xs text-slate-500 mb-4">Posted GRNs cannot be edited. Use positive or negative delta quantities below to record an auditable adjustment.</p>

                <form method="POST" action="{{ route('grns.adjust', $grn) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <input type="date" name="received_at" value="{{ now()->toDateString() }}" required class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                        <input type="text" name="notes" required placeholder="Reason for GRN adjustment..." class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    </div>

                    <div class="space-y-2">
                        @foreach($grn->purchaseOrder->items as $idx => $poItem)
                            <div class="grid grid-cols-3 gap-3 items-center text-xs">
                                <span class="font-medium">{{ $poItem->description }}</span>
                                <div>
                                    <input type="hidden" name="items[{{ $idx }}][po_item_id]" value="{{ $poItem->id }}">
                                    <input type="number" name="items[{{ $idx }}][qty_intact]" value="0" class="w-full rounded border border-slate-300 px-2 py-1 tabular-nums" placeholder="Intact delta">
                                </div>
                                <input type="number" name="items[{{ $idx }}][qty_damaged]" value="0" class="w-full rounded border border-slate-300 px-2 py-1 tabular-nums" placeholder="Damaged delta">
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-xs font-medium rounded cursor-pointer">Post Adjustment GRN</button>
                </form>
            </div>
        @endif
    @endcan
</div>
@endsection
