@extends('layouts.vendor')

@section('title', $purchaseOrder->number)
@section('header', "Purchase Order {$purchaseOrder->number}")

@section('content')
<div class="bg-white border border-slate-200 rounded-md p-6 mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="text-xs text-slate-500">Buyer: {{ $purchaseOrder->organization->name }}</div>
        <h2 class="text-lg font-semibold text-slate-900">{{ $purchaseOrder->number }}</h2>
        <div class="text-xs text-slate-600 mt-1">Expected Delivery: {{ $purchaseOrder->expected_delivery_date?->format('Y-m-d') ?? 'TBD' }}</div>
    </div>

    <div class="flex items-center gap-3">
        <x-status-badge :status="$purchaseOrder->status" />
        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('files.po-pdf', now()->addMinutes(30), ['purchaseOrder' => $purchaseOrder->id]) }}"
           class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded hover:bg-slate-50">
            Download PDF
        </a>
        <a href="{{ route('vendor.invoices.create', ['po_id' => $purchaseOrder->id]) }}"
           class="px-3 py-1.5 text-xs font-medium bg-[#0F3D3E] text-white rounded">
            Upload Invoice
        </a>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Description</th>
                <th class="px-4 py-3 text-right">PO Qty</th>
                <th class="px-4 py-3 text-right">GRN Accepted</th>
                <th class="px-4 py-3 text-right">Already Billed</th>
                <th class="px-4 py-3 text-right">PO Unit Price</th>
                <th class="px-4 py-3 text-right">Line Total</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($purchaseOrder->items as $item)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $item->description }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-emerald-700">{{ $item->acceptedQuantity() }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $item->billedQuantity() }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$item->unit_price, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
