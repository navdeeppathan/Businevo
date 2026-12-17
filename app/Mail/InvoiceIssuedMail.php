<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Invoice $invoice,
        public readonly ?Tenant $tenant,
        public readonly string $pdfBytes,
        public readonly string $portalUrl
    ) {}

    public function envelope(): Envelope
    {
        $firmName = $this->tenant?->name ?? 'Businevo';

        return new Envelope(
            subject: "Invoice {$this->invoice->invoice_number} from {$firmName} (£" . number_format((float) $this->invoice->total, 2) . ')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice-issued',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfBytes, "{$this->invoice->invoice_number}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
