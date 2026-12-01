@extends('layouts.app')

@section('title', $requisition->number)
@section('header', "Requisition {$requisition->number}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="text-xs font-mono text-slate-500">{{ $requisition->number }} · Q{{ $requisition->fiscal_quarter }} {{ $requisition->fiscal_year }}</div>
                    <h2 class="text-lg font-semibold text-slate-900 mt-1">{{ $requisition->title }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Department: {{ $requisition->department->name }} · Requester: {{ $requisition->requester->name }}</p>
                </div>
                <x-status-badge :status="$requisition->status" />
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100 text-sm text-slate-700">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Justification</div>
                {{ $requisition->justification }}
            </div>

            @if($requisition->rejection_reason)
                <div class="mt-4 p-3 rounded bg-rose-50 border border-rose-200 text-xs text-rose-900">
                    <strong>Rejection Reason:</strong> {{ $requisition->rejection_reason }}
                </div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Item</th>
                        <th class="px-4 py-3 text-left">Specifications</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">Est. Unit Price</th>
                        <th class="px-4 py-3 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($requisition->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->description }}</td>
                            <td class="px-4 py-3 text-slate-600 text-xs">{{ $item->specifications ?: '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$item->est_unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50">
                    <tr>
                        <td colspan="4" class="px-4 py-3 text-right text-xs font-semibold uppercase text-slate-600">Estimated Total</td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">${{ number_format((float)$requisition->total, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-5 text-sm space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Approval Timeline</h3>
            <div class="text-xs space-y-2">
                <div>Created: <span class="text-slate-700">{{ $requisition->created_at->format('Y-m-d H:i') }} UTC</span></div>
                <div>Submitted: <span class="text-slate-700">{{ $requisition->submitted_at?->format('Y-m-d H:i').' UTC' ?? 'Not submitted' }}</span></div>
                <div>Assigned Approver: <span class="text-slate-700 font-medium">{{ $requisition->approver?->name ?? 'Pending assignment' }}</span></div>
                <div>Decision Date: <span class="text-slate-700">{{ $requisition->decided_at?->format('Y-m-d H:i').' UTC' ?? 'Pending' }}</span></div>
            </div>

            @if($requisition->rfq)
                <div class="pt-3 border-t border-slate-200 text-xs space-y-1">
                    <div class="font-semibold text-slate-700">Linked Sourcing Status</div>
                    <div>RFQ: {{ $requisition->rfq->number }} (<x-status-badge :status="$requisition->rfq->status" />)</div>
                    @if($requisition->rfq->purchaseOrder)
                        <div>PO: {{ $requisition->rfq->purchaseOrder->number }} (<x-status-badge :status="$requisition->rfq->purchaseOrder->status" />)</div>
                    @endif
                </div>
            @endif

            <div class="pt-3 border-t border-slate-200 flex flex-wrap gap-2">
                @can('update', $requisition)
                    <a href="{{ route('requisitions.edit', $requisition) }}" class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded">Edit Draft</a>
                @endcan
                @can('submit', $requisition)
                    <form method="POST" action="{{ route('requisitions.submit', $requisition) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded cursor-pointer">Submit for Approval</button>
                    </form>
                @endcan
                @can('cancel', $requisition)
                    <form method="POST" action="{{ route('requisitions.cancel', $requisition) }}" onsubmit="return confirm('Cancel this requisition? Any reserved budget will be released.');">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-xs font-medium border border-rose-300 text-rose-700 rounded cursor-pointer">Cancel PR</button>
                    </form>
                @endcan
                @can('create', \App\Models\Rfq::class)
                    @if($requisition->status === \App\Enums\PrStatus::APPROVED && !$requisition->rfq)
                        <a href="{{ route('rfqs.create', $requisition) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Convert to RFQ</a>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
