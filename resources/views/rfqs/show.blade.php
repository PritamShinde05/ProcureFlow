@extends('layouts.app')

@section('title', $rfq->number)
@section('header', "RFQ {$rfq->number} — {$rfq->title}")

@section('content')
@php($orgTz = auth()->user()->organization->timezone ?? 'UTC')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="text-xs font-mono text-slate-500">{{ $rfq->number }} · PR {{ $rfq->purchaseRequisition->number }}</div>
                    <h2 class="text-lg font-semibold text-slate-900 mt-1">{{ $rfq->title }}</h2>
                    <div class="mt-1 text-xs text-slate-600">
                        Deadline: <strong>{{ $rfq->deadline_at->copy()->setTimezone($orgTz)->format('Y-m-d H:i') }} {{ $orgTz }}</strong>
                        @if($rfq->status === \App\Enums\RfqStatus::OPEN)
                            (<span x-data="countdown('{{ $rfq->deadline_at->toIso8601String() }}')" x-text="label" class="font-medium text-sky-700"></span>)
                        @endif
                    </div>
                </div>
                <x-status-badge :status="$rfq->status" />
            </div>

            @if($rfq->specifications)
                <div class="mt-4 pt-4 border-t border-slate-100 text-sm text-slate-700">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Specifications</div>
                    {{ $rfq->specifications }}
                </div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
            <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Invited Vendors &amp; Submission Status</div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Vendor</th>
                        <th class="px-4 py-3 text-left">Quote Submitted</th>
                        <th class="px-4 py-3 text-right">Quoted Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rfq->vendors as $v)
                        @php($hasSubmitted = in_array($v->id, $submittedVendorIds, true))
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $v->company_name }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-xs rounded border {{ $hasSubmitted ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-300' }}">
                                    {{ $hasSubmitted ? 'Yes (Submitted)' : 'Pending' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                @if($rfq->isSealed())
                                    <span class="text-slate-400">[SEALED UNTIL DEADLINE]</span>
                                @elseif($matrix)
                                    @php($q = $matrix['quotes']->firstWhere('vendor_id', $v->id))
                                    {{ $q ? '$'.number_format((float)$q->total, 2) : 'No bid' }}
                                @else
                                    <span class="text-slate-400">Restricted</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-4">
        <div class="bg-white border border-slate-200 rounded-md p-5 space-y-3 text-sm">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">RFQ Actions</h3>

            @if($rfq->purchaseOrder)
                <div class="p-3 rounded bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                    Awarded! Purchase Order:
                    <a href="{{ route('purchase-orders.show', $rfq->purchaseOrder) }}" class="font-semibold underline">{{ $rfq->purchaseOrder->number }}</a>
                </div>
            @endif

            @can('publish', $rfq)
                <form method="POST" action="{{ route('rfqs.publish', $rfq) }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-4 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Publish RFQ Now</button>
                </form>
            @endcan

            @can('compare', $rfq)
                @if(count($submittedVendorIds) > 0)
                    <a href="{{ route('rfqs.compare', $rfq) }}" class="block w-full text-center py-2 px-4 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded">
                        Open Bid Comparison Matrix
                    </a>
                @endif
            @endcan

            @can('extendDeadline', $rfq)
                <form method="POST" action="{{ route('rfqs.extend-deadline', $rfq) }}" class="pt-3 border-t border-slate-200 space-y-2">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-700">Zero bids arrived — extend deadline (1x allowed)</label>
                    <input type="datetime-local" name="deadline_at" required class="block w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                    <button type="submit" class="w-full py-1.5 px-3 bg-slate-800 text-white text-xs font-medium rounded cursor-pointer">Extend Deadline</button>
                </form>
            @endcan

            @can('cancel', $rfq)
                <form method="POST" action="{{ route('rfqs.cancel', $rfq) }}" onsubmit="return confirm('Cancel this RFQ?');" class="pt-2">
                    @csrf
                    <button type="submit" class="w-full py-1.5 px-3 border border-rose-300 text-rose-700 text-xs font-medium rounded cursor-pointer">Cancel RFQ</button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection
