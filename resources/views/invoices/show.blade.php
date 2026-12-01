@extends('layouts.app')

@section('title', "Invoice {$invoice->invoice_number}")
@section('header', "Three-Way Match Detail — {$invoice->invoice_number}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-6">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-mono text-slate-500">{{ $invoice->invoice_number }} · PO {{ $invoice->purchaseOrder->number }}</div>
                    <h2 class="text-lg font-semibold text-slate-900 mt-1">{{ $invoice->vendor->company_name }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Invoice Total: <strong class="tabular-nums">${{ number_format((float)$invoice->total, 2) }}</strong></p>
                </div>
                <x-status-badge :status="$invoice->status" />
            </div>

            @if($invoice->discrepancy_reason)
                <div class="mt-4 p-3 rounded bg-amber-50 border border-amber-200 text-xs text-amber-900">
                    <strong>Discrepancy Reason:</strong> {{ $invoice->discrepancy_reason }}
                </div>
            @endif

            @if($invoice->resolution_note)
                <div class="mt-4 p-3 rounded bg-slate-50 border border-slate-200 text-xs text-slate-800">
                    <strong>Finance Resolution ({{ $invoice->resolver?->name }}):</strong> {{ $invoice->resolution_note }}
                </div>
            @endif

            @if($invoice->pdf_path)
                <div class="mt-4">
                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('files.invoice-pdf', now()->addMinutes(30), ['invoice' => $invoice->id]) }}"
                       class="inline-block px-3 py-1.5 text-xs font-medium border border-slate-300 rounded hover:bg-slate-50">
                        Download Uploaded Invoice PDF
                    </a>
                </div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
            <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Three-Way Comparison (PO vs. GRN Accepted vs. Invoice)</div>
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Item</th>
                        <th class="px-4 py-3 text-right">PO Qty / Price</th>
                        <th class="px-4 py-3 text-right">GRN Accepted</th>
                        <th class="px-4 py-3 text-right">Invoiced Qty / Price</th>
                        <th class="px-4 py-3 text-left">Match Result</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($invoice->items as $item)
                        @php($poItem = $item->poItem)
                        <tr class="{{ $item->discrepancy_note ? 'bg-amber-50/60' : '' }}">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $poItem->description }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $poItem->quantity }} @ ${{ number_format((float)$poItem->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ $poItem->acceptedQuantity() }} intact
                                @if($poItem->damagedQuantity() > 0)
                                    <span class="text-rose-700">({{ $poItem->damagedQuantity() }} dmg)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium">{{ $item->quantity }} @ ${{ number_format((float)$item->unit_price, 2) }}</td>
                            <td class="px-4 py-3">
                                @if($item->discrepancy_note)
                                    <span class="text-amber-900 font-medium">{{ $item->discrepancy_note }}</span>
                                @else
                                    <span class="text-emerald-700 font-medium">Within tolerance</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @can('resolve', $invoice)
        <div class="bg-white border border-slate-200 rounded-md p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-900 mb-3">Finance Controller Resolution</h3>
            <form method="POST" action="{{ route('invoices.resolve', $invoice) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Action</label>
                    <select name="action" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="approve">Approve for Payment (Override Hold)</option>
                        <option value="request_correction">Request Corrected Invoice</option>
                        <option value="reject">Reject Invoice</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Mandatory Resolution Note</label>
                    <textarea name="resolution_note" rows="3" required placeholder="Explain approval override or rejection reason..." class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">
                    Record Resolution
                </button>
            </form>
        </div>
    @endcan
</div>
@endsection
