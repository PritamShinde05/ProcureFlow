<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>ProcureFlow Vendor Invitation</title></head>
<body style="font-family: Arial, sans-serif; color: #1E293B; line-height: 1.5; max-width: 640px; margin: 0 auto; padding: 24px;">
    <div style="border-bottom: 3px solid #0F3D3E; padding-bottom: 12px; margin-bottom: 20px;">
        <h2 style="margin: 0; color: #0F3D3E;">Vendor Onboarding Invitation</h2>
        <p style="margin: 4px 0 0; color: #64748B; font-size: 13px;">{{ $organization->name }}</p>
    </div>

    <p>Hello {{ $vendor->contact_name }},</p>

    <p><strong>{{ $organization->name }}</strong> has invited <strong>{{ $vendor->company_name }}</strong> to join the ProcureFlow Vendor Portal and complete KYC verification.</p>

    @if($temporaryPassword)
        <div style="background: #F8FAFC; border: 1px solid #CBD5E1; padding: 12px; margin: 16px 0;">
            <p style="margin: 0 0 6px;"><strong>Sign-in Email:</strong> {{ $vendor->email }}</p>
            <p style="margin: 0;"><strong>Temporary Password:</strong> <code>{{ $temporaryPassword }}</code></p>
            <p style="margin: 8px 0 0; font-size: 12px; color: #64748B;">Please change your password immediately after logging in.</p>
        </div>
    @else
        <p>Sign in with your existing vendor portal account ({{ $vendor->email }}) to upload KYC compliance documents for {{ $organization->name }}.</p>
    @endif

    <p><a href="{{ route('vendor.login') }}" style="display: inline-block; background: #0F3D3E; color: #FFFFFF; padding: 10px 16px; text-decoration: none; border-radius: 4px;">Open Vendor Portal</a></p>
</body>
</html>
