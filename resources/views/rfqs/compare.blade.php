@extends('layouts.app')

@section('title', "Compare Bids — {$rfq->number}")
@section('header', "Bid Comparison Matrix — {$rfq->number}")

@section('content')
@php($quotes = $matrix['quotes'])

@if($quotes->isEmpty())
    <x-empty-state title="No quotes received before deadline" description="You may extend the deadline once or cancel this RFQ from the RFQ detail screen." />
@else
    <div class="bg-white border border-slate-200 rounded-md overflow-x-auto mb-6">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Line Item (Qty)</th>
                    @foreach($quotes as $q)
                        <th class="px-4 py-3 text-right">
                            <div class="font-semibold text-slate-900">{{ $q->vendor->company_name }}</div>
                            <div class="mt-1 flex justify-end gap-1">
                                @if($q->id === $matrix['lowest_quote_id'])
                                    <span class="px-1.5 py-0.5 text-[10px] rounded bg-emerald-100 text-emerald-900 border border-emerald-300">Lowest Cost</span>
                                @endif
                                @if($q->id === $matrix['fastest_quote_id'])
                                    <span class="px-1.5 py-0.5 text-[10px] rounded bg-sky-100 text-sky-900 border border-sky-300">Fastest Delivery</span>
                                @endif
                            </div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rfq->purchaseRequisition->items as $prItem)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $prItem->description }} <span class="text-xs text-slate-500">({{ $prItem->quantity }} units)</span>
                        </td>
                        @foreach($quotes as $q)
                            @php($qi = $q->items->firstWhere('pr_item_id', $prItem->id))
                            <td class="px-4 py-3 text-right tabular-nums">
                                @if($qi)
                                    <div>${{ number_format((float)$qi->unit_price, 2) }} / unit</div>
                                    <div class="text-xs text-slate-500">Line: ${{ number_format((float)$qi->line_total, 2) }}</div>
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="bg-slate-50 font-semibold">
                    <td class="px-4 py-3">Total Bid Cost</td>
                    @foreach($quotes as $q)
                        <td class="px-4 py-3 text-right tabular-nums text-base {{ $q->id === $matrix['lowest_quote_id'] ? 'text-emerald-800' : 'text-slate-900' }}">
                            ${{ number_format((float)$q->total, 2) }}
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="px-4 py-3 text-slate-600">Delivery Lead Time</td>
                    @foreach($quotes as $q)
                        <td class="px-4 py-3 text-right tabular-nums {{ $q->id === $matrix['fastest_quote_id'] ? 'font-semibold text-sky-800' : 'text-slate-700' }}">
                            {{ $q->delivery_days }} days
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="px-4 py-3 text-slate-600">Vendor Notes</td>
                    @foreach($quotes as $q)
                        <td class="px-4 py-3 text-right text-xs text-slate-600">{{ $q->notes ?: '—' }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>

    @can('award', $rfq)
        <div class="bg-white border border-slate-200 rounded-md p-6"
             x-data="{ selectedQuoteId: {{ $matrix['lowest_quote_id'] ?? $quotes->first()->id }}, lowestId: {{ $matrix['lowest_quote_id'] ?? 0 }}, isSingleBid: {{ $matrix['is_single_bid'] ? 'true' : 'false' }} }">
            <h3 class="text-sm font-semibold text-slate-900 mb-3">Award Bid &amp; Generate Purchase Order</h3>
            <form method="POST" action="{{ route('rfqs.award', $rfq) }}" class="space-y-4" onsubmit="return confirm('Confirm atomic award? This will mark the winning quote, mark others lost, and create the Purchase Order.');">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach($quotes as $q)
                        <label class="p-3 rounded border cursor-pointer flex items-start gap-2.5 text-sm"
                               :class="Number(selectedQuoteId) === {{ $q->id }} ? 'border-[#14213D] bg-slate-50' : 'border-slate-200'">
                            <input type="radio" name="rfq_quote_id" value="{{ $q->id }}" x-model="selectedQuoteId" class="mt-1">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $q->vendor->company_name }}</div>
                                <div class="text-xs tabular-nums text-slate-600">${{ number_format((float)$q->total, 2) }} · {{ $q->delivery_days }} days</div>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Award Justification
                        <span x-show="isSingleBid || Number(selectedQuoteId) !== lowestId" class="text-rose-700">(Required for single-bid or non-lowest award)</span>
                    </label>
                    <textarea name="award_justification" rows="2"
                              :required="isSingleBid || Number(selectedQuoteId) !== lowestId"
                              placeholder="Document why this vendor was selected..."
                              class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('award_justification') }}</textarea>
                </div>

                <button type="submit" class="px-5 py-2.5 bg-[#14213D] hover:bg-slate-800 text-white text-sm font-medium rounded cursor-pointer">
                    Confirm Atomic Award &amp; Issue PO
                </button>
            </form>
        </div>
    @endcan
@endif
@endsection
