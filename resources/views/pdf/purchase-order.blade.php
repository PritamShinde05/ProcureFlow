<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Order {{ $po->number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1E293B;
            line-height: 1.45;
            margin: 0;
            padding: 28px;
        }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        .brand-title { font-size: 20px; font-weight: bold; color: #14213D; letter-spacing: -0.3px; }
        .doc-title { font-size: 18px; font-weight: bold; color: #14213D; text-align: right; }
        .muted { color: #64748B; font-size: 10px; }
        .meta-box {
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
            padding: 12px;
            margin-bottom: 18px;
        }
        .two-col { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .two-col td { width: 50%; vertical-align: top; padding-right: 14px; }
        .section-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #475569;
            margin-bottom: 4px;
            border-bottom: 1px solid #E2E8F0;
            padding-bottom: 3px;
        }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th {
            background-color: #14213D;
            color: #FFFFFF;
            font-size: 10px;
            text-align: left;
            padding: 8px 10px;
            font-weight: bold;
        }
        .items-table th.num, .items-table td.num { text-align: right; }
        .items-table td {
            border-bottom: 1px solid #E2E8F0;
            padding: 8px 10px;
            vertical-align: top;
        }
        .total-row td {
            border-top: 2px solid #14213D;
            border-bottom: none;
            font-weight: bold;
            font-size: 12px;
            padding-top: 10px;
            background-color: #F8FAFC;
        }
        .terms-box {
            margin-top: 22px;
            border: 1px solid #E2E8F0;
            padding: 10px 12px;
            background-color: #FFFFFF;
        }
        .footer {
            margin-top: 32px;
            padding-top: 10px;
            border-top: 1px solid #CBD5E1;
            font-size: 9px;
            color: #64748B;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">{{ $po->organization->name }}</div>
                @if($po->organization->address)
                    <div class="muted">{{ $po->organization->address }}</div>
                @endif
                @if($po->organization->contact_email)
                    <div class="muted">{{ $po->organization->contact_email }}</div>
                @endif
            </td>
            <td style="text-align: right;">
                <div class="doc-title">PURCHASE ORDER</div>
                <div style="font-size: 13px; font-weight: bold; color: #0F3D3E;">{{ $po->number }}</div>
                <div class="muted">Issued: {{ $po->created_at?->format('M d, Y') ?? now()->format('M d, Y') }}</div>
                <div class="muted">Status: {{ $po->status->label() }}</div>
            </td>
        </tr>
    </table>

    <table class="two-col">
        <tr>
            <td>
                <div class="section-label">Vendor / Supplier</div>
                <strong>{{ $po->vendor->company_name }}</strong><br>
                Attn: {{ $po->vendor->contact_name }}<br>
                Email: {{ $po->vendor->email }}<br>
                @if($po->vendor->phone)
                    Phone: {{ $po->vendor->phone }}<br>
                @endif
                @if($po->vendor->address)
                    {{ $po->vendor->address }}<br>
                @endif
                @if($po->vendor->tax_id)
                    Tax ID: {{ $po->vendor->tax_id }}
                @endif
            </td>
            <td style="padding-right: 0;">
                <div class="section-label">Order Reference</div>
                <strong>RFQ Reference:</strong> {{ $po->rfq?->number ?? 'N/A' }}<br>
                <strong>Department:</strong> {{ $po->rfq?->purchaseRequisition?->department?->name ?? 'N/A' }}<br>
                <strong>Expected Delivery:</strong> {{ $po->expected_delivery_date?->format('M d, Y') ?? 'Per terms' }}<br>
                <strong>Procurement Officer:</strong> {{ $po->creator?->name ?? 'Procurement Team' }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 48%;">Item Description</th>
                <th class="num" style="width: 12%;">Qty</th>
                <th class="num" style="width: 16%;">Unit Price</th>
                <th class="num" style="width: 18%;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($po->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ number_format($item->quantity) }}</td>
                    <td class="num">${{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="num">${{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="num">Total Purchase Order Amount (USD)</td>
                <td class="num">${{ number_format((float) $po->total, 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if($po->delivery_terms)
        <div class="terms-box">
            <div class="section-label">Delivery Terms &amp; Instructions</div>
            <div>{{ $po->delivery_terms }}</div>
        </div>
    @endif

    <div class="footer">
        Generated by ProcureFlow for {{ $po->organization->name }}. Please reference <strong>{{ $po->number }}</strong> on all packing slips, delivery notes, and invoices.
    </div>
</body>
</html>
