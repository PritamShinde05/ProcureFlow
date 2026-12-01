@extends('layouts.app')

@section('title', 'My Profile')
@section('header', 'Profile & Notification Preferences')

@section('content')
<div class="max-w-xl bg-white border border-slate-200 rounded-md p-6">
    <div class="mb-5 pb-4 border-b border-slate-200 flex items-center justify-between">
        <div>
            <div class="text-xs uppercase tracking-wider text-slate-500">Assigned Role (Read-Only)</div>
            <div class="mt-1"><x-status-badge :status="$user->role" /></div>
        </div>
        <div class="text-right text-xs text-slate-500">
            <div>{{ $user->email }}</div>
            @if($user->department)
                <div>Dept: {{ $user->department->name }}</div>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Full Name</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="pt-2">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="email_enabled" value="1" @checked($user->wantsEmailNotification()) class="rounded border-slate-300">
                Receive workflow email notifications
            </label>
        </div>

        <div class="pt-3 border-t border-slate-200">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">New Password (leave blank to keep current)</label>
            <input type="password" name="password" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Confirm New Password</label>
            <input type="password" name="password_confirmation" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>

        <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">
            Save Profile
        </button>
    </form>
</div>
@endsection
