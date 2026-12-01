@extends('layouts.app')

@section('title', 'Approved PRs for Sourcing')
@section('header', 'Approved Purchase Requisitions Ready for RFQ')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">PR #</th>
                <th class="px-4 py-3 text-left">Title</th>
                <th class="px-4 py-3 text-left">Department</th>
                <th class="px-4 py-3 text-left">Requester</th>
                <th class="px-4 py-3 text-right">Items</th>
                <th class="px-4 py-3 text-right">Est. Total</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($approvedPrs as $pr)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-mono font-medium">{{ $pr->number }}</td>
                    <td class="px-4 py-3">{{ $pr->title }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->department->name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $pr->requester->name }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $pr->items->count() }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium">${{ number_format((float)$pr->total, 2) }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('rfqs.create', $pr) }}" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded">Convert to RFQ</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">All approved PRs have been sourced.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $approvedPrs->links() }}</div>
@endsection
