@extends('layouts.app')

@section('title', 'New Purchase Requisition')
@section('header', 'New Purchase Requisition')

@section('content')
@php
    $initialItems = old('items', [['description' => '', 'specifications' => '', 'quantity' => 1, 'est_unit_price' => '0.00']]);
@endphp

<div x-data="requisitionForm(@js(array_values($initialItems)), {{ $budget['remaining'] }}, {{ $department->approval_threshold }})" class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-white border border-slate-200 rounded-md p-4 text-sm">
        <div>
            <div class="text-xs uppercase tracking-wider text-slate-500">Department (Q{{ $budget['fiscal_quarter'] }} {{ $budget['fiscal_year'] }})</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $department->name }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wider text-slate-500">Remaining Department Budget</div>
            <div class="font-semibold tabular-nums mt-0.5" :class="exceedsBudget ? 'text-rose-700' : 'text-emerald-700'">
                ${{ number_format((float)$budget['remaining'], 2) }}
            </div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wider text-slate-500">Live Routing Prediction</div>
            <div class="font-medium mt-0.5" :class="exceedsBudget ? 'text-rose-700' : 'text-slate-800'" x-text="routingTarget"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('requisitions.store') }}" class="bg-white border border-slate-200 rounded-md p-6 space-y-5">
        @csrf

        <div class="grid grid-cols-1 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Requisition Title</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Engineering Developer Workstations"
                       class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Business Justification</label>
                <textarea name="justification" rows="2" required placeholder="Explain the operational need for this purchase..."
                          class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('justification') }}</textarea>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Line Items</h3>
                <button type="button" @click="addItem()" class="px-3 py-1 text-xs font-medium border border-slate-300 rounded hover:bg-slate-50 cursor-pointer">
                    + Add Line Item
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-slate-50 border border-slate-200 rounded items-end">
                        <div class="md:col-span-4">
                            <label class="block text-[11px] font-medium text-slate-600">Item Description</label>
                            <input type="text" :name="`items[${index}][description]`" x-model="item.description" required
                                   class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-medium text-slate-600">Specifications</label>
                            <input type="text" :name="`items[${index}][specifications]`" x-model="item.specifications"
                                   class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Qty</label>
                            <input type="number" min="1" :name="`items[${index}][quantity]`" x-model="item.quantity" required
                                   class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Est. Unit Price ($)</label>
                            <input type="number" step="0.01" min="0.01" :name="`items[${index}][est_unit_price]`" x-model="item.est_unit_price" required
                                   class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div class="md:col-span-1 flex items-center justify-between md:justify-end gap-2">
                            <span class="text-xs font-medium tabular-nums text-slate-700" x-text="'$' + formatMoney(lineTotal(item))"></span>
                            <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="text-xs text-rose-600 hover:underline cursor-pointer">Remove</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="text-sm">
                <span class="text-slate-500">Estimated Total:</span>
                <span class="ml-1 text-lg font-semibold tabular-nums text-slate-900" x-text="'$' + formatMoney(grandTotal)"></span>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" name="action" value="draft" class="px-4 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-sm font-medium rounded cursor-pointer">
                    Save Draft
                </button>
                <button type="submit" name="action" value="submit" class="px-4 py-2 bg-[#14213D] hover:bg-slate-800 text-white text-sm font-medium rounded cursor-pointer">
                    Submit Requisition
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
