<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Invitation to Quote {{ $rfq->number }}</title></head>
<body style="font-family: Arial, sans-serif; color: #1E293B; line-height: 1.5; max-width: 640px; margin: 0 auto; padding: 24px;">
    <div style="border-bottom: 3px solid #0F3D3E; padding-bottom: 12px; margin-bottom: 20px;">
        <h2 style="margin: 0; color: #0F3D3E;">Request for Quotation: {{ $rfq->number }}</h2>
        <p style="margin: 4px 0 0; color: #64748B; font-size: 13px;">{{ $rfq->organization->name }}</p>
    </div>

    <p>Hello {{ $vendor->contact_name }},</p>

    <p><strong>{{ $rfq->organization->name }}</strong> has invited <strong>{{ $vendor->company_name }}</strong> to submit a sealed quotation for:</p>
    <p><strong>{{ $rfq->title }}</strong></p>

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; background: #F8FAFC; border: 1px solid #E2E8F0;">
        <tr>
            <td style="padding: 8px 12px; font-weight: bold;">RFQ Number</td>
            <td style="padding: 8px 12px;">{{ $rfq->number }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 12px; font-weight: bold;">Submission Deadline (UTC)</td>
            <td style="padding: 8px 12px;">{{ $rfq->deadline_at->utc()->format('M d, Y H:i') }} UTC</td>
        </tr>
        @if($rfq->delivery_terms)
            <tr>
                <td style="padding: 8px 12px; font-weight: bold;">Delivery Terms</td>
                <td style="padding: 8px 12px;">{{ $rfq->delivery_terms }}</td>
            </tr>
        @endif
    </table>

    <p>Please submit your quote before the deadline via the ProcureFlow Vendor Portal:</p>
    <p><a href="{{ route('vendor.rfqs.show', $rfq) }}" style="display: inline-block; background: #0F3D3E; color: #FFFFFF; padding: 10px 16px; text-decoration: none; border-radius: 4px;">Review RFQ &amp; Submit Quote</a></p>
</body>
</html>
