@extends('layouts.app')

@section('title', 'Approvals Inbox')
@section('header', 'Purchase Requisition Approvals Inbox')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">PR #</th>
                <th class="px-4 py-3 text-left">Title</th>
                <th class="px-4 py-3 text-left">Department</th>
                <th class="px-4 py-3 text-left">Requester</th>
                <th class="px-4 py-3 text-right">PR Total</th>
                <th class="px-4 py-3 text-right">Threshold</th>
                <th class="px-4 py-3 text-right">Remaining Budget</th>
                <th class="px-4 py-3 text-left">Age</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($pending as $pr)
                @php($b = $budgets[$pr->department_id])
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $pr->number }}</td>
                    <td class="px-4 py-3 text-slate-900">{{ $pr->title }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->department->name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->requester->name }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-semibold">${{ number_format((float)$pr->total, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-slate-500">${{ number_format((float)$pr->department->approval_threshold, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-emerald-700">${{ number_format((float)$b['remaining'], 2) }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $pr->submitted_at?->diffForHumans() }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('approvals.show', $pr) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Review</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-8 text-center text-xs text-slate-500">No requisitions awaiting your approval.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
