<?php

namespace App\Services;

use App\Mail\InvoiceIssuedMail;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\PracticeSetting;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class InvoiceDeliveryService
{
    public function generatePdfBytes(Invoice $invoice): string
    {
        $invoice->loadMissing('client');
        $tenant = Tenant::find($invoice->tenant_id);
        $practice = PracticeSetting::withoutGlobalScope('tenant')
            ->where('tenant_id', $invoice->tenant_id)
            ->first();

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'tenant' => $tenant,
            'practice' => $practice,
        ])->output();
    }

    public function sendToClient(Invoice $invoice, bool $isTimeAndMaterials = false): bool
    {
        $invoice->loadMissing('client');
        $client = $invoice->client;
        if (! $client) {
            return false;
        }

        $tenant = Tenant::find($invoice->tenant_id);
        $pdfBytes = $this->generatePdfBytes($invoice);
        $mailSent = false;

        if (! empty($client->contact_email)) {
            try {
                Mail::to($client->contact_email)->send(new InvoiceIssuedMail(
                    invoice: $invoice,
                    tenant: $tenant,
                    pdfBytes: $pdfBytes,
                    portalUrl: route('portal.invoices'),
                ));
                $mailSent = true;
            } catch (\Throwable $e) {
                Log::warning('Failed sending invoice email: ' . $e->getMessage(), [
                    'invoice_id' => $invoice->id,
                    'email' => $client->contact_email,
                ]);
            }

            Message::withoutGlobalScope('tenant')->create([
                'tenant_id' => $invoice->tenant_id,
                'client_id' => $client->id,
                'user_id' => auth()->id(),
                'channel' => 'email',
                'subject' => "Invoice {$invoice->invoice_number} Sent (£" . number_format((float) $invoice->total, 2) . ')',
                'body' => "Invoice {$invoice->invoice_number} PDF sent to {$client->contact_email}." . ($mailSent ? '' : ' (Queued/logged; check SMTP settings.)'),
                'status' => $mailSent ? 'sent' : 'logged',
                'sent_at' => now(),
            ]);
        }

        NotificationService::notifyClient(
            $client,
            'invoice_issued',
            $isTimeAndMaterials ? "New T&M Invoice {$invoice->invoice_number}" : "New Invoice {$invoice->invoice_number}",
            'An invoice for £' . number_format((float) $invoice->total, 2) . ' (due ' . $invoice->due_date->format('d M Y') . ') has been issued with PDF.',
            route('portal.invoices')
        );

        return $mailSent;
    }
}
