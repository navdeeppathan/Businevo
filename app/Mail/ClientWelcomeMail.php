<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Tenant $tenant,
        public readonly Client $client,
        public readonly string $loginEmail,
        public readonly string $plainPassword,
        public readonly string $loginUrl,
        public readonly array $engagements = []
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to {$this->tenant->name} — Your Client Portal Login & Service Summary"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-welcome'
        );
    }
}
