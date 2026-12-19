<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $letter->reference }} — {{ $letter->title }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #163A3A; font-size: 12px; margin: 0; padding: 28px; line-height: 1.55; }
        .header { display: table; width: 100%; border-bottom: 2px solid #0F766E; padding-bottom: 14px; margin-bottom: 20px; }
        .hl, .hr { display: table-cell; vertical-align: top; }
        .hr { text-align: right; }
        .firm { font-size: 18px; font-weight: bold; color: #0F766E; }
        .muted { color: #526568; font-size: 11px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 99px; font-size: 10px; font-weight: bold; text-transform: uppercase; background: #CCFBF1; color: #0F766E; }
        .meta { background: #F4F8F8; border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px 14px; margin-bottom: 18px; font-size: 11px; }
        .body-content { margin-bottom: 26px; }
        .sig-box { border: 1.5px solid #0F766E; border-radius: 10px; padding: 16px; background: #F4F8F8; page-break-inside: avoid; }
        .sig-title { font-size: 12px; font-weight: bold; color: #0F766E; text-transform: uppercase; margin-bottom: 8px; }
        .sig-typed { font-family: Georgia, serif; font-style: italic; font-size: 22px; color: #163A3A; padding: 6px 0; }
        .sig-img { max-height: 75px; max-width: 260px; border-bottom: 1px solid #CBD5E1; padding-bottom: 4px; margin: 6px 0; background: #FFFFFF; padding: 6px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="hl">
            <div class="firm">{{ $tenant->name ?? $practice->practice_name ?? 'Businevo Practice' }}</div>
            @if(! empty($tenant?->address))
                <div class="muted">{{ $tenant->address }} {{ $tenant->postal_code }}</div>
            @endif
            @if(! empty($tenant?->email))
                <div class="muted">{{ $tenant->email }}</div>
            @endif
        </div>
        <div class="hr">
            <div style="font-size: 16px; font-weight: bold;">{{ strtoupper(str_replace('_', ' ', $letter->type)) }} LETTER</div>
            <div style="font-weight: bold; margin-top: 2px;">{{ $letter->reference }}</div>
            <div style="margin-top: 6px;"><span class="badge">{{ strtoupper($letter->status) }}</span></div>
        </div>
    </div>

    <div class="meta">
        <div><strong>Client:</strong> {{ $letter->client?->company_name ?? 'Client' }} ({{ $letter->client?->contact_name }})</div>
        <div><strong>Subject:</strong> {{ $letter->title }}</div>
        @if((float) $letter->annual_fee > 0)
            <div><strong>Agreed Fees:</strong> &pound;{{ number_format((float) $letter->annual_fee, 2) }} / year (&pound;{{ number_format((float) $letter->monthly_fee, 2) }} / month)</div>
        @endif
        <div><strong>Date Issued:</strong> {{ optional($letter->sent_at ?? $letter->created_at)->format('d M Y') }}</div>
    </div>

    <div class="body-content">
        {!! $letter->body_html !!}
    </div>

    <div class="sig-box">
        <div class="sig-title">Electronic Signature &amp; Audit Trail</div>
        @if($letter->status === 'signed')
            @if(! empty($signatureImageDataUri))
                <div><img src="{{ $signatureImageDataUri }}" class="sig-img" alt="Client Signature"></div>
            @else
                <div class="sig-typed">{{ $letter->signature_data ?: $letter->signed_by }}</div>
            @endif
            <div style="margin-top: 6px;"><strong>Signed By:</strong> {{ $letter->signed_by }}</div>
            <div class="muted">
                Method: {{ ucfirst($letter->signature_type ?? 'typed') }} E-Signature
                &middot; Signed At: {{ optional($letter->signed_at)->format('d M Y H:i:s T') }}
                &middot; IP Address: {{ $letter->signed_ip ?? 'Recorded' }}
            </div>
        @else
            <div class="muted">Awaiting client electronic signature.</div>
        @endif
    </div>
</body>
</html>
