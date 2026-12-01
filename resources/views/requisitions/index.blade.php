@extends('layouts.app')

@section('title', 'Purchase Requisitions')
@section('header', 'Purchase Requisitions')

@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search PR number or title..." class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
        <select name="status" class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
            <option value="">All statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white text-sm rounded cursor-pointer">Filter</button>
    </form>

    @can('create', \App\Models\PurchaseRequisition::class)
        <a href="{{ route('requisitions.create') }}" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded">+ New Requisition</a>
    @endcan
</div>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Number</th>
                <th class="px-4 py-3 text-left">Title</th>
                <th class="px-4 py-3 text-left">Department</th>
                <th class="px-4 py-3 text-left">Requester</th>
                <th class="px-4 py-3 text-left">Approver</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($requisitions as $pr)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium text-slate-900">{{ $pr->number }}</td>
                    <td class="px-4 py-3 text-slate-800">{{ $pr->title }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->department->name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->requester->name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->approver?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$pr->total, 2) }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$pr->status" /></td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('requisitions.show', $pr) }}" class="text-xs font-medium text-[#14213D] hover:underline">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-xs text-slate-500">No purchase requisitions found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $requisitions->links() }}</div>
@endsection
