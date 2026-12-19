<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; background: #F4F8F8; color: #163A3A; padding: 24px;">
    <div style="max-width: 580px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; overflow: hidden;">
        <div style="background: #073B3A; color: #FFFFFF; padding: 20px 24px;">
            <div style="font-size: 11px; letter-spacing: 1px; color: #CCFBF1; text-transform: uppercase;">{{ $tenant?->name ?? 'Businevo' }}</div>
            <h1 style="margin: 6px 0 0; font-size: 19px;">{{ $letter->title }}</h1>
        </div>
        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p>Hi {{ $letter->client?->contact_name ?? 'there' }},</p>
            <p>Please find attached your <strong>{{ $letter->reference }}</strong> for <strong>{{ $letter->client?->company_name }}</strong>.</p>
            <p>You can review the attached PDF and sign electronically using any of 3 options (Type Name, Draw with Cursor, or Upload Signature Image):</p>
            <p style="margin-top: 20px;">
                <a href="{{ $signUrl }}" style="display: inline-block; background: #0F766E; color: #FFFFFF; text-decoration: none; padding: 11px 20px; border-radius: 8px; font-weight: bold;">Review &amp; E-Sign Document</a>
            </p>
        </div>
    </div>
</body>
</html>
