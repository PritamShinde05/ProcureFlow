@extends('layouts.app')

@section('title', 'Edit User')
@section('header', "Edit User: {$user->name}")

@section('content')
<div class="max-w-lg bg-white border border-slate-200 rounded-md p-6">
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Full Name</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Role</label>
            <select name="role" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                @foreach($roles as $r)
                    <option value="{{ $r->value }}" @selected(old('role', $user->role->value) === $r->value)>{{ $r->label() }} ({{ $r->value }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Department</label>
            <select name="department_id" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                <option value="">— Organization-wide —</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(old('department_id', $user->department_id) == $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300">
                Account Active
            </label>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Reset Password (optional)</label>
            <input type="password" name="password" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Save Changes</button>
    </form>
</div>
@endsection
