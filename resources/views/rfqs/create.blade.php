@extends('layouts.app')

@section('title', "Create RFQ from {$requisition->number}")
@section('header', "RFQ Builder — {$requisition->number}")

@section('content')
@php
    $defaultDeadline = now(auth()->user()->organization->timezone ?? 'UTC')->addDays(3)->format('Y-m-d\TH:i');
@endphp
<form method="POST" action="{{ route('rfqs.store', $requisition) }}" class="space-y-6"
      x-data="{ selected: @js(old('vendor_ids', [])).map(Number), toggle(id) { id = Number(id); this.selected = this.selected.includes(id) ? this.selected.filter(i => i !== id) : [...this.selected, id]; } }">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-md p-6 space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">RFQ Title</label>
                <input type="text" name="title" value="{{ old('title', $requisition->title) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Technical Specifications</label>
                <textarea name="specifications" rows="3" placeholder="Warranty, compliance, packaging, or technical criteria..." class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('specifications') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Bid Deadline ({{ auth()->user()->organization->timezone }})
                    </label>
                    <input type="datetime-local" name="deadline_at" value="{{ old('deadline_at', $defaultDeadline) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-[11px] text-slate-500">Must be at least 24 hours in the future.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Delivery Terms</label>
                    <input type="text" name="delivery_terms" value="{{ old('delivery_terms', 'DDP Warehouse — Net 30') }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">PR Line Items Copied to RFQ</h3>
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 text-left">Item</th>
                            <th class="px-3 py-2 text-left">Specs</th>
                            <th class="px-3 py-2 text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($requisition->items as $item)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $item->description }}</td>
                                <td class="px-3 py-2 text-slate-500">{{ $item->specifications ?: '—' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $item->quantity }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-md p-6 space-y-4 h-fit">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">Invite KYC-Verified Vendors</h3>
                <span class="text-xs font-medium px-2 py-0.5 rounded border" :class="selected.length >= 3 && selected.length <= 5 ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'">
                    <span x-text="selected.length"></span> / 3–5 selected
                </span>
            </div>
            <p class="text-xs text-slate-500">Only KYC-verified vendors for your organization appear below. Select between 3 and 5 vendors.</p>

            <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                @forelse($verifiedVendors as $vendor)
                    <label class="flex items-start gap-2.5 p-2.5 rounded border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs">
                        <input type="checkbox" name="vendor_ids[]" value="{{ $vendor->id }}"
                               :checked="selected.includes({{ $vendor->id }})"
                               @change="toggle({{ $vendor->id }})"
                               class="mt-0.5 rounded border-slate-300">
                        <div>
                            <div class="font-medium text-slate-900">{{ $vendor->company_name }}</div>
                            <div class="text-slate-500">{{ $vendor->email }}</div>
                        </div>
                    </label>
                @empty
                    <p class="text-xs text-rose-700">No KYC-verified vendors available. Ask Org Admin to verify at least 3 vendors.</p>
                @endforelse
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-700 pt-2">
                <input type="checkbox" name="publish" value="1" checked class="rounded border-slate-300">
                Publish immediately &amp; notify invited vendors
            </label>

            <button type="submit" :disabled="selected.length < 3 || selected.length > 5"
                    class="w-full py-2.5 px-4 bg-[#14213D] disabled:opacity-40 text-white text-sm font-medium rounded cursor-pointer">
                Create &amp; Send RFQ
            </button>
        </div>
    </div>
</form>
@endsection
