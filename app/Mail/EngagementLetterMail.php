<?php

namespace App\Mail;

use App\Models\EngagementLetter;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EngagementLetterMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EngagementLetter $letter,
        public readonly ?Tenant $tenant,
        public readonly string $pdfBytes,
        public readonly string $signUrl
    ) {}

    public function envelope(): Envelope
    {
        $firmName = $this->tenant?->name ?? 'Businevo';

        return new Envelope(
            subject: "{$this->letter->title} ({$this->letter->reference}) — Action Required from {$firmName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.engagement-letter',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfBytes, "{$this->letter->reference}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
