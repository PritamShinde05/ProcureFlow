@extends('layouts.app')

@section('title', "Review {$requisition->number}")
@section('header', "Review Requisition {$requisition->number}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $requisition->title }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Department: {{ $requisition->department->name }} · Requester: {{ $requisition->requester->name }}</p>
                </div>
                <x-status-badge :status="$requisition->status" />
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 text-sm text-slate-700">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Justification</div>
                {{ $requisition->justification }}
            </div>

            <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded text-xs space-y-2">
                <div class="flex justify-between">
                    <span>Department Quarterly Budget (Q{{ $budget['fiscal_quarter'] }} {{ $budget['fiscal_year'] }})</span>
                    <span class="font-medium tabular-nums">${{ number_format((float)$budget['quarterly_budget'], 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Already Committed (Reserved + POs)</span>
                    <span class="tabular-nums">${{ number_format((float)$budget['committed'], 2) }}</span>
                </div>
                <div class="flex justify-between font-semibold text-slate-900">
                    <span>Remaining Available</span>
                    <span class="tabular-nums">${{ number_format((float)$budget['remaining'], 2) }}</span>
                </div>
                <div class="w-full h-2 bg-slate-200 rounded overflow-hidden">
                    <div class="h-full bg-[#14213D]" style="width: {{ $budget['utilization_pct'] }}%"></div>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Item</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">Est. Unit Price</th>
                        <th class="px-4 py-3 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($requisition->items as $item)
                        <tr>
                            <td class="px-4 py-3">{{ $item->description }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$item->est_unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr>
                        <td colspan="3" class="px-4 py-3 text-right font-semibold">PR Total</td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums">${{ number_format((float)$requisition->total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-md p-6 h-fit space-y-5">
        <h3 class="text-sm font-semibold text-slate-900">Approval Decision</h3>

        @can('approve', $requisition)
            <form method="POST" action="{{ route('approvals.approve', $requisition) }}" onsubmit="return confirm('Approve this requisition and reserve budget?');">
                @csrf
                <button type="submit" class="w-full py-2.5 px-4 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium rounded cursor-pointer">
                    Approve &amp; Reserve Budget
                </button>
            </form>

            <form method="POST" action="{{ route('approvals.reject', $requisition) }}" class="pt-4 border-t border-slate-200 space-y-3">
                @csrf
                <label class="block text-xs font-semibold uppercase tracking-wider text-rose-700">Rejection Reason (Required)</label>
                <textarea name="rejection_reason" rows="3" required placeholder="Provide a clear reason for declining..." class="block w-full rounded border border-rose-300 px-3 py-2 text-sm"></textarea>
                <button type="submit" class="w-full py-2 px-4 bg-rose-700 hover:bg-rose-800 text-white text-sm font-medium rounded cursor-pointer">
                    Reject Requisition
                </button>
            </form>
        @else
            <p class="text-xs text-slate-500">You cannot decide on this requisition (either already decided, outside your authority threshold, or you are the requester).</p>
        @endcan
    </div>
</div>
@endsection
