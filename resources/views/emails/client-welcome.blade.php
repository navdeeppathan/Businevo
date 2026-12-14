<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome to {{ $tenant->name }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F7F9FC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#172B4D;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F9FC;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;">
                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#172B4D;padding:24px 28px;color:#FFFFFF;">
                            <div style="font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#14B8A6;font-weight:700;">Businevo Client Portal</div>
                            <h1 style="margin:6px 0 0;font-size:20px;font-weight:700;color:#FFFFFF;">Welcome to {{ $tenant->name }}</h1>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px;font-size:14px;line-height:1.6;color:#334155;">
                            <p style="margin:0 0 14px;">Hi <strong>{{ $client->contact_name }}</strong>,</p>
                            <p style="margin:0 0 18px;">
                                Your client account for <strong>{{ $client->company_name }}</strong> has been set up with <strong>{{ $tenant->name }}</strong>.
                                You now have secure access to your dedicated Client Portal to upload documents, sign engagement letters, view deadlines, check invoices, and message your accounting team.
                            </p>

                            {{-- Company Details Summary --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F9FC;border:1px solid #E2E8F0;border-radius:8px;margin-bottom:18px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748B;margin-bottom:8px;">Client Information</div>
                                        <div style="font-size:13px;color:#172B4D;">
                                            <strong>Company / Entity:</strong> {{ $client->company_name }} ({{ $client->business_type }})<br>
                                            @if($client->company_number)
                                                <strong>Registration No:</strong> {{ $client->company_number }}<br>
                                            @endif
                                            @if($client->manager)
                                                <strong>Assigned Manager:</strong> {{ $client->manager->name }}
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            {{-- Selected Services --}}
                            @if(!empty($engagements))
                                <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:#64748B;margin-bottom:8px;">Selected Services &amp; Fee Summary</div>
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #E2E8F0;border-radius:8px;border-collapse:collapse;margin-bottom:20px;font-size:13px;">
                                    <thead>
                                        <tr style="background-color:#F7F9FC;border-bottom:1px solid #E2E8F0;">
                                            <th align="left" style="padding:10px 12px;color:#172B4D;">Service</th>
                                            <th align="left" style="padding:10px 12px;color:#172B4D;">Frequency</th>
                                            <th align="right" style="padding:10px 12px;color:#172B4D;">Fee</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($engagements as $eng)
                                            <tr style="border-bottom:1px solid #E2E8F0;">
                                                <td style="padding:10px 12px;color:#172B4D;font-weight:600;">{{ $eng->service_name }}</td>
                                                <td style="padding:10px 12px;color:#64748B;text-transform:capitalize;">{{ str_replace('_', ' ', $eng->billing_frequency) }}</td>
                                                <td align="right" style="padding:10px 12px;color:#0F8B8D;font-weight:700;">{{ $tenant->currency === 'USD' ? '$' : ($tenant->currency === 'EUR' ? '€' : '£') }}{{ number_format((float) $eng->total_fee, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif

                            {{-- Login Credentials Box --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F0FDFA;border:1px solid #0F8B8D;border-radius:8px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:#0F8B8D;margin-bottom:8px;">Your Client Portal Login Credentials</div>
                                        <div style="font-size:13px;color:#172B4D;line-height:1.7;">
                                            <strong>Portal URL:</strong> <a href="{{ $loginUrl }}" style="color:#0F8B8D;">{{ $loginUrl }}</a><br>
                                            <strong>Login Email:</strong> {{ $loginEmail }}<br>
                                            <strong>Temporary Password:</strong> <code style="background:#FFFFFF;border:1px solid #CCFBF1;padding:2px 6px;border-radius:4px;font-weight:700;color:#172B4D;">{{ $plainPassword }}</code>
                                        </div>
                                        <div style="margin-top:8px;font-size:11px;color:#64748B;">
                                            For your security, you will be prompted to set a new password when you first sign in.
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            {{-- Login CTA Button --}}
                            <div style="text-align:center;margin:24px 0 8px;">
                                <a href="{{ $loginUrl }}" style="display:inline-block;background-color:#0F8B8D;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:14px;padding:12px 28px;border-radius:8px;">
                                    Login to Your Client Portal &rarr;
                                </a>
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#F7F9FC;border-top:1px solid #E2E8F0;padding:16px 28px;font-size:11px;color:#64748B;text-align:center;">
                            Sent by {{ $tenant->name }} via Businevo Practice Management
                            @if($tenant->email) &middot; {{ $tenant->email }} @endif
                            @if($tenant->phone) &middot; {{ $tenant->phone }} @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
