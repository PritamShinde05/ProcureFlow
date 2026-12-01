@extends('layouts.app')

@section('title', 'Department Budgets')
@section('header', 'Department Budget & Reservations')

@section('content')
<form method="GET" class="bg-white border border-slate-200 rounded-md p-4 mb-6 flex flex-wrap items-center gap-3 text-sm">
    <select name="department_id" class="rounded border border-slate-300 px-3 py-1.5">
        @foreach($departments as $dept)
            <option value="{{ $dept->id }}" @selected($selectedDept?->id === $dept->id)>{{ $dept->name }}</option>
        @endforeach
    </select>
    <select name="fiscal_quarter" class="rounded border border-slate-300 px-3 py-1.5">
        @for($q = 1; $q <= 4; $q++)
            <option value="{{ $q }}" @selected($quarter === $q)>Q{{ $q }}</option>
        @endfor
    </select>
    <input type="number" name="fiscal_year" value="{{ $year }}" class="w-24 rounded border border-slate-300 px-3 py-1.5 tabular-nums">
    <button type="submit" class="px-3 py-1.5 bg-[#14213D] text-white rounded cursor-pointer">Apply</button>
</form>

@if($budget)
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-slate-200 rounded-md p-4">
            <div class="text-xs uppercase tracking-wider text-slate-500">Quarterly Budget</div>
            <div class="mt-1 text-xl font-semibold tabular-nums">${{ number_format((float)$budget['quarterly_budget'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-md p-4">
            <div class="text-xs uppercase tracking-wider text-slate-500">Reserved (PRs w/o PO)</div>
            <div class="mt-1 text-xl font-semibold tabular-nums text-amber-700">${{ number_format((float)$budget['reserved'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-md p-4">
            <div class="text-xs uppercase tracking-wider text-slate-500">Committed (Active POs)</div>
            <div class="mt-1 text-xl font-semibold tabular-nums text-slate-900">${{ number_format((float)$budget['spent'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-md p-4">
            <div class="text-xs uppercase tracking-wider text-slate-500">Remaining</div>
            <div class="mt-1 text-xl font-semibold tabular-nums text-emerald-700">${{ number_format((float)$budget['remaining'], 2) }}</div>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
        <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Approved Requisitions in Q{{ $quarter }} {{ $year }}</div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">PR #</th>
                    <th class="px-4 py-3 text-left">Title</th>
                    <th class="px-4 py-3 text-left">Requester</th>
                    <th class="px-4 py-3 text-right">PR Total</th>
                    <th class="px-4 py-3 text-right">PO Total</th>
                    <th class="px-4 py-3 text-left">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($approvedPrs as $pr)
                    <tr>
                        <td class="px-4 py-3 font-mono">{{ $pr->number }}</td>
                        <td class="px-4 py-3">{{ $pr->title }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $pr->requester->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$pr->total, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ $pr->rfq?->purchaseOrder ? '$'.number_format((float)$pr->rfq->purchaseOrder->total, 2) : '—' }}
                        </td>
                        <td class="px-4 py-3"><x-status-badge :status="$pr->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No approved requisitions for this quarter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
