@extends('layouts.vendor')

@section('title', 'My Invoices')
@section('header', 'Submitted Invoices & Payment Status')

@section('content')
<div class="mb-4 flex justify-end">
    <a href="{{ route('vendor.invoices.create') }}" class="px-4 py-2 bg-[#0F3D3E] text-white text-sm font-medium rounded">+ Upload Invoice</a>
</div>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Invoice #</th>
                <th class="px-4 py-3 text-left">PO #</th>
                <th class="px-4 py-3 text-left">Buyer</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Discrepancy / Resolution Note</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($invoices as $inv)
                <tr>
                    <td class="px-4 py-3 font-mono font-medium">{{ $inv->invoice_number }}</td>
                    <td class="px-4 py-3 font-mono">{{ $inv->purchaseOrder->number }}</td>
                    <td class="px-4 py-3">{{ $inv->organization->name }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$inv->total, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$inv->status" /></td>
                    <td class="px-4 py-3 text-xs text-slate-600 max-w-sm">
                        {{ $inv->resolution_note ?? $inv->discrepancy_reason ?? '—' }}
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if(in_array($inv->status, [\App\Enums\InvoiceStatus::DISCREPANCY_HOLD, \App\Enums\InvoiceStatus::REJECTED], true))
                            <a href="{{ route('vendor.invoices.create', ['po_id' => $inv->purchase_order_id, 'resubmit_id' => $inv->id]) }}"
                               class="text-xs font-medium text-[#0F3D3E] hover:underline">
                                Resubmit Corrected
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">No invoices submitted yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
