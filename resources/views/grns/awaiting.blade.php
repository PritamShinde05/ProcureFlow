@extends('layouts.app')

@section('title', 'Awaiting Delivery')
@section('header', 'Purchase Orders Awaiting Delivery (GRN)')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto mb-6">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">PO #</th>
                <th class="px-4 py-3 text-left">Vendor</th>
                <th class="px-4 py-3 text-left">Expected Date</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($purchaseOrders as $po)
                <tr>
                    <td class="px-4 py-3 font-mono font-medium">{{ $po->number }}</td>
                    <td class="px-4 py-3">{{ $po->vendor->company_name }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $po->expected_delivery_date?->format('Y-m-d') ?? 'TBD' }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$po->status" /></td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('grns.create', $po) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Record GRN</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500">No purchase orders awaiting delivery.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="bg-white border border-slate-200 rounded-md">
    <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Recent Posted GRNs</div>
    <div class="divide-y divide-slate-100">
        @forelse($recentGrns as $grn)
            <a href="{{ route('grns.show', $grn) }}" class="px-5 py-3 flex items-center justify-between text-sm hover:bg-slate-50">
                <div>
                    <span class="font-mono font-medium">{{ $grn->number }}</span>
                    <span class="text-slate-500 text-xs ml-2">PO {{ $grn->purchaseOrder->number }} — {{ $grn->purchaseOrder->vendor->company_name }}</span>
                </div>
                <span class="text-xs text-slate-500">{{ $grn->received_at->format('Y-m-d') }}</span>
            </a>
        @empty
            <div class="p-6 text-xs text-slate-500">No GRNs posted yet.</div>
        @endforelse
    </div>
</div>
@endsection
