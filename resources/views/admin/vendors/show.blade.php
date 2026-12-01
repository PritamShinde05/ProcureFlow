@extends('layouts.app')

@section('title', 'Vendor KYC Review')
@section('header', "Vendor KYC: {$organizationVendor->vendor->company_name}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-slate-200 rounded-md p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $organizationVendor->vendor->company_name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Contact: {{ $organizationVendor->vendor->contact_name }} · {{ $organizationVendor->vendor->email }} · Tax ID: {{ $organizationVendor->vendor->tax_id ?? 'N/A' }}
                    </p>
                </div>
                <x-status-badge :status="$organizationVendor->kyc_status" />
            </div>

            @if($organizationVendor->verified_at)
                <p class="mt-3 text-xs text-emerald-800">
                    Verified on {{ $organizationVendor->verified_at->format('Y-m-d H:i') }} UTC by {{ $organizationVendor->verifier?->name }}
                </p>
            @endif

            @if($organizationVendor->rejection_reason)
                <div class="mt-3 p-3 rounded bg-rose-50 border border-rose-200 text-xs text-rose-900">
                    <strong>Rejection Reason:</strong> {{ $organizationVendor->rejection_reason }}
                </div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 rounded-md">
            <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Uploaded KYC Documents (Private Storage)</div>
            <div class="divide-y divide-slate-100">
                @forelse($organizationVendor->kycDocuments as $doc)
                    <div class="px-5 py-3 flex items-center justify-between text-sm">
                        <div>
                            <div class="font-medium text-slate-900">{{ $doc->type }} — {{ $doc->original_filename }}</div>
                            <div class="text-xs text-slate-500">Uploaded {{ $doc->created_at->format('Y-m-d H:i') }}</div>
                        </div>
                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('files.kyc', now()->addMinutes(30), ['document' => $doc->id]) }}"
                           class="px-3 py-1.5 text-xs font-medium border border-slate-300 rounded hover:bg-slate-50">
                            Download Document
                        </a>
                    </div>
                @empty
                    <div class="p-6 text-xs text-slate-500">Vendor has not uploaded any KYC documents yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-md p-6 h-fit" x-data="{ decision: 'approve' }">
        <h3 class="text-sm font-semibold text-slate-900 mb-4">KYC Verification Decision</h3>
        <form method="POST" action="{{ route('admin.vendors.kyc.decide', $organizationVendor) }}" class="space-y-4">
            @csrf
            <div class="flex gap-3 text-sm">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="decision" value="approve" x-model="decision"> Approve
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="decision" value="reject" x-model="decision"> Reject
                </label>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Rating / Review Notes</label>
                <textarea name="rating_notes" rows="2" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">{{ old('rating_notes', $organizationVendor->rating_notes) }}</textarea>
            </div>

            <div x-show="decision === 'reject'" x-cloak>
                <label class="block text-xs font-semibold uppercase tracking-wider text-rose-700">Rejection Reason (Required)</label>
                <textarea name="rejection_reason" rows="3" class="mt-1 block w-full rounded border border-rose-300 px-3 py-2 text-sm">{{ old('rejection_reason') }}</textarea>
            </div>

            <button type="submit" class="w-full py-2 px-4 bg-[#14213D] text-white text-sm font-medium rounded cursor-pointer">
                Submit KYC Decision
            </button>
        </form>
    </div>
</div>
@endsection
