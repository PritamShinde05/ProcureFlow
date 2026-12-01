<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Bid Awarded {{ $purchaseOrder->number }}</title></head>
<body style="font-family: Arial, sans-serif; color: #1E293B; line-height: 1.5; max-width: 640px; margin: 0 auto; padding: 24px;">
    <div style="border-bottom: 3px solid #0F3D3E; padding-bottom: 12px; margin-bottom: 20px;">
        <h2 style="margin: 0; color: #0F3D3E;">Congratulations — Quotation Awarded</h2>
        <p style="margin: 4px 0 0; color: #64748B; font-size: 13px;">{{ $purchaseOrder->organization->name }}</p>
    </div>

    <p>Hello {{ $vendor->contact_name }},</p>

    <p>Your quotation for <strong>{{ $purchaseOrder->rfq?->number }}</strong> has been selected and Purchase Order <strong>{{ $purchaseOrder->number }}</strong> (${{ number_format((float) $purchaseOrder->total, 2) }}) has been issued to <strong>{{ $vendor->company_name }}</strong>.</p>

    <p><a href="{{ route('vendor.purchase-orders.show', $purchaseOrder) }}" style="display: inline-block; background: #0F3D3E; color: #FFFFFF; padding: 10px 16px; text-decoration: none; border-radius: 4px;">Open Purchase Order</a></p>
</body>
</html>
