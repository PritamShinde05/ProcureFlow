@extends('layouts.app')

@section('title', 'Organization Settings')
@section('header', 'Organization Settings')

@section('content')
<div class="max-w-xl bg-white border border-slate-200 rounded-md p-6">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Organization Name</label>
            <input type="text" name="name" value="{{ old('name', $organization->name) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Timezone</label>
                <select name="timezone" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                    @foreach($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', $organization->timezone) === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Fiscal Quarter Start Month</label>
                <select name="fiscal_quarter_start_month" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected(old('fiscal_quarter_start_month', $organization->fiscal_quarter_start_month) == $m)>
                            {{ \Carbon\Carbon::create(null, $m)->format('F') }} (Month {{ $m }})
                        </option>
                    @endfor
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Three-Way Invoice Matching Tolerance (%)</label>
            <input type="number" step="0.01" min="0" max="25" name="matching_tolerance" value="{{ old('matching_tolerance', $organization->matching_tolerance) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm tabular-nums">
            <p class="mt-1 text-xs text-slate-500">Default is 2.00%. Applied separately to quantity and unit price.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Procurement Contact Email</label>
            <input type="email" name="contact_email" value="{{ old('contact_email', $organization->contact_email) }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Address</label>
            <textarea name="address" rows="2" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('address', $organization->address) }}</textarea>
        </div>

        <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Save Organization Settings</button>
    </form>
</div>
@endsection
