@extends('layouts.app')

@section('title', 'Edit Department')
@section('header', "Department: {$department->name}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white border border-slate-200 rounded-md p-6">
        <div class="mb-4 p-3 rounded bg-slate-50 border border-slate-200 text-xs flex justify-between tabular-nums">
            <span>Q{{ $budget['fiscal_quarter'] }} {{ $budget['fiscal_year'] }} Remaining:</span>
            <span class="font-semibold text-slate-900">${{ number_format((float)$budget['remaining'], 2) }}</span>
        </div>

        <form method="POST" action="{{ route('admin.departments.update', $department) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Department Name</label>
                <input type="text" name="name" value="{{ old('name', $department->name) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Code</label>
                <input type="text" name="code" value="{{ old('code', $department->code) }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Quarterly Budget ($)</label>
                <input type="number" step="0.01" min="0" name="quarterly_budget" value="{{ old('quarterly_budget', $department->quarterly_budget) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Approval Threshold ($)</label>
                <input type="number" step="0.01" min="0" name="approval_threshold" value="{{ old('approval_threshold', $department->approval_threshold) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums">
            </div>
            <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Update Department</button>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-md">
        <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Edit History</div>
        <div class="divide-y divide-slate-100">
            @forelse($editHistory as $log)
                <div class="p-4 text-xs">
                    <div class="flex justify-between text-slate-500">
                        <span class="font-medium text-slate-800">{{ $log->event }} by {{ $log->user?->name ?? 'System' }}</span>
                        <span>{{ $log->created_at->format('Y-m-d H:i') }} UTC</span>
                    </div>
                    <div class="mt-1 font-mono text-[11px] text-slate-600">
                        New: {{ json_encode($log->new_values) }}
                    </div>
                </div>
            @empty
                <div class="p-6 text-xs text-slate-500">No edit history recorded.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
