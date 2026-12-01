@extends('layouts.vendor')

@section('title', 'Company Profile & KYC')
@section('header', 'Company Profile & KYC Documents')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white border border-slate-200 rounded-md p-6">
        <h2 class="text-sm font-semibold text-slate-900 mb-4">Company Details</h2>
        <form method="POST" action="{{ route('vendor.profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Company Name</label>
                <input type="text" name="company_name" value="{{ old('company_name', $vendor->company_name) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Contact Name</label>
                    <input type="text" name="contact_name" value="{{ old('contact_name', $vendor->contact_name) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Tax ID</label>
                    <input type="text" name="tax_id" value="{{ old('tax_id', $vendor->tax_id) }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $vendor->phone) }}" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Address</label>
                <textarea name="address" rows="2" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('address', $vendor->address) }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="email_enabled" value="1" @checked($vendor->wantsEmailNotification()) class="rounded border-slate-300">
                Receive email notifications
            </label>
            <div class="pt-2 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">New Password</label>
                    <input type="password" name="password" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="px-4 py-2 bg-[#0F3D3E] text-white text-sm font-medium rounded cursor-pointer">Save Profile</button>
        </form>
    </div>

    <div class="space-y-4">
        @foreach($organizationLinks as $ov)
            <div class="bg-white border border-slate-200 rounded-md p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $ov->organization->name }}</h3>
                    <x-status-badge :status="$ov->kyc_status" />
                </div>

                @if($ov->rejection_reason)
                    <div class="p-3 rounded bg-rose-50 border border-rose-200 text-xs text-rose-900">
                        <strong>Rejection Reason:</strong> {{ $ov->rejection_reason }}
                    </div>
                @endif

                <form method="POST" action="{{ route('vendor.kyc.upload', $ov) }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select name="type" required class="rounded border border-slate-300 px-2.5 py-1.5 text-xs">
                            <option value="TAX_CERTIFICATE">Tax Registration Certificate</option>
                            <option value="BUSINESS_LICENSE">Business Incorporation License</option>
                            <option value="BANK_LETTER">Bank Verification Letter</option>
                        </select>
                        <input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs">
                    </div>
                    <button type="submit" class="px-3 py-1.5 bg-[#0F3D3E] text-white text-xs font-medium rounded cursor-pointer">Upload KYC Document</button>
                </form>

                <div class="space-y-1 text-xs">
                    @foreach($ov->kycDocuments as $doc)
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span>{{ $doc->type }}: {{ $doc->original_filename }}</span>
                            <span class="text-slate-500">{{ $doc->status->value }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
