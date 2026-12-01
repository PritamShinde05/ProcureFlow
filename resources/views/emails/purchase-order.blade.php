<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Purchase Order {{ $purchaseOrder->number }}</title></head>
<body style="font-family: Arial, sans-serif; color: #1E293B; line-height: 1.5; max-width: 640px; margin: 0 auto; padding: 24px;">
    <div style="border-bottom: 3px solid #14213D; padding-bottom: 12px; margin-bottom: 20px;">
        <h2 style="margin: 0; color: #14213D;">Purchase Order {{ $purchaseOrder->number }}</h2>
        <p style="margin: 4px 0 0; color: #64748B; font-size: 13px;">Issued by {{ $purchaseOrder->organization->name }}</p>
    </div>

    <p>Hello {{ $purchaseOrder->vendor->contact_name }},</p>

    <p>Please find attached Purchase Order <strong>{{ $purchaseOrder->number }}</strong> in PDF format for <strong>{{ $purchaseOrder->vendor->company_name }}</strong>.</p>

    <table style="width: 100%; border-collapse: collapse; margin: 16px 0; background: #F8FAFC; border: 1px solid #E2E8F0;">
        <tr>
            <td style="padding: 8px 12px; font-weight: bold;">PO Number</td>
            <td style="padding: 8px 12px;">{{ $purchaseOrder->number }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 12px; font-weight: bold;">Total Amount</td>
            <td style="padding: 8px 12px;">${{ number_format((float) $purchaseOrder->total, 2) }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 12px; font-weight: bold;">Expected Delivery</td>
            <td style="padding: 8px 12px;">{{ $purchaseOrder->expected_delivery_date?->format('M d, Y') ?? 'As agreed' }}</td>
        </tr>
    </table>

    <p>You can view the order details and submit invoices once goods are delivered via the Vendor Portal:</p>
    <p><a href="{{ route('vendor.purchase-orders.show', $purchaseOrder) }}" style="display: inline-block; background: #0F3D3E; color: #FFFFFF; padding: 10px 16px; text-decoration: none; border-radius: 4px;">View Purchase Order</a></p>

    <p style="margin-top: 24px; font-size: 12px; color: #64748B;">Regards,<br>{{ $purchaseOrder->organization->name }} Procurement Team</p>
</body>
</html>
