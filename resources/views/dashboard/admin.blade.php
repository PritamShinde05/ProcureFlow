@extends('layouts.app')

@section('title', 'Org Admin Dashboard')
@section('header', 'Organization Administration Overview')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Pending Vendor KYC</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $pendingKycCount }}</div>
        <a href="{{ route('admin.vendors.index', ['kyc_status' => 'PENDING']) }}" class="mt-2 inline-block text-xs font-medium text-slate-700 hover:underline">Review KYC queue &rarr;</a>
    </div>

    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Held Vendor Invoices</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-amber-700">{{ $heldInvoiceCount }}</div>
        <a href="{{ route('invoices.index', ['status' => 'DISCREPANCY_HOLD']) }}" class="mt-2 inline-block text-xs font-medium text-slate-700 hover:underline">View discrepancy holds &rarr;</a>
    </div>

    <div class="bg-white border border-slate-200 rounded-md p-4">
        <div class="text-xs uppercase tracking-wider text-slate-500">Active Departments</div>
        <div class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $departments->count() }}</div>
        <a href="{{ route('admin.departments.index') }}" class="mt-2 inline-block text-xs font-medium text-slate-700 hover:underline">Manage budgets &amp; limits &rarr;</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Department Quarterly Budget Usage</h2>
            <a href="{{ route('admin.departments.index') }}" class="text-xs text-slate-600 hover:underline">Manage</a>
        </div>
        <div class="p-5 space-y-4">
            @forelse($departments as $entry)
                @php($dept = $entry['department'])
                @php($b = $entry['budget'])
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-medium text-slate-800">{{ $dept->name }} (Q{{ $b['fiscal_quarter'] }} {{ $b['fiscal_year'] }})</span>
                        <span class="tabular-nums text-slate-600">${{ number_format((float)$b['committed'], 2) }} / ${{ number_format((float)$b['quarterly_budget'], 2) }}</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded overflow-hidden">
                        <div class="h-full {{ $b['utilization_pct'] > 85 ? 'bg-amber-600' : 'bg-[#14213D]' }}" style="width: {{ $b['utilization_pct'] }}%"></div>
                    </div>
                    <div class="mt-1 flex justify-between text-[11px] text-slate-500 tabular-nums">
                        <span>Reserved PRs: ${{ number_format((float)$b['reserved'], 2) }} | POs: ${{ number_format((float)$b['spent'], 2) }}</span>
                        <span>Remaining: ${{ number_format((float)$b['remaining'], 2) }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">No departments configured yet.</p>
            @endforelse
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Recent Organization Activity</h2>
            <a href="{{ route('admin.audit-logs.index') }}" class="text-xs text-slate-600 hover:underline">Full Audit Log</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($recentActivity as $log)
                <div class="px-5 py-3 text-xs flex items-center justify-between gap-4">
                    <div>
                        <span class="font-mono font-medium text-slate-800">{{ $log->event }}</span>
                        <span class="text-slate-500">by {{ $log->user?->name ?? $log->actor_type }}</span>
                    </div>
                    <div class="text-slate-400 whitespace-nowrap">{{ $log->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <div class="px-5 py-6 text-xs text-slate-500">No audit records yet.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection
