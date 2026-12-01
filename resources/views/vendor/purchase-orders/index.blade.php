@extends('layouts.vendor')

@section('title', 'My Purchase Orders')
@section('header', 'Awarded Purchase Orders')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">PO #</th>
                <th class="px-4 py-3 text-left">Buyer Organization</th>
                <th class="px-4 py-3 text-left">Expected Delivery</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($purchaseOrders as $po)
                <tr>
                    <td class="px-4 py-3 font-mono font-medium">{{ $po->number }}</td>
                    <td class="px-4 py-3">{{ $po->organization->name }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $po->expected_delivery_date?->format('Y-m-d') ?? 'TBD' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$po->total, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$po->status" /></td>
                    <td class="px-4 py-3 text-right space-x-3">
                        <a href="{{ route('vendor.purchase-orders.show', $po) }}" class="text-xs font-medium text-[#0F3D3E] hover:underline">View</a>
                        <a href="{{ route('vendor.invoices.create', ['po_id' => $po->id]) }}" class="text-xs font-medium text-slate-700 hover:underline">Invoice</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No purchase orders awarded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $purchaseOrders->links() }}</div>
@endsection
