@extends('layouts.app')

@section('title', 'Vendor Invoices')
@section('header', 'Vendor Invoices')

@section('content')
<form method="GET" class="mb-4 flex gap-2">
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
                <th class="px-4 py-3 text-left">Invoice #</th>
                <th class="px-4 py-3 text-left">Vendor</th>
                <th class="px-4 py-3 text-left">PO #</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($invoices as $inv)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $inv->invoice_number }}</td>
                    <td class="px-4 py-3">{{ $inv->vendor->company_name }}</td>
                    <td class="px-4 py-3 font-mono">{{ $inv->purchaseOrder->number }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$inv->total, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$inv->status" /></td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('invoices.show', $inv) }}" class="text-xs font-medium text-[#14213D] hover:underline">Inspect</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No vendor invoices found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
