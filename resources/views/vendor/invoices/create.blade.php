@extends('layouts.vendor')

@section('title', 'Upload Invoice')
@section('header', 'Upload Invoice Against Purchase Order')

@section('content')
@if($purchaseOrders->isEmpty())
    <x-empty-state title="No Purchase Orders available" description="You can submit invoices once a buyer awards a Purchase Order to you." />
@else
    <div class="mb-4 bg-white border border-slate-200 rounded-md p-4">
        <form method="GET" action="{{ route('vendor.invoices.create') }}" class="flex items-center gap-3 text-sm">
            <label class="font-medium text-slate-700">Select Purchase Order:</label>
            <select name="po_id" onchange="this.form.submit()" class="rounded border border-slate-300 px-3 py-1.5">
                @foreach($purchaseOrders as $po)
                    <option value="{{ $po->id }}" @selected($selectedPo?->id === $po->id)>
                        {{ $po->number }} — {{ $po->organization->name }} (${{ number_format((float)$po->total, 2) }})
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if($selectedPo)
        <form method="POST" action="{{ route('vendor.invoices.store', $selectedPo) }}" enctype="multipart/form-data"
              class="bg-white border border-slate-200 rounded-md p-6 space-y-5">
            @csrf
            @if($resubmitInvoice)
                <input type="hidden" name="resubmission_of_id" value="{{ $resubmitInvoice->id }}">
                <div class="p-3 rounded bg-amber-50 border border-amber-200 text-xs text-amber-900">
                    Resubmitting correction for previous invoice <strong>{{ $resubmitInvoice->invoice_number }}</strong>. Please enter a new invoice number (e.g. {{ $resubmitInvoice->invoice_number }}-REV1).
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Invoice Number</label>
                    <input type="text" name="invoice_number" value="{{ old('invoice_number') }}" required placeholder="e.g. INV-2026-1001"
                           class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Invoice PDF Attachment (optional)</label>
                    <input type="file" name="invoice_pdf" accept=".pdf" class="mt-1 block w-full text-sm">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left">PO Item</th>
                            <th class="px-4 py-3 text-right">PO Qty / Price Limit</th>
                            <th class="px-4 py-3 text-right">GRN Accepted / Billed</th>
                            <th class="px-4 py-3 text-right">Bill Qty</th>
                            <th class="px-4 py-3 text-right">Unit Price ($)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($selectedPo->items as $idx => $item)
                            @php($accepted = $item->acceptedQuantity())
                            @php($billed = $item->billedQuantity())
                            @php($remainingBillable = max(0, $accepted - $billed))
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $item->description }}</td>
                                <td class="px-4 py-3 text-right text-xs tabular-nums text-slate-600">
                                    {{ $item->quantity }} @ ${{ number_format((float)$item->unit_price, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right text-xs tabular-nums text-slate-600">
                                    {{ $accepted }} accepted / {{ $billed }} billed
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <input type="hidden" name="items[{{ $idx }}][po_item_id]" value="{{ $item->id }}">
                                    <input type="number" min="1" name="items[{{ $idx }}][quantity]"
                                           value="{{ old("items.{$idx}.quantity", $remainingBillable > 0 ? $remainingBillable : $item->quantity) }}"
                                           required class="w-24 rounded border border-slate-300 px-2 py-1 text-right tabular-nums">
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][unit_price]"
                                           value="{{ old("items.{$idx}.unit_price", $item->unit_price) }}"
                                           required class="w-32 rounded border border-slate-300 px-2 py-1 text-right tabular-nums">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                <p class="text-xs text-slate-500">Invoices are automatically checked against PO and accepted GRN quantities within the buyer's matching tolerance.</p>
                <button type="submit" class="px-5 py-2 bg-[#0F3D3E] text-white text-sm font-medium rounded cursor-pointer">
                    Submit Invoice
                </button>
            </div>
        </form>
    @endif
@endif
@endsection
