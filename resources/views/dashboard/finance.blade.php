@extends('layouts.app')

@section('title', 'Finance Controller Dashboard')
@section('header', 'Finance Control & Risk Overview')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">PRs Above Threshold</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $pendingApprovals->count() }}</div>
        <a href="{{ route('approvals.index') }}" class="mt-2 inline-block text-xs text-slate-600 hover:underline">Review inbox &rarr;</a>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Open PO Value</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">${{ number_format((float)$openPoValue, 2) }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Approved for Payment</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-emerald-700">${{ number_format((float)$approvedForPaymentTotal, 2) }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Invoices on Hold</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-amber-700">{{ $holdsByVendor->count() }}</div>
        <a href="{{ route('invoices.discrepancies') }}" class="mt-2 inline-block text-xs text-slate-600 hover:underline">Resolve holds &rarr;</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-sm">Pending High-Value PR Approvals</div>
        <div class="divide-y divide-slate-100">
            @forelse($pendingApprovals as $pr)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $pr->number }} — {{ $pr->title }}</div>
                        <div class="text-xs text-slate-500">{{ $pr->department->name }} · {{ $pr->requester->name }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-semibold tabular-nums">${{ number_format((float)$pr->total, 2) }}</span>
                        <a href="{{ route('approvals.show', $pr) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Review</a>
                    </div>
                </div>
            @empty
                <div class="p-6 text-xs text-slate-500">No requisitions awaiting Finance Controller approval.</div>
            @endforelse
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-sm">Discrepancy Holds by Vendor</div>
        <div class="divide-y divide-slate-100">
            @forelse($holdsByVendor as $inv)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $inv->invoice_number }} — {{ $inv->vendor->company_name }}</div>
                        <div class="text-xs text-amber-800 truncate max-w-md">{{ $inv->discrepancy_reason }}</div>
                    </div>
                    <a href="{{ route('invoices.show', $inv) }}" class="px-3 py-1.5 text-xs font-medium bg-amber-600 text-white rounded">Resolve</a>
                </div>
            @empty
                <div class="p-6 text-xs text-slate-500">No invoices currently on discrepancy hold.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
