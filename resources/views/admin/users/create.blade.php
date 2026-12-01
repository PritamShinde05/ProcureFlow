@extends('layouts.app')

@section('title', 'Create User')
@section('header', 'Create Organization User')

@section('content')
<div class="max-w-lg bg-white border border-slate-200 rounded-md p-6">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Full Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Work Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Role</label>
            <select name="role" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                @foreach($roles as $r)
                    <option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }} ({{ $r->value }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Department (required for Employee / Dept Approver)</label>
            <select name="department_id" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                <option value="">— Organization-wide —</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(old('department_id') == $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Temporary Password</label>
            <input type="password" name="password" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Create User</button>
            <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
</div>
@endsection
