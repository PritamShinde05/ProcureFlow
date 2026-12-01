@extends('layouts.app')

@section('title', 'Approver Dashboard')
@section('header', 'Department Approver Workspace')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Pending My Decision</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-amber-700">{{ $pendingPrs->count() }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Department Approval Limit</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">${{ number_format((float)($department?->approval_threshold ?? 0), 2) }}</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Remaining Quarterly Budget</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-emerald-700">${{ number_format((float)($budget['remaining'] ?? 0), 2) }}</div>
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-md mb-6">
    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-slate-900">Approval Inbox (Within Threshold)</h2>
        <a href="{{ route('approvals.index') }}" class="text-xs text-slate-600 hover:underline">Open full inbox</a>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($pendingPrs as $pr)
            <div class="px-5 py-3.5 flex items-center justify-between text-sm">
                <div>
                    <div class="font-medium text-slate-900">{{ $pr->number }} — {{ $pr->title }}</div>
                    <div class="text-xs text-slate-500">By {{ $pr->requester->name }} · Submitted {{ $pr->submitted_at?->diffForHumans() }}</div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="font-semibold tabular-nums">${{ number_format((float)$pr->total, 2) }}</span>
                    <a href="{{ route('approvals.show', $pr) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Review</a>
                </div>
            </div>
        @empty
            <div class="p-6 text-xs text-slate-500">No pending requisitions within your approval limit.</div>
        @endforelse
    </div>
</div>
@endsection
