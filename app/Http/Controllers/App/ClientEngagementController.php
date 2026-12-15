<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\Proposal;
use App\Models\Service;
use App\Services\EngagementActivator;
use App\Services\ServicePricingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientEngagementController extends Controller
{
    public function store(
        Request $request,
        Client $client,
        EngagementActivator $activator
    ): RedirectResponse {
        $validated = $request->validate([
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['exists:services,id'],
            'metrics' => ['nullable', 'array'],
            'overrides' => ['nullable', 'array'],
            'discounts' => ['nullable', 'array'],
            'generate_proposal' => ['nullable', 'boolean'],
            'activate_immediately' => ['nullable', 'boolean'],
        ]);

        $createdEngagements = $activator->createFromServices(
            $client,
            $validated['service_ids'],
            $validated['metrics'] ?? [],
            $validated['overrides'] ?? [],
            $validated['discounts'] ?? [],
            $request->boolean('generate_proposal', true),
            $request->boolean('activate_immediately', false)
        );

        \App\Services\NotificationService::notifyClient(
            $client,
            'engagement_created',
            'New Service Engagement Added',
            count($createdEngagements) . ' new service engagement(s) have been added to your account.',
            route('portal.services')
        );

        return redirect()->route('app.clients.hub', ['client' => $client->id, 'section' => 'engagements'])
            ->with('success', count($createdEngagements) . ' client service engagement(s) created.');
    }

    public function activate(Client $client, ClientEngagement $engagement, EngagementActivator $activator): RedirectResponse
    {
        abort_unless($engagement->client_id === $client->id, 404);
        $activator->activate($engagement);

        return back()->with('success', "Engagement {$engagement->reference} activated! Documents, deadlines, and tasks generated.");
    }

    public function uploadDocument(Request $request, Client $client, EngagementDocument $document): RedirectResponse
    {
        abort_unless($document->client_id === $client->id, 404);
        $maxMb = min(2, max(1, (int) ($document->max_file_size_mb ?: 2)));
        $maxKb = $maxMb * 1024;
        $rules = ['required', 'file', "max:{$maxKb}"];

        $allowed = $document->accepted_formats ?? [];
        if (is_array($allowed) && count($allowed) > 0) {
            $rules[] = 'mimes:' . implode(',', $allowed);
        }

        $request->validate([
            'file' => $rules,
        ], [
            'file.required' => 'Please select a document to upload.',
            'file.max' => "The document must not be larger than {$maxMb} MB.",
            'file.mimes' => 'Invalid file format. Allowed formats: ' . strtoupper(implode(', ', (array) $allowed)) . '.',
        ]);

        $path = $request->file('file')->store("engagement-docs/{$client->tenant_id}/{$client->id}", 'public');

        $document->update([
            'file_path' => $path,
            'status' => $document->requires_verification ? 'uploaded' : 'verified',
            'verified_at' => $document->requires_verification ? null : now(),
        ]);

        \App\Services\NotificationService::notifyClient(
            $client,
            'document_uploaded_by_firm',
            "Document Added: {$document->document_name}",
            "Your accounting team uploaded \"{$document->document_name}\".",
            route('portal.documents')
        );

        return back()->with('success', "Document \"{$document->document_name}\" uploaded.");
    }

    public function downloadDocument(Client $client, EngagementDocument $document)
    {
        abort_unless($document->client_id === $client->id, 404);
        abort_if(! $document->file_path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->response(
            $document->file_path,
            basename($document->file_path)
        );
    }

    public function verifyDocument(Client $client, EngagementDocument $document): RedirectResponse
    {
        abort_unless($document->client_id === $client->id, 404);
        $document->update([
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        \App\Services\NotificationService::notifyClient(
            $client,
            'document_verified',
            "Document Verified: {$document->document_name}",
            "Your uploaded document \"{$document->document_name}\" has been verified.",
            route('portal.documents')
        );

        return back()->with('success', "Document \"{$document->document_name}\" verified.");
    }

    public function extendDeadline(Request $request, Client $client, EngagementDeadline $deadline): RedirectResponse
    {
        abort_unless($deadline->client_id === $client->id, 404);
        $validated = $request->validate([
            'extended_due_date' => ['required', 'date'],
            'extension_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $deadline->update($validated);

        \App\Services\NotificationService::notifyClient(
            $client,
            'deadline_extended',
            "Deadline Extended: {$deadline->title}",
            "Your deadline has been extended to " . \Carbon\Carbon::parse($validated['extended_due_date'])->format('d M Y') . '.',
            route('portal.deadlines')
        );

        return back()->with('success', "Deadline \"{$deadline->title}\" extended.");
    }

    public function completeDeadline(Client $client, EngagementDeadline $deadline): RedirectResponse
    {
        abort_unless($deadline->client_id === $client->id, 404);
        $deadline->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        \App\Services\NotificationService::notifyClient(
            $client,
            'deadline_completed',
            "Deadline Completed: {$deadline->title}",
            "Your compliance deadline \"{$deadline->title}\" has been marked completed.",
            route('portal.deadlines')
        );

        return back()->with('success', "Deadline \"{$deadline->title}\" marked completed.");
    }
}
