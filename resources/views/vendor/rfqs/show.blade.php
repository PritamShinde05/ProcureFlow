@extends('layouts.vendor')

@section('title', $rfq->number)
@section('header', "RFQ {$rfq->number} — {$rfq->title}")

@section('content')
@php($orgTz = $rfq->organization->timezone ?? 'UTC')
@php($isOpen = $rfq->status === \App\Enums\RfqStatus::OPEN && !$rfq->isPastDeadline())

<div class="bg-white border border-slate-200 rounded-md p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="text-xs text-slate-500">Buyer: <strong>{{ $rfq->organization->name }}</strong> · RFQ {{ $rfq->number }}</div>
            <h2 class="text-lg font-semibold text-slate-900 mt-1">{{ $rfq->title }}</h2>
            <p class="text-xs text-slate-600 mt-1">
                Deadline: <strong>{{ $rfq->deadline_at->copy()->setTimezone($orgTz)->format('Y-m-d H:i') }} {{ $orgTz }}</strong>
                @if($isOpen)
                    (<span x-data="countdown('{{ $rfq->deadline_at->toIso8601String() }}')" x-text="label" class="text-sky-700 font-medium"></span>)
                @endif
            </p>
        </div>
        <x-status-badge :status="$rfq->status" />
    </div>

    @if($rfq->specifications || $rfq->delivery_terms)
        <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-700">
            <div><strong>Specifications:</strong> {{ $rfq->specifications ?: 'Standard' }}</div>
            <div><strong>Delivery Terms:</strong> {{ $rfq->delivery_terms ?: 'Standard' }}</div>
        </div>
    @endif
</div>

<form method="POST" action="{{ route('vendor.rfqs.quote', $rfq) }}" class="bg-white border border-slate-200 rounded-md p-6 space-y-5">
    @csrf
    @method('PUT')

    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold text-slate-900">Your Sealed Bid Submission</h3>
        @if(!$isOpen)
            <span class="px-2.5 py-1 text-xs rounded bg-slate-100 text-slate-700 border border-slate-300">Locked — Deadline Passed</span>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Item</th>
                    <th class="px-4 py-3 text-left">Specifications</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3 text-right">Your Unit Price ($)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rfq->purchaseRequisition->items as $idx => $item)
                    @php($existing = $myQuote?->items->firstWhere('pr_item_id', $item->id))
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $item->description }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item->specifications ?: '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                        <td class="px-4 py-3 text-right">
                            <input type="hidden" name="items[{{ $idx }}][pr_item_id]" value="{{ $item->id }}">
                            <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][unit_price]"
                                   value="{{ old("items.{$idx}.unit_price", $existing?->unit_price) }}"
                                   @disabled(!$isOpen) required
                                   class="w-32 rounded border border-slate-300 px-2.5 py-1.5 text-right text-sm tabular-nums disabled:bg-slate-100">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Delivery Lead Time (Days)</label>
            <input type="number" min="1" name="delivery_days" value="{{ old('delivery_days', $myQuote?->delivery_days ?? 7) }}" @disabled(!$isOpen) required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums disabled:bg-slate-100">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Quote Validity (Days)</label>
            <input type="number" min="1" name="validity_days" value="{{ old('validity_days', $myQuote?->validity_days ?? 30) }}" @disabled(!$isOpen) required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums disabled:bg-slate-100">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Notes / Warranty</label>
            <input type="text" name="notes" value="{{ old('notes', $myQuote?->notes) }}" @disabled(!$isOpen) class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
        </div>
    </div>

    @if($isOpen)
        <div class="flex items-center justify-between pt-3 border-t border-slate-200">
            <p class="text-xs text-slate-500">Your quote stays sealed and encrypted from buyers until {{ $rfq->deadline_at->copy()->setTimezone($orgTz)->format('M d, Y H:i') }} {{ $orgTz }}.</p>
            <button type="submit" class="px-5 py-2 bg-[#0F3D3E] hover:bg-teal-900 text-white text-sm font-medium rounded cursor-pointer">
                {{ $myQuote ? 'Update Sealed Quote' : 'Submit Sealed Quote' }}
            </button>
        </div>
    @endif
</form>
@endsection
