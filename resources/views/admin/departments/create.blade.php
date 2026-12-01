@extends('layouts.app')

@section('title', 'Create Department')
@section('header', 'Create Department')

@section('content')
<div class="max-w-lg bg-white border border-slate-200 rounded-md p-6">
    <form method="POST" action="{{ route('admin.departments.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Department Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Code</label>
            <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. ENG" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Quarterly Budget ($)</label>
            <input type="number" step="0.01" min="0" name="quarterly_budget" value="{{ old('quarterly_budget', '50000.00') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Department Approval Threshold ($)</label>
            <input type="number" step="0.01" min="0" name="approval_threshold" value="{{ old('approval_threshold', '5000.00') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums">
            <p class="mt-1 text-xs text-slate-500">PRs above this amount automatically route to the Finance Controller.</p>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Save Department</button>
            <a href="{{ route('admin.departments.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
</div>
@endsection
