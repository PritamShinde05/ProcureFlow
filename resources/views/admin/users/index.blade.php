@extends('layouts.app')

@section('title', 'Users & Roles')
@section('header', 'Organization Users & Roles')

@section('content')
<div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email..." class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
        <select name="role" class="rounded border border-slate-300 bg-white px-3 py-1.5 text-sm">
            <option value="">All roles</option>
            @foreach($roles as $r)
                <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white text-sm rounded cursor-pointer">Filter</button>
    </form>

    <a href="{{ route('admin.users.create') }}" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded">+ Create User</a>
</div>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Name</th>
                <th class="px-4 py-3 text-left">Email</th>
                <th class="px-4 py-3 text-left">Role</th>
                <th class="px-4 py-3 text-left">Department</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($users as $u)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $u->name }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $u->email }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$u->role" /></td>
                    <td class="px-4 py-3 text-slate-600">{{ $u->department?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-xs rounded border {{ $u->is_active ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-300' }}">
                            {{ $u->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-3">
                        <a href="{{ route('admin.users.edit', $u) }}" class="text-xs font-medium text-[#14213D] hover:underline">Edit</a>
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-slate-600 hover:text-rose-700 cursor-pointer">
                                    {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $users->links() }}</div>
@endsection
