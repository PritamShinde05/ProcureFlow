@extends('layouts.vendor')

@section('title', 'My Quotes')
@section('header', 'My Submitted Quotes')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">RFQ #</th>
                <th class="px-4 py-3 text-left">Organization</th>
                <th class="px-4 py-3 text-right">My Total</th>
                <th class="px-4 py-3 text-right">Delivery Days</th>
                <th class="px-4 py-3 text-left">Submitted At</th>
                <th class="px-4 py-3 text-left">Outcome</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($quotes as $q)
                <tr>
                    <td class="px-4 py-3 font-mono font-medium">
                        <a href="{{ route('vendor.rfqs.show', $q->rfq) }}" class="text-[#0F3D3E] hover:underline">{{ $q->rfq->number }}</a>
                    </td>
                    <td class="px-4 py-3">{{ $q->rfq->organization->name }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$q->total, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $q->delivery_days }} days</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $q->submitted_at->format('Y-m-d H:i') }} UTC</td>
                    <td class="px-4 py-3"><x-status-badge :status="$q->status" /></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">You have not submitted any quotes yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $quotes->links() }}</div>
@endsection
