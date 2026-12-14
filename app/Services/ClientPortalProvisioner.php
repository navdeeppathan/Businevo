<?php

namespace App\Services;

use App\Mail\ClientWelcomeMail;
use App\Models\Client;
use App\Models\ClientPortalUser;
use App\Models\Message;
use App\Models\Tenant;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ClientPortalProvisioner
{
    /**
     * Provision (or reset) a ClientPortalUser with a random password and email the welcome packet.
     *
     * @return array{portal_user: ClientPortalUser, plain_password: string, mail_sent: bool, mail_error: ?string}|null
     */
    public function provisionAndSendWelcome(Client $client, array $engagements = []): ?array
    {
        $email = trim((string) $client->contact_email);
        if ($email === '') {
            return null;
        }

        $plainPassword = Str::password(12, letters: true, numbers: true, symbols: false);

        $portalUser = ClientPortalUser::updateOrCreate(
            ['client_id' => $client->id],
            [
                'tenant_id' => $client->tenant_id,
                'name' => $client->contact_name ?: $client->company_name,
                'email' => strtolower($email),
                'password' => Hash::make($plainPassword),
                'must_change_password' => true,
                'is_active' => true,
            ]
        );

        $tenant = Tenant::find($client->tenant_id);
        $loginUrl = route('portal.login');
        $mailSent = false;
        $mailError = null;

        if ($tenant) {
            try {
                Mail::to($email)->send(new ClientWelcomeMail(
                    tenant: $tenant,
                    client: $client->loadMissing('manager'),
                    loginEmail: $portalUser->email,
                    plainPassword: $plainPassword,
                    loginUrl: $loginUrl,
                    engagements: $engagements
                ));
                $mailSent = true;
            } catch (\Throwable $e) {
                $mailError = $e->getMessage();
                Log::warning('Failed sending client welcome email: ' . $e->getMessage(), [
                    'client_id' => $client->id,
                    'email' => $email,
                ]);
            }
        }

        // Record audit log in Messages timeline (never storing raw password in Message body for security)
        $serviceNames = collect($engagements)->pluck('service_name')->filter()->implode(', ');
        Message::create([
            'tenant_id' => $client->tenant_id,
            'client_id' => $client->id,
            'user_id' => auth()->guard('web')->id(),
            'channel' => 'email',
            'subject' => 'Client Portal Welcome & Login Credentials Sent',
            'body' => "Portal access provisioned for {$portalUser->email}."
                . ($serviceNames ? " Engaged services: {$serviceNames}." : '')
                . ($mailSent ? ' Welcome email delivered.' : ' Welcome email queued/logged (check SMTP config).'),
            'status' => $mailSent ? 'sent' : 'logged',
            'sent_at' => now(),
        ]);

        return [
            'portal_user' => $portalUser,
            'plain_password' => $plainPassword,
            'mail_sent' => $mailSent,
            'mail_error' => $mailError,
        ];
    }
}
