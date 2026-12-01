@extends('layouts.vendor')

@section('title', 'Invited RFQs')
@section('header', 'Invited Requests for Quotation')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">RFQ #</th>
                <th class="px-4 py-3 text-left">Organization</th>
                <th class="px-4 py-3 text-left">Title</th>
                <th class="px-4 py-3 text-left">Deadline (Org Timezone)</th>
                <th class="px-4 py-3 text-left">My Quote Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($rfqs as $rfq)
                @php($orgTz = $rfq->organization->timezone ?? 'UTC')
                @php($myQuote = $rfq->quotes->first())
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $rfq->number }}</td>
                    <td class="px-4 py-3">{{ $rfq->organization->name }}</td>
                    <td class="px-4 py-3">{{ $rfq->title }}</td>
                    <td class="px-4 py-3 text-xs">
                        <div>{{ $rfq->deadline_at->copy()->setTimezone($orgTz)->format('Y-m-d H:i') }} {{ $orgTz }}</div>
                        @if($rfq->status === \App\Enums\RfqStatus::OPEN)
                            <div x-data="countdown('{{ $rfq->deadline_at->toIso8601String() }}')" x-text="label" class="text-sky-700 font-medium"></div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if($myQuote)
                            <x-status-badge :status="$myQuote->status" />
                        @else
                            <span class="text-xs text-slate-500">Not submitted</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('vendor.rfqs.show', $rfq) }}" class="px-3 py-1.5 text-xs font-medium bg-[#0F3D3E] text-white rounded">
                            {{ $myQuote ? 'View / Edit Bid' : 'Submit Bid' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">You have not been invited to any RFQs yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $rfqs->links() }}</div>
@endsection
