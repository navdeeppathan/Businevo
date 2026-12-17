<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #163A3A; font-size: 12px; margin: 0; padding: 28px; }
        .header { display: table; width: 100%; border-bottom: 2px solid #0F766E; padding-bottom: 14px; margin-bottom: 22px; }
        .header-left, .header-right { display: table-cell; vertical-align: top; }
        .header-right { text-align: right; }
        .firm-name { font-size: 20px; font-weight: bold; color: #0F766E; }
        .muted { color: #526568; font-size: 11px; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 99px; font-size: 10px; font-weight: bold; text-transform: uppercase; background: #CCFBF1; color: #0F766E; }
        .grid { display: table; width: 100%; margin-bottom: 22px; }
        .col { display: table-cell; width: 50%; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #F4F8F8; color: #526568; font-size: 10px; text-transform: uppercase; text-align: left; padding: 9px 10px; border-bottom: 1px solid #E2E8F0; }
        table.items td { padding: 10px; border-bottom: 1px solid #E2E8F0; }
        .right { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-top: 18px; }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 6px 8px; }
        .totals tr.grand td { font-size: 14px; font-weight: bold; color: #0F766E; border-top: 2px solid #0F766E; padding-top: 10px; }
        .footer { margin-top: 34px; padding-top: 12px; border-top: 1px solid #E2E8F0; font-size: 10px; color: #526568; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <div class="firm-name">{{ $tenant->name ?? $practice->practice_name ?? 'Businevo Practice' }}</div>
            @if(! empty($tenant?->address))
                <div class="muted">{{ $tenant->address }} {{ $tenant->postal_code }}</div>
            @endif
            @if(! empty($tenant?->email))
                <div class="muted">{{ $tenant->email }} @if(! empty($tenant?->phone)) &middot; {{ $tenant->phone }} @endif</div>
            @endif
            @if(! empty($tenant?->vat_number))
                <div class="muted">VAT No: {{ $tenant->vat_number }}</div>
            @endif
        </div>
        <div class="header-right">
            <div style="font-size: 22px; font-weight: bold; color: #163A3A;">INVOICE</div>
            <div style="font-weight: bold; margin-top: 4px;">{{ $invoice->invoice_number }}</div>
            <div style="margin-top: 6px;"><span class="badge">{{ strtoupper($invoice->status) }}</span></div>
        </div>
    </div>

    <div class="grid">
        <div class="col">
            <div class="muted" style="text-transform: uppercase; font-weight: bold; margin-bottom: 4px;">Billed To</div>
            <div style="font-weight: bold; font-size: 13px;">{{ $invoice->client?->company_name ?? 'Client' }}</div>
            @if($invoice->client?->contact_name)
                <div>Attn: {{ $invoice->client->contact_name }}</div>
            @endif
            @if($invoice->client?->address)
                <div class="muted">{{ $invoice->client->address }} {{ $invoice->client->postal_code }}</div>
            @endif
            @if($invoice->client?->contact_email)
                <div class="muted">{{ $invoice->client->contact_email }}</div>
            @endif
        </div>
        <div class="col" style="text-align: right;">
            <div><span class="muted">Issue Date:</span> <strong>{{ optional($invoice->issue_date)->format('d M Y') }}</strong></div>
            <div style="margin-top: 4px;"><span class="muted">Due Date:</span> <strong>{{ optional($invoice->due_date)->format('d M Y') }}</strong></div>
            <div style="margin-top: 4px;"><span class="muted">Payment Method:</span> <strong>{{ $invoice->payment_method }}</strong></div>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right" style="width: 120px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->line_items ?? [] as $item)
                <tr>
                    <td>{{ $item['description'] ?? 'Accounting Services' }}</td>
                    <td class="right">&pound;{{ number_format((float) ($item['amount'] ?? 0), 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td>Accounting &amp; Advisory Services</td>
                    <td class="right">&pound;{{ number_format((float) $invoice->subtotal, 2) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr>
                <td class="muted">Subtotal</td>
                <td class="right">&pound;{{ number_format((float) $invoice->subtotal, 2) }}</td>
            </tr>
            <tr>
                <td class="muted">VAT (20%)</td>
                <td class="right">&pound;{{ number_format((float) $invoice->vat_amount, 2) }}</td>
            </tr>
            <tr class="grand">
                <td>Total Due</td>
                <td class="right">&pound;{{ number_format((float) $invoice->total, 2) }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Thank you for your business. Please quote <strong>{{ $invoice->invoice_number }}</strong> on all payments.
        You can view all invoices and documents anytime in your Client Portal.
    </div>
</body>
</html>
