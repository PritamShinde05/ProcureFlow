<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Invoice {{ $invoice->invoice_number }} Update</title></head>
<body style="font-family: Arial, sans-serif; color: #1E293B; line-height: 1.5; max-width: 640px; margin: 0 auto; padding: 24px;">
    <div style="border-bottom: 3px solid #14213D; padding-bottom: 12px; margin-bottom: 20px;">
        <h2 style="margin: 0; color: #14213D;">Invoice Status Update: {{ $invoice->invoice_number }}</h2>
        <p style="margin: 4px 0 0; color: #64748B; font-size: 13px;">{{ $invoice->organization?->name ?? 'ProcureFlow Buyer' }}</p>
    </div>

    <p>Hello {{ $vendor->contact_name }},</p>

    <p>Invoice <strong>{{ $invoice->invoice_number }}</strong> (Amount: ${{ number_format((float) $invoice->total, 2) }}) is now <strong>{{ $invoice->status->label() }}</strong>.</p>

    @if($invoice->discrepancy_reason)
        <div style="background: #FEF3C7; border: 1px solid #F59E0B; padding: 12px; margin: 14px 0;">
            <strong>Three-Way Match Note:</strong> {{ $invoice->discrepancy_reason }}
        </div>
    @endif

    @if($invoice->resolution_note)
        <div style="background: #F1F5F9; border: 1px solid #CBD5E1; padding: 12px; margin: 14px 0;">
            <strong>Finance Controller Resolution Note:</strong> {{ $invoice->resolution_note }}
        </div>
    @endif

    <p><a href="{{ route('vendor.invoices.index') }}" style="display: inline-block; background: #0F3D3E; color: #FFFFFF; padding: 10px 16px; text-decoration: none; border-radius: 4px;">View Invoices in Portal</a></p>
</body>
</html>
