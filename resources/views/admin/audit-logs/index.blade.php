@extends('layouts.app')

@section('title', 'Audit Log')
@section('header', 'Append-Only Organization Audit Log')

@section('content')
<form method="GET" class="bg-white border border-slate-200 rounded-md p-4 mb-4 grid grid-cols-1 sm:grid-cols-5 gap-3 text-sm">
    <select name="user_id" class="rounded border border-slate-300 px-3 py-1.5">
        <option value="">All users</option>
        @foreach($users as $u)
            <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
        @endforeach
    </select>
    <input type="text" name="event" value="{{ request('event') }}" placeholder="Event (e.g. rfq.awarded)" class="rounded border border-slate-300 px-3 py-1.5">
    <input type="text" name="record_type" value="{{ request('record_type') }}" placeholder="Record type (e.g. Rfq)" class="rounded border border-slate-300 px-3 py-1.5">
    <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded border border-slate-300 px-3 py-1.5">
    <div class="flex gap-2">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded border border-slate-300 px-3 py-1.5 w-full">
        <button type="submit" class="px-3 py-1.5 bg-[#14213D] text-white rounded cursor-pointer">Filter</button>
    </div>
</form>

<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-xs">
        <thead class="bg-slate-50 uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">Timestamp (UTC)</th>
                <th class="px-4 py-3 text-left">Actor</th>
                <th class="px-4 py-3 text-left">Event</th>
                <th class="px-4 py-3 text-left">Record</th>
                <th class="px-4 py-3 text-left">Old Values</th>
                <th class="px-4 py-3 text-left">New Values</th>
                <th class="px-4 py-3 text-left">IP</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($logs as $log)
                <tr class="align-top hover:bg-slate-50">
                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                    <td class="px-4 py-3 font-medium text-slate-800">{{ $log->user?->name ?? "{$log->actor_type}#{$log->actor_id}" }}</td>
                    <td class="px-4 py-3 font-mono text-slate-900">{{ $log->event }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                    <td class="px-4 py-3 font-mono text-[11px] text-rose-800 max-w-xs break-all">{{ $log->old_values ? json_encode($log->old_values) : '—' }}</td>
                    <td class="px-4 py-3 font-mono text-[11px] text-emerald-800 max-w-xs break-all">{{ $log->new_values ? json_encode($log->new_values) : '—' }}</td>
                    <td class="px-4 py-3 font-mono text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No audit log entries match your filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
