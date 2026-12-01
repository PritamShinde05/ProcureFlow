@extends('layouts.app')

@section('title', 'Purchase Orders')
@section('header', 'Purchase Orders')

@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search PO # or vendor..." class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
    <select name="status" class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
        <option value="">All statuses</option>
        @foreach($statuses as $st)
            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
        @endforeach
    </select>
    <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white text-sm rounded cursor-pointer">Filter</button>
</form>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">PO #</th>
                <th class="px-4 py-3 text-left">Vendor</th>
                <th class="px-4 py-3 text-left">Department</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3 text-left">Email Status</th>
                <th class="px-4 py-3 text-left">PO Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($purchaseOrders as $po)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $po->number }}</td>
                    <td class="px-4 py-3">{{ $po->vendor->company_name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $po->rfq?->purchaseRequisition?->department?->name }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$po->total, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$po->email_status" /></td>
                    <td class="px-4 py-3"><x-status-badge :status="$po->status" /></td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('purchase-orders.show', $po) }}" class="text-xs font-medium text-[#14213D] hover:underline">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">No purchase orders found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $purchaseOrders->links() }}</div>
@endsection
