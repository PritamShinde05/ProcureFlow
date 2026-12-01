@extends('layouts.app')

@section('title', 'Procurement Officer Dashboard')
@section('header', 'Sourcing & Sealed-Bid Queue')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Approved PRs Ready for RFQ</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $approvedPrs->count() }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Open RFQs (Sealed)</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-sky-700">{{ $closingSoonRfqs->count() }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">RFQs Ready to Compare &amp; Award</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-amber-700">{{ $readyToAwardRfqs->count() }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Approved PRs Awaiting Sourcing</h2>
            <a href="{{ route('procurement.approved-prs') }}" class="text-xs text-slate-600 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($approvedPrs as $pr)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $pr->number }} — {{ $pr->title }}</div>
                        <div class="text-xs text-slate-500">{{ $pr->department->name }} · Est. ${{ number_format((float)$pr->total, 2) }}</div>
                    </div>
                    <a href="{{ route('rfqs.create', $pr) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Convert to RFQ</a>
                </div>
            @empty
                <div class="p-6 text-xs text-slate-500">No approved PRs awaiting RFQ creation.</div>
            @endforelse
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">RFQs Ready for Comparison / Closing Soon</h2>
            <a href="{{ route('rfqs.index') }}" class="text-xs text-slate-600 hover:underline">All RFQs</a>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($readyToAwardRfqs as $rfq)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $rfq->number }} — {{ $rfq->title }}</div>
                        <div class="text-xs text-amber-700">{{ $rfq->quotes_count }} bids received · Deadline passed</div>
                    </div>
                    <a href="{{ route('rfqs.compare', $rfq) }}" class="px-3 py-1.5 text-xs font-medium bg-amber-600 text-white rounded">Compare &amp; Award</a>
                </div>
            @endforeach
            @foreach($closingSoonRfqs as $rfq)
                <div class="px-5 py-3 flex items-center justify-between text-sm">
                    <div>
                        <div class="font-medium text-slate-900">{{ $rfq->number }} — {{ $rfq->title }}</div>
                        <div class="text-xs text-slate-500">{{ $rfq->quotes_count }} bids submitted (prices sealed) · Closes {{ $rfq->deadline_at->diffForHumans() }}</div>
                    </div>
                    <a href="{{ route('rfqs.show', $rfq) }}" class="px-3 py-1.5 text-xs font-medium border border-slate-300 text-slate-700 rounded">Monitor</a>
                </div>
            @endforeach
            @if($readyToAwardRfqs->isEmpty() && $closingSoonRfqs->isEmpty())
                <div class="p-6 text-xs text-slate-500">No active RFQs.</div>
            @endif
        </div>
    </section>
</div>
@endsection
