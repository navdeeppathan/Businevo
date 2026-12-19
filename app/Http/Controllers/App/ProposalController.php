<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Deal;
use App\Models\EngagementLetter;
use App\Models\PracticeSetting;
use App\Models\Proposal;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function index(): View
    {
        return view('app.proposals.index', [
            'proposals' => Proposal::with(['client', 'engagementLetter'])->latest()->get(),
            'letters' => EngagementLetter::with('client')->latest()->get(),
            'clients' => Client::orderBy('company_name')->get(),
            'services' => Service::where('is_active', true)->orderBy('sort_order')->get(),
            'deals' => Deal::whereNotIn('stage', ['signed', 'lost'])->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'deal_id' => ['nullable', 'exists:deals,id'],
            'title' => ['required', 'string', 'max:180'],
            'client_type' => ['required', 'string', 'max:80'],
            'turnover_band' => ['required', 'string', 'max:80'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['exists:services,id'],
            'catchup_total' => ['nullable', 'numeric', 'min:0'],
            'include_vat' => ['nullable', 'boolean'],
            'send_immediately' => ['nullable', 'boolean'],
        ]);

        $multiplier = match ($validated['turnover_band']) {
            '£90,000 to £250,000' => 1.25,
            '£250,000 to £1 million' => 1.60,
            'Over £1 million' => 2.00,
            default => 1.00,
        };

        $services = Service::whereIn('id', $validated['service_ids'])->get();
        $items = [];
        $annualTotal = 0;

        foreach ($services as $service) {
            $fee = $service->pricing_type === 'fixed'
                ? (float) $service->default_annual_fee
                : round(((float) $service->default_annual_fee * $multiplier) / 5) * 5;
            $annualTotal += $fee;
            $items[] = [
                'name' => $service->name,
                'description' => $service->description,
                'annual' => $fee,
            ];
        }

        $monthlyTotal = round($annualTotal / 12, 2);
        $catchup = (float) ($validated['catchup_total'] ?? 0);
        $sendNow = $request->boolean('send_immediately');
        $client = Client::findOrFail($validated['client_id']);
        $practice = PracticeSetting::current();

        $proposal = Proposal::create([
            'deal_id' => $validated['deal_id'] ?? null,
            'client_id' => $client->id,
            'created_by' => auth()->id(),
            'reference' => 'PROP-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'title' => $validated['title'],
            'client_type' => $validated['client_type'],
            'turnover_band' => $validated['turnover_band'],
            'annual_total' => $annualTotal,
            'monthly_total' => $monthlyTotal,
            'catchup_total' => $catchup,
            'include_vat' => $request->boolean('include_vat'),
            'status' => $sendNow ? 'sent' : 'draft',
            'items' => $items,
            'sent_at' => $sendNow ? now() : null,
        ]);

        $serviceListHtml = collect($items)
            ->map(fn ($i) => "<li><strong>{$i['name']}</strong> — £" . number_format($i['annual'], 0) . "/yr</li>")
            ->implode('');

        $letter = EngagementLetter::create([
            'proposal_id' => $proposal->id,
            'client_id' => $client->id,
            'type' => 'engagement',
            'reference' => 'LOE-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'title' => "Letter of Engagement — {$client->company_name}",
            'body_html' => "<p>Thank you for choosing <strong>{$practice->practice_name}</strong>.</p><h3>The services we will provide</h3><ul>{$serviceListHtml}</ul><h3>Our fees</h3><p>Total <strong>£" . number_format($annualTotal, 0) . "</strong> a year (£" . number_format($monthlyTotal, 2) . " a month)" . ($catchup > 0 ? " plus £" . number_format($catchup, 0) . " one-off catch-up fee." : '.') . '</p>',
            'annual_fee' => $annualTotal,
            'monthly_fee' => $monthlyTotal,
            'status' => $sendNow ? 'sent' : 'draft',
            'sent_at' => $sendNow ? now() : null,
        ]);

        if ($sendNow && $proposal->deal) {
            $proposal->deal->update(['stage' => 'proposal_sent', 'probability' => 75]);
        }

        if ($sendNow) {
            app(\App\Services\EngagementLetterDeliveryService::class)->sendToClient($letter);

            \App\Services\NotificationService::notifyClient(
                $client,
                'proposal_sent',
                'New Proposal & Engagement Letter',
                "Proposal {$proposal->reference} and Letter of Engagement are ready for your review and e-signature.",
                route('portal.agreements')
            );
        }

        return back()->with('success', "Proposal {$proposal->reference} and matching Letter of Engagement generated.");
    }

    public function generateSpecialLetter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'type' => ['required', 'in:engagement,disengagement,professional_clearance'],
            'title' => ['required', 'string', 'max:180'],
            'body_html' => ['required', 'string'],
        ]);

        $prefix = match ($validated['type']) {
            'disengagement' => 'DIS',
            'professional_clearance' => 'CLR',
            default => 'LOE',
        };

        $letter = EngagementLetter::create([
            'client_id' => $validated['client_id'],
            'type' => $validated['type'],
            'reference' => $prefix . '-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'title' => $validated['title'],
            'body_html' => $validated['body_html'],
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        if ($validated['type'] === 'disengagement') {
            $letter->client->update(['status' => 'disengaged']);
        }

        app(\App\Services\EngagementLetterDeliveryService::class)->sendToClient($letter);

        \App\Services\NotificationService::notifyClient(
            $letter->client,
            'letter_sent',
            'New Letter Ready for E-Signature',
            "{$letter->title} ({$letter->reference}) has been sent for your signature.",
            route('portal.agreements')
        );

        return back()->with('success', "Letter {$letter->reference} created, emailed with PDF, and ready for client e-signature.");
    }

    public function downloadLetterPdf(EngagementLetter $letter, \App\Services\EngagementLetterDeliveryService $delivery)
    {
        return response($delivery->generatePdfBytes($letter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$letter->reference}.pdf\"",
        ]);
    }
}
