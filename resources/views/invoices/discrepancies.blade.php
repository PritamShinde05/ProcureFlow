@extends('layouts.app')

@section('title', 'Discrepancy Queue')
@section('header', 'Invoice Three-Way Match Discrepancy Queue')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Invoice #</th>
                <th class="px-4 py-3 text-left">Vendor</th>
                <th class="px-4 py-3 text-left">PO #</th>
                <th class="px-4 py-3 text-right">Invoice Total</th>
                <th class="px-4 py-3 text-left">Discrepancy Summary</th>
                <th class="px-4 py-3 text-left">Age</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($heldInvoices as $inv)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $inv->invoice_number }}</td>
                    <td class="px-4 py-3">{{ $inv->vendor->company_name }}</td>
                    <td class="px-4 py-3 font-mono">{{ $inv->purchaseOrder->number }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-semibold">${{ number_format((float)$inv->total, 2) }}</td>
                    <td class="px-4 py-3 text-xs text-amber-900 max-w-md">{{ $inv->discrepancy_reason }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $inv->created_at->diffForHumans() }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('invoices.show', $inv) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Resolve</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">No invoices on discrepancy hold.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $heldInvoices->links() }}</div>
@endsection
