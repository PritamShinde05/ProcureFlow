@extends('layouts.app')

@section('title', 'Employee Dashboard')
@section('header', 'My Requisitions & Deliveries')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    @foreach([\App\Enums\PrStatus::DRAFT, \App\Enums\PrStatus::SUBMITTED, \App\Enums\PrStatus::APPROVED, \App\Enums\PrStatus::RFQ_CREATED, \App\Enums\PrStatus::PO_CREATED] as $st)
        <div class="bg-white border border-slate-200 rounded-md p-4">
            <div class="text-[11px] uppercase tracking-wider text-slate-500">{{ $st->label() }}</div>
            <div class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ $counts[$st->value] ?? 0 }}</div>
        </div>
    @endforeach
</div>

@if($budget)
<div class="bg-white border border-slate-200 rounded-md p-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-xs uppercase tracking-wider text-slate-500">Department Remaining Budget (Q{{ $budget['fiscal_quarter'] }} {{ $budget['fiscal_year'] }})</div>
        <div class="text-lg font-semibold tabular-nums text-slate-900 mt-0.5">${{ number_format((float)$budget['remaining'], 2) }} <span class="text-xs font-normal text-slate-500">of ${{ number_format((float)$budget['quarterly_budget'], 2) }}</span></div>
    </div>
    <a href="{{ route('requisitions.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-[#14213D] hover:bg-slate-800 text-white text-sm font-medium rounded">
        + New Purchase Requisition
    </a>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Recent Requisitions</h2>
            <a href="{{ route('requisitions.index') }}" class="text-xs text-slate-600 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($myRequisitions as $pr)
                <a href="{{ route('requisitions.show', $pr) }}" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $pr->number }} — {{ $pr->title }}</div>
                        <div class="text-xs text-slate-500 tabular-nums">${{ number_format((float)$pr->total, 2) }}</div>
                    </div>
                    <x-status-badge :status="$pr->status" />
                </a>
            @empty
                <div class="p-6 text-xs text-slate-500">You have not created any purchase requisitions yet.</div>
            @endforelse
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Purchase Orders Awaiting GRN</h2>
            <a href="{{ route('grns.awaiting') }}" class="text-xs text-slate-600 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($awaitingGrnPos as $po)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $po->number }} — {{ $po->vendor->company_name }}</div>
                        <div class="text-xs text-slate-500">Expected: {{ $po->expected_delivery_date?->format('M d, Y') ?? 'TBD' }}</div>
                    </div>
                    <a href="{{ route('grns.create', $po) }}" class="px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded hover:bg-slate-700">Log GRN</a>
                </div>
            @empty
                <div class="p-6 text-xs text-slate-500">No purchase orders awaiting goods receipt.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
