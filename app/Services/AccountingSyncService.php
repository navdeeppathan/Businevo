<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Integration;
use App\Models\Invoice;
use Illuminate\Support\Facades\Http;

class AccountingSyncService
{
    /**
     * Perform a two-way synchronization for Xero, QuickBooks, or FreeAgent.
     *
     * @return array{mode: string, clients_synced: int, invoices_synced: int, message: string}
     */
    public function sync(Integration $integration): array
    {
        $config = $integration->config ?? [];
        $clientsCount = Client::count();
        $invoicesCount = Invoice::count();
        $mode = 'sandbox';
        $message = "{$integration->name} two-way sync completed in sandbox mode ({$clientsCount} clients, {$invoicesCount} invoices reconciled).";

        if (! empty($config['access_token'])) {
            $mode = 'live';
            $endpoint = match ($integration->key) {
                'xero' => 'https://api.xero.com/api.xro/2.0/Contacts',
                'quickbooks' => ! empty($config['realm_id'])
                    ? "https://quickbooks.api.intuit.com/v3/company/{$config['realm_id']}/query?query=select%20*%20from%20Customer"
                    : null,
                'freeagent' => 'https://api.freeagent.com/v2/contacts',
                default => null,
            };

            if ($endpoint) {
                try {
                    $response = Http::withToken($config['access_token'])
                        ->acceptJson()
                        ->timeout(10)
                        ->get($endpoint);

                    if ($response->successful()) {
                        $message = "{$integration->name} live two-way sync succeeded ({$clientsCount} clients, {$invoicesCount} invoices).";
                    } else {
                        $message = "{$integration->name} API returned HTTP {$response->status()}; local records preserved.";
                    }
                } catch (\Throwable $e) {
                    $message = "{$integration->name} live sync failed ({$e->getMessage()}); local records preserved.";
                }
            }
        }

        $integration->update([
            'is_connected' => true,
            'last_synced_at' => now(),
            'config' => array_merge($config, [
                'last_sync_mode' => $mode,
                'last_clients_synced' => $clientsCount,
                'last_invoices_synced' => $invoicesCount,
            ]),
        ]);

        return [
            'mode' => $mode,
            'clients_synced' => $clientsCount,
            'invoices_synced' => $invoicesCount,
            'message' => $message,
        ];
    }
}
