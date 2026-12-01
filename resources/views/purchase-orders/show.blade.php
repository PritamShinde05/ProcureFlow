@extends('layouts.app')

@section('title', $purchaseOrder->number)
@section('header', "Purchase Order {$purchaseOrder->number}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-6">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-mono text-slate-500">{{ $purchaseOrder->number }} · RFQ {{ $purchaseOrder->rfq->number }}</div>
                    <h2 class="text-lg font-semibold text-slate-900 mt-1">Vendor: {{ $purchaseOrder->vendor->company_name }}</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Expected Delivery: {{ $purchaseOrder->expected_delivery_date?->format('Y-m-d') ?? 'TBD' }}
                        · Terms: {{ $purchaseOrder->delivery_terms ?: 'Standard' }}
                    </p>
                </div>
                <x-status-badge :status="$purchaseOrder->status" />
            </div>

            @if($purchaseOrder->email_error)
                <div class="mt-4 p-3 rounded bg-rose-50 border border-rose-200 text-xs text-rose-900">
                    <strong>Email Dispatch Error:</strong> {{ $purchaseOrder->email_error }}
                </div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Item</th>
                        <th class="px-4 py-3 text-right">Ordered</th>
                        <th class="px-4 py-3 text-right">Accepted (GRN)</th>
                        <th class="px-4 py-3 text-right">Unit Price</th>
                        <th class="px-4 py-3 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($purchaseOrder->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $item->description }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-emerald-700">{{ $item->acceptedQuantity() }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr>
                        <td colspan="4" class="px-4 py-3 text-right font-semibold">PO Total</td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums">${{ number_format((float)$purchaseOrder->total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-5 space-y-3 text-sm">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Document &amp; Delivery</h3>

            <div class="flex items-center justify-between text-xs">
                <span>Email Status:</span>
                <x-status-badge :status="$purchaseOrder->email_status" />
            </div>

            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('files.po-pdf', now()->addMinutes(30), ['purchaseOrder' => $purchaseOrder->id]) }}"
               class="block w-full text-center py-2 px-4 bg-[#14213D] text-white text-sm font-medium rounded">
                Download PO PDF
            </a>

            @can('resendEmail', $purchaseOrder)
                <form method="POST" action="{{ route('purchase-orders.resend', $purchaseOrder) }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-4 border border-slate-300 text-slate-800 text-xs font-medium rounded hover:bg-slate-50 cursor-pointer">
                        Resend PO PDF Email
                    </button>
                </form>
            @endcan

            @can('create', [\App\Models\GoodsReceiptNote::class, $purchaseOrder])
                <a href="{{ route('grns.create', $purchaseOrder) }}" class="block w-full text-center py-2 px-4 bg-emerald-700 text-white text-sm font-medium rounded">
                    Record Goods Receipt (GRN)
                </a>
            @endcan
        </div>

        <div class="bg-white border border-slate-200 rounded-md p-5 text-xs space-y-2">
            <h3 class="font-semibold uppercase tracking-wider text-slate-500">Goods Receipt Notes</h3>
            @forelse($purchaseOrder->goodsReceiptNotes as $grn)
                <a href="{{ route('grns.show', $grn) }}" class="block p-2 rounded border border-slate-200 hover:bg-slate-50">
                    <div class="font-mono font-medium text-slate-900">{{ $grn->number }} ({{ $grn->type->value }})</div>
                    <div class="text-slate-500">Received: {{ $grn->received_at->format('Y-m-d') }}</div>
                </a>
            @empty
                <p class="text-slate-500">No GRNs recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
