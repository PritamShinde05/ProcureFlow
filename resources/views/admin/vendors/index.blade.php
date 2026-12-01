@extends('layouts.app')

@section('title', 'Vendors & KYC')
@section('header', 'Organization Vendors & KYC Verification')

@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search company or email..." class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
        <select name="kyc_status" class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
            <option value="">All KYC statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" @selected(request('kyc_status') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white text-sm rounded cursor-pointer">Filter</button>
    </form>

    <a href="{{ route('admin.vendors.invite') }}" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded">+ Invite Vendor</a>
</div>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Company</th>
                <th class="px-4 py-3 text-left">Contact / Email</th>
                <th class="px-4 py-3 text-left">Documents</th>
                <th class="px-4 py-3 text-left">KYC Status</th>
                <th class="px-4 py-3 text-left">Verified At</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($vendors as $ov)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $ov->vendor->company_name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $ov->vendor->contact_name }} ({{ $ov->vendor->email }})</td>
                    <td class="px-4 py-3 text-slate-600">{{ $ov->kycDocuments->count() }} files</td>
                    <td class="px-4 py-3"><x-status-badge :status="$ov->kyc_status" /></td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $ov->verified_at?->format('Y-m-d') ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.vendors.show', $ov) }}" class="text-xs font-medium text-[#14213D] hover:underline">Review KYC</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No vendors linked to this organization yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $vendors->links() }}</div>
@endsection
