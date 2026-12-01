@extends('layouts.app')

@section('title', 'Invite Vendor')
@section('header', 'Invite Vendor to Organization')

@section('content')
<div class="max-w-lg bg-white border border-slate-200 rounded-md p-6">
    <form method="POST" action="{{ route('admin.vendors.invite.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Company Name</label>
            <input type="text" name="company_name" value="{{ old('company_name') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Primary Contact Name</label>
            <input type="text" name="contact_name" value="{{ old('contact_name') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Vendor Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Tax ID / GST</label>
                <input type="text" name="tax_id" value="{{ old('tax_id') }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Phone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Business Address</label>
            <textarea name="address" rows="2" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('address') }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">Send Vendor Invitation</button>
            <a href="{{ route('admin.vendors.index') }}" class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
</div>
@endsection
