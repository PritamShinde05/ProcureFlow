@extends('layouts.app')

@section('title', 'Failed Queue Jobs')
@section('header', 'Failed Background Queue Jobs')

@section('content')
<div class="bg-white border border-slate-200 rounded-md overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-xs">
        <thead class="bg-slate-50 uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3 text-left">UUID</th>
                <th class="px-4 py-3 text-left">Queue</th>
                <th class="px-4 py-3 text-left">Failed At</th>
                <th class="px-4 py-3 text-left">Exception</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($failedJobs as $job)
                <tr class="align-top">
                    <td class="px-4 py-3 font-mono">{{ $job->uuid }}</td>
                    <td class="px-4 py-3">{{ $job->queue }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $job->failed_at }}</td>
                    <td class="px-4 py-3 font-mono text-rose-700 max-w-md truncate">{{ \Illuminate\Support\Str::limit($job->exception, 180) }}</td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.failed-jobs.retry', $job->uuid) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1 bg-[#14213D] text-white rounded cursor-pointer">Retry Job</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No failed jobs in queue.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $failedJobs->links() }}</div>
@endsection
