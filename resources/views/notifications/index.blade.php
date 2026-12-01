@extends('layouts.app')

@section('title', 'Notifications')
@section('header', 'Notifications')

@section('content')
<div class="mb-4 flex justify-end">
    <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="px-3 py-1.5 text-xs font-medium border border-slate-300 bg-white rounded hover:bg-slate-50 cursor-pointer">
            Mark all as read
        </button>
    </form>
</div>

<div class="bg-white border border-slate-200 rounded-md divide-y divide-slate-100">
    @forelse($notifications as $notification)
        <div class="p-4 flex items-center justify-between gap-4 {{ $notification->read_at ? 'bg-white' : 'bg-amber-50/40' }}">
            <div>
                <div class="text-sm font-medium text-slate-900">{{ $notification->data['title'] ?? 'Notification' }}</div>
                <div class="text-xs text-slate-600 mt-0.5">{{ $notification->data['body'] ?? '' }}</div>
                <div class="text-[11px] text-slate-400 mt-1">{{ $notification->created_at->diffForHumans() }}</div>
            </div>
            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#14213D] text-white rounded cursor-pointer">
                    Open Record
                </button>
            </form>
        </div>
    @empty
        <div class="p-8 text-center text-xs text-slate-500">No notifications yet.</div>
    @endforelse
</div>

<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
