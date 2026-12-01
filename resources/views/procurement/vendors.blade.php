@extends('layouts.app')

@section('title', 'Verified Vendors')
@section('header', 'KYC-Verified Vendor Directory')

@section('content')
<form method="GET" class="mb-4 flex gap-2">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search vendor company..." class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
    <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white text-sm rounded cursor-pointer">Search</button>
</form>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Company</th>
                <th class="px-4 py-3 text-left">Contact</th>
                <th class="px-4 py-3 text-left">Rating / Notes</th>
                <th class="px-4 py-3 text-right">Past POs</th>
                <th class="px-4 py-3 text-right">PO Volume</th>
                <th class="px-4 py-3 text-left">Verified On</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($verifiedVendors as $ov)
                @php($stats = $poCounts->get($ov->vendor_id))
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $ov->vendor->company_name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $ov->vendor->contact_name }} ({{ $ov->vendor->email }})</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $ov->rating_notes ?: '—' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $stats->po_count ?? 0 }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)($stats->po_total ?? 0), 2) }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $ov->verified_at?->format('Y-m-d') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No KYC-verified vendors yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $verifiedVendors->links() }}</div>
@endsection
