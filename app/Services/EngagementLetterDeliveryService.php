<?php

namespace App\Services;

use App\Mail\EngagementLetterMail;
use App\Models\EngagementLetter;
use App\Models\Message;
use App\Models\PracticeSetting;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class EngagementLetterDeliveryService
{
    public function generatePdfBytes(EngagementLetter $letter): string
    {
        $letter->loadMissing('client');
        $tenant = Tenant::find($letter->tenant_id);
        $practice = PracticeSetting::withoutGlobalScope('tenant')
            ->where('tenant_id', $letter->tenant_id)
            ->first();

        $signatureImageDataUri = null;
        if ($letter->status === 'signed' && ! empty($letter->signature_data)) {
            if ($letter->signature_type === 'drawn' && str_starts_with($letter->signature_data, 'data:image/')) {
                $signatureImageDataUri = $letter->signature_data;
            } elseif ($letter->signature_type === 'uploaded' && Storage::disk('public')->exists($letter->signature_data)) {
                $mime = Storage::disk('public')->mimeType($letter->signature_data) ?: 'image/png';
                $raw = Storage::disk('public')->get($letter->signature_data);
                $signatureImageDataUri = 'data:' . $mime . ';base64,' . base64_encode($raw);
            }
        }

        return Pdf::loadView('pdf.engagement-letter', [
            'letter' => $letter,
            'tenant' => $tenant,
            'practice' => $practice,
            'signatureImageDataUri' => $signatureImageDataUri,
        ])->output();
    }

    public function sendToClient(EngagementLetter $letter): bool
    {
        $letter->loadMissing('client');
        $client = $letter->client;
        if (! $client || empty($client->contact_email)) {
            return false;
        }

        $tenant = Tenant::find($letter->tenant_id);
        $pdfBytes = $this->generatePdfBytes($letter);
        $mailSent = false;

        try {
            Mail::to($client->contact_email)->send(new EngagementLetterMail(
                letter: $letter,
                tenant: $tenant,
                pdfBytes: $pdfBytes,
                signUrl: route('public.sign.show', $letter->signing_token),
            ));
            $mailSent = true;
        } catch (\Throwable $e) {
            Log::warning('Failed sending engagement letter email: ' . $e->getMessage(), [
                'letter_id' => $letter->id,
                'email' => $client->contact_email,
            ]);
        }

        Message::withoutGlobalScope('tenant')->create([
            'tenant_id' => $letter->tenant_id,
            'client_id' => $client->id,
            'user_id' => auth()->id(),
            'channel' => 'email',
            'subject' => "{$letter->title} ({$letter->reference}) Sent for E-Signature",
            'body' => "Engagement letter PDF sent to {$client->contact_email}." . ($mailSent ? '' : ' (Logged; verify SMTP settings.)'),
            'status' => $mailSent ? 'sent' : 'logged',
            'sent_at' => now(),
        ]);

        return $mailSent;
    }

    public function applySignature(EngagementLetter $letter, Request $request): void
    {
        $validated = $request->validate([
            'signed_by' => ['required', 'string', 'max:120'],
            'signature_type' => ['nullable', 'in:typed,drawn,uploaded'],
            'signature_drawn' => ['nullable', 'string'],
            'signature_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'agree_terms' => ['accepted'],
        ], [
            'signature_image.max' => 'Signature image must not be larger than 2 MB.',
        ]);

        $type = $validated['signature_type'] ?? 'typed';
        $sigData = $validated['signed_by'];

        if ($type === 'drawn') {
            $drawn = (string) ($validated['signature_drawn'] ?? '');
            if (! str_starts_with($drawn, 'data:image/')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'signature_drawn' => 'Please draw your signature in the signature pad before submitting.',
                ]);
            }
            $sigData = $drawn;
        } elseif ($type === 'uploaded') {
            if (! $request->hasFile('signature_image')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'signature_image' => 'Please upload a signature image (PNG/JPG).',
                ]);
            }
            $sigData = $request->file('signature_image')->store(
                "signatures/{$letter->tenant_id}/{$letter->client_id}",
                'public'
            );
        }

        $letter->update([
            'status' => 'signed',
            'signed_at' => now(),
            'signed_by' => $validated['signed_by'],
            'signed_ip' => $request->ip(),
            'signature_type' => $type,
            'signature_data' => $sigData,
        ]);

        if ($letter->proposal) {
            $letter->proposal->update([
                'status' => 'signed',
                'signed_at' => now(),
                'signed_by_name' => $validated['signed_by'],
                'signed_ip' => $request->ip(),
            ]);

            if ($letter->proposal->deal) {
                $letter->proposal->deal->update([
                    'stage' => 'signed',
                    'probability' => 100,
                ]);
            }
        }

        if ($letter->client) {
            $letter->client->update(['status' => 'active', 'terms_accepted' => true]);

            NotificationService::notifyFirm(
                $letter->tenant_id,
                $letter->client_id,
                $letter->client->manager_id,
                'agreement_signed',
                "Agreement Signed: {$letter->client->company_name}",
                "{$validated['signed_by']} signed {$letter->reference} ({$type} signature).",
                route('app.clients.hub', ['client' => $letter->client_id, 'section' => 'proposals'])
            );
        }
    }
}
