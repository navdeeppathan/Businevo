<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\EngagementLetter;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\PracticeSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSignatureController extends Controller
{
    public function showLetter(string $token): View
    {
        $letter = EngagementLetter::with(['client', 'proposal'])->where('signing_token', $token)->firstOrFail();

        if (! $letter->viewed_at) {
            $letter->update(['viewed_at' => now()]);
        }

        return view('public.sign-letter', [
            'letter' => $letter,
            'practice' => PracticeSetting::current(),
        ]);
    }

    public function signLetter(Request $request, string $token, \App\Services\EngagementLetterDeliveryService $delivery): RedirectResponse
    {
        $letter = EngagementLetter::with(['client', 'proposal.deal'])->where('signing_token', $token)->firstOrFail();

        if ($letter->status === 'signed') {
            return back()->with('status', 'This document has already been signed.');
        }

        $delivery->applySignature($letter, $request);

        return back()->with('status', 'Thank you! Document signed electronically with full audit trail.');
    }

    public function downloadPdf(string $token, \App\Services\EngagementLetterDeliveryService $delivery)
    {
        $letter = EngagementLetter::with('client')->where('signing_token', $token)->firstOrFail();

        return response($delivery->generatePdfBytes($letter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$letter->reference}.pdf\"",
        ]);
    }

    public function showForm(string $slug): View
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('public.form', [
            'form' => $form,
            'practice' => PracticeSetting::current(),
            'clients' => Client::orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function submitForm(Request $request, string $slug): RedirectResponse
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'responses' => ['required', 'array'],
        ]);

        FormSubmission::create([
            'form_id' => $form->id,
            'client_id' => $validated['client_id'] ?? null,
            'responses' => $validated['responses'],
            'submitted_at' => now(),
        ]);

        return back()->with('status', 'Your form has been submitted securely to the practice.');
    }

    public function showPortalQr(string $token): View
    {
        $client = Client::with(['portalDocuments', 'engagementLetters' => fn ($q) => $q->latest()])
            ->where('portal_qr_token', $token)
            ->where('portal_enabled', true)
            ->firstOrFail();

        return view('public.portal-client', [
            'client' => $client,
            'practice' => PracticeSetting::current(),
            'forms' => Form::where('is_active', true)->get(),
        ]);
    }
}
