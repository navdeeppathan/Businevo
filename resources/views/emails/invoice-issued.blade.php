<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; background: #F4F8F8; color: #163A3A; padding: 24px;">
    <div style="max-width: 580px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden;">
        <div style="background: #073B3A; color: #FFFFFF; padding: 20px 24px;">
            <div style="font-size: 11px; letter-spacing: 1px; color: #CCFBF1; text-transform: uppercase;">{{ $tenant?->name ?? 'Businevo' }}</div>
            <h1 style="margin: 6px 0 0; font-size: 20px;">Invoice {{ $invoice->invoice_number }}</h1>
        </div>
        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p>Hi {{ $invoice->client?->contact_name ?? 'there' }},</p>
            <p>Please find attached your invoice <strong>{{ $invoice->invoice_number }}</strong> for <strong>{{ $invoice->client?->company_name }}</strong>.</p>
            <div style="background: #F4F8F8; border: 1px solid #E2E8F0; border-radius: 8px; padding: 14px; margin: 16px 0;">
                <div><strong>Total Amount:</strong> &pound;{{ number_format((float) $invoice->total, 2) }}</div>
                <div><strong>Issue Date:</strong> {{ optional($invoice->issue_date)->format('d M Y') }}</div>
                <div><strong>Due Date:</strong> {{ optional($invoice->due_date)->format('d M Y') }}</div>
                <div><strong>Payment Method:</strong> {{ $invoice->payment_method }}</div>
            </div>
            <p>Your PDF invoice is attached to this email and is also available in your Client Portal.</p>
            <p style="margin-top: 20px;">
                <a href="{{ $portalUrl }}" style="display: inline-block; background: #0F766E; color: #FFFFFF; text-decoration: none; padding: 11px 20px; border-radius: 8px; font-weight: bold;">View Invoice in Client Portal</a>
            </p>
        </div>
    </div>
</body>
</html>
