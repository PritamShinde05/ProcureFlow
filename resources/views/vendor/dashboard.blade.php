@extends('layouts.vendor')

@section('title', 'Vendor Dashboard')
@section('header', 'Supplier Overview')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Open Invited RFQs</div>
        <div class="mt-1.5 text-2xl font-semibold tabular-nums text-sky-800">{{ $openRfqs->count() }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Submitted Quotes</div>
        <div class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ $submittedQuotesCount }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Awarded POs</div>
        <div class="mt-1.5 text-2xl font-semibold tabular-nums text-emerald-700">{{ $awardedPos->count() }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Invoices Held / Approved</div>
        <div class="mt-1.5 text-sm font-semibold tabular-nums mt-2">
            <span class="text-amber-700">{{ $invoicesByStatus['DISCREPANCY_HOLD'] ?? 0 }} Hold</span> ·
            <span class="text-emerald-700">{{ $invoicesByStatus['APPROVED_FOR_PAYMENT'] ?? 0 }} Approved</span>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Open RFQs Seeking Your Bid</h2>
            <a href="{{ route('vendor.rfqs.index') }}" class="text-xs text-[#0F3D3E] hover:underline">All RFQs</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($openRfqs as $rfq)
                <a href="{{ route('vendor.rfqs.show', $rfq) }}" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $rfq->number }} — {{ $rfq->title }}</div>
                        <div class="text-xs text-slate-500">{{ $rfq->organization->name }} · Closes {{ $rfq->deadline_at->copy()->setTimezone($rfq->organization->timezone)->format('M d, H:i') }} {{ $rfq->organization->timezone }}</div>
                    </div>
                    <span class="text-xs font-medium text-[#0F3D3E]">Bid &rarr;</span>
                </a>
            @empty
                <div class="p-6 text-xs text-slate-500">No open RFQs at this time.</div>
            @endforelse
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Organization KYC Verification Status</div>
        <div class="divide-y divide-slate-100">
            @forelse($organizations as $ov)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <span class="font-medium text-slate-900">{{ $ov->organization->name }}</span>
                    <x-status-badge :status="$ov->kyc_status" />
                </div>
            @empty
                <div class="p-6 text-xs text-slate-500">Not yet linked to an organization.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
