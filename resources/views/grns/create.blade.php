@extends('layouts.app')

@section('title', "Record GRN — {$purchaseOrder->number}")
@section('header', "New Goods Receipt Note — {$purchaseOrder->number}")

@section('content')
<form method="POST" action="{{ route('grns.store', $purchaseOrder) }}" class="bg-white border border-slate-200 rounded-md p-6 space-y-5">
    @csrf

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Delivery Date</label>
            <input type="date" name="received_at" value="{{ old('received_at', now()->toDateString()) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Receiving Notes</label>
            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Carrier, packing slip #, condition..." class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Item</th>
                    <th class="px-4 py-3 text-right">Ordered</th>
                    <th class="px-4 py-3 text-right">Open Qty</th>
                    <th class="px-4 py-3 text-right">Received Intact</th>
                    <th class="px-4 py-3 text-right">Received Damaged</th>
                    <th class="px-4 py-3 text-left">Item Note</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($purchaseOrder->items as $idx => $item)
                    @php($openQty = $item->openQuantity())
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $item->description }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ $openQty }}</td>
                        <td class="px-4 py-3 text-right">
                            <input type="hidden" name="items[{{ $idx }}][po_item_id]" value="{{ $item->id }}">
                            <input type="number" min="0" max="{{ $openQty }}" name="items[{{ $idx }}][qty_intact]" value="{{ old("items.{$idx}.qty_intact", $openQty) }}"
                                   class="w-24 rounded border border-slate-300 px-2 py-1 text-right text-sm tabular-nums">
                        </td>
                        <td class="px-4 py-3 text-right">
                            <input type="number" min="0" max="{{ $openQty }}" name="items[{{ $idx }}][qty_damaged]" value="{{ old("items.{$idx}.qty_damaged", 0) }}"
                                   class="w-24 rounded border border-slate-300 px-2 py-1 text-right text-sm tabular-nums">
                        </td>
                        <td class="px-4 py-3">
                            <input type="text" name="items[{{ $idx }}][notes]" value="{{ old("items.{$idx}.notes") }}" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between pt-3 border-t border-slate-200">
        <p class="text-xs text-slate-500">Posted GRNs are permanent and read-only. Intact + damaged cannot exceed open quantity.</p>
        <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Post Goods Receipt Note</button>
    </div>
</form>
@endsection
