@extends('layouts.app')

@section('title', 'Departments & Budgets')
@section('header', 'Departments & Quarterly Budgets')

@section('content')
<div class="mb-4 flex justify-end">
    <a href="{{ route('admin.departments.create') }}" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded">
        + Create Department
    </a>
</div>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Department</th>
                <th class="px-4 py-3 text-right">Quarterly Budget</th>
                <th class="px-4 py-3 text-right">Approval Threshold</th>
                <th class="px-4 py-3 text-right">Committed (Reserved + PO)</th>
                <th class="px-4 py-3 text-right">Remaining</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($departments as $dept)
                @php($b = $budgets[$dept->id])
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-medium text-slate-900">
                        {{ $dept->name }}
                        @if($dept->code) <span class="text-xs text-slate-400 font-mono">({{ $dept->code }})</span> @endif
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$dept->quarterly_budget, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$dept->approval_threshold, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">${{ number_format((float)$b['committed'], 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-medium {{ (float)$b['remaining'] <= 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                        ${{ number_format((float)$b['remaining'], 2) }}
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.departments.edit', $dept) }}" class="text-xs font-medium text-[#14213D] hover:underline">Edit / History</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No departments found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $departments->links() }}</div>
@endsection
