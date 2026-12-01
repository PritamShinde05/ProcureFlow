@extends('layouts.app')

@section('title', "Edit {$requisition->number}")
@section('header', "Edit Draft Requisition: {$requisition->number}")

@section('content')
@php
    $initialItems = old('items', $requisition->items->map(fn($i) => [
        'description' => $i->description,
        'specifications' => $i->specifications ?? '',
        'quantity' => $i->quantity,
        'est_unit_price' => (string) $i->est_unit_price,
    ])->values()->all());
@endphp

<div x-data="requisitionForm(@js(array_values($initialItems)), {{ $budget['remaining'] }}, {{ $requisition->department->approval_threshold }})" class="space-y-6">
    <div class="bg-white border border-slate-200 rounded-md p-4 flex flex-wrap justify-between text-sm">
        <div>Remaining Department Budget: <strong class="tabular-nums">${{ number_format((float)$budget['remaining'], 2) }}</strong></div>
        <div>Routing: <strong x-text="routingTarget"></strong></div>
    </div>

    <form method="POST" action="{{ route('requisitions.update', $requisition) }}" class="bg-white border border-slate-200 rounded-md p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Requisition Title</label>
            <input type="text" name="title" value="{{ old('title', $requisition->title) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Business Justification</label>
            <textarea name="justification" rows="2" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('justification', $requisition->justification) }}</textarea>
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Line Items</h3>
                <button type="button" @click="addItem()" class="px-3 py-1 text-xs font-medium border border-slate-300 rounded cursor-pointer">+ Add Line Item</button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-slate-50 border border-slate-200 rounded items-end">
                        <div class="md:col-span-4">
                            <label class="block text-[11px] font-medium text-slate-600">Description</label>
                            <input type="text" :name="`items[${index}][description]`" x-model="item.description" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-medium text-slate-600">Specifications</label>
                            <input type="text" :name="`items[${index}][specifications]`" x-model="item.specifications" class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Qty</label>
                            <input type="number" min="1" :name="`items[${index}][quantity]`" x-model="item.quantity" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-600">Est. Unit Price ($)</label>
                            <input type="number" step="0.01" min="0.01" :name="`items[${index}][est_unit_price]`" x-model="item.est_unit_price" required class="mt-1 block w-full rounded border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div class="md:col-span-1 flex items-center justify-end gap-2">
                            <span class="text-xs font-medium tabular-nums" x-text="'$' + formatMoney(lineTotal(item))"></span>
                            <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="text-xs text-rose-600 hover:underline cursor-pointer">Remove</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
            <div class="text-sm">Total: <strong class="text-lg tabular-nums" x-text="'$' + formatMoney(grandTotal)"></strong></div>
            <div class="flex gap-3">
                <button type="submit" name="action" value="draft" class="px-4 py-2 border border-slate-300 bg-white text-sm font-medium rounded cursor-pointer">Save Draft</button>
                <button type="submit" name="action" value="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Submit for Approval</button>
            </div>
        </div>
    </form>
</div>
@endsection
