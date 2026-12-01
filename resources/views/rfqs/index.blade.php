@extends('layouts.app')

@section('title', 'RFQs & Sealed Bids')
@section('header', 'Requests for Quotation (RFQs)')

@section('content')
@php($orgTz = auth()->user()->organization->timezone ?? 'UTC')
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search RFQ # or title..." class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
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
                <th class="px-4 py-3 text-left">RFQ #</th>
                <th class="px-4 py-3 text-left">Title</th>
                <th class="px-4 py-3 text-left">Deadline ({{ $orgTz }})</th>
                <th class="px-4 py-3 text-left">Bids</th>
                <th class="px-4 py-3 text-left">Quote Prices</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($rfqs as $rfq)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $rfq->number }}</td>
                    <td class="px-4 py-3 text-slate-900">{{ $rfq->title }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">
                        <div>{{ $rfq->deadline_at->copy()->setTimezone($orgTz)->format('Y-m-d H:i') }}</div>
                        @if($rfq->status === \App\Enums\RfqStatus::OPEN)
                            <div x-data="countdown('{{ $rfq->deadline_at->toIso8601String() }}')" x-text="label" class="text-[11px] font-medium text-sky-700"></div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs tabular-nums">{{ $rfq->quotes_count }} / {{ $rfq->vendors_count }}</td>
                    <td class="px-4 py-3 text-xs">
                        @if($rfq->isSealed())
                            <span class="font-mono text-slate-500">[SEALED UNTIL DEADLINE]</span>
                        @else
                            <span class="text-emerald-700 font-medium">Unlocked</span>
                        @endif
                    </td>
                    <td class="px-4 py-3"><x-status-badge :status="$rfq->status" /></td>
                    <td class="px-4 py-3 text-right space-x-2">
                        <a href="{{ route('rfqs.show', $rfq) }}" class="text-xs font-medium text-[#14213D] hover:underline">View</a>
                        @can('compare', $rfq)
                            <a href="{{ route('rfqs.compare', $rfq) }}" class="text-xs font-medium text-amber-700 hover:underline">Compare</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">No RFQs found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $rfqs->links() }}</div>
@endsection
