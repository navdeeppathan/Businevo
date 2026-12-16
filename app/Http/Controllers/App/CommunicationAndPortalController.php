<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AutomationRule;
use App\Models\Client;
use App\Models\Form;
use App\Models\Message;
use App\Models\PortalDocument;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CommunicationAndPortalController extends Controller
{
    public function communications(): View
    {
        return view('app.communications.index', [
            'messages' => Message::with(['client', 'user'])->latest()->get(),
            'clients' => Client::orderBy('company_name')->get(),
            'users' => User::where('tenant_id', auth()->user()->tenant_id)->where('is_active', true)->get(),
            'rules' => AutomationRule::all(),
        ]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:single,bulk'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'filter_vat_quarter' => ['nullable', 'string'],
            'channel' => ['required', 'in:email,portal,sms,internal_note'],
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        preg_match_all('/@([A-Za-z0-9_.\s]+)/', $validated['body'], $matches);
        $mentions = $matches[1] ?? [];
        $scheduled = ! empty($validated['scheduled_at']);

        if ($validated['mode'] === 'bulk') {
            $query = Client::query();
            if (! empty($validated['filter_vat_quarter'])) {
                $query->where('vat_quarter_end', $validated['filter_vat_quarter']);
            }
            $targets = $query->get();

            foreach ($targets as $client) {
                $body = str_replace(
                    ['{{company_name}}', '{{contact_name}}'],
                    [$client->company_name, $client->contact_name],
                    $validated['body']
                );
                Message::create([
                    'client_id' => $client->id,
                    'user_id' => auth()->id(),
                    'channel' => 'bulk_email',
                    'subject' => $validated['subject'],
                    'body' => $body,
                    'mentions' => $mentions,
                    'status' => $scheduled ? 'scheduled' : 'sent',
                    'scheduled_at' => $validated['scheduled_at'] ?? null,
                    'sent_at' => $scheduled ? null : now(),
                ]);
                if (! $scheduled) {
                    \App\Services\NotificationService::notifyClient(
                        $client,
                        'firm_message',
                        "New Message: {$validated['subject']}",
                        \Illuminate\Support\Str::limit($body, 120),
                        route('portal.messages')
                    );
                }
            }

            return back()->with('success', "Bulk message queued for {$targets->count()} clients.");
        }

        Message::create([
            'client_id' => $validated['client_id'] ?? null,
            'user_id' => auth()->id(),
            'channel' => $validated['channel'],
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'mentions' => $mentions,
            'status' => $scheduled ? 'scheduled' : 'sent',
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'sent_at' => $scheduled ? null : now(),
        ]);

        if (! $scheduled && ! empty($validated['client_id']) && $validated['channel'] !== 'internal_note') {
            if ($targetClient = Client::find($validated['client_id'])) {
                \App\Services\NotificationService::notifyClient(
                    $targetClient,
                    'firm_message',
                    "New Message: {$validated['subject']}",
                    \Illuminate\Support\Str::limit($validated['body'], 120),
                    route('portal.messages')
                );
            }
        }

        return back()->with('success', 'Message saved to client timeline.');
    }

    public function toggleAutomation(AutomationRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('success', "Automation '{$rule->name}' " . ($rule->is_active ? 'enabled' : 'paused') . '.');
    }

    public function runAutomationsNow(): RedirectResponse
    {
        \Illuminate\Support\Facades\Artisan::call('practice:run-automations');
        $output = trim(\Illuminate\Support\Facades\Artisan::output());

        return back()->with('success', $output ?: 'Automated reminders and recurring job scheduler executed.');
    }

    public function storeAutomation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'trigger_event' => ['required', 'string', 'max:100'],
            'condition_summary' => ['nullable', 'string', 'max:200'],
            'template_subject' => ['required', 'string', 'max:180'],
            'template_body' => ['required', 'string'],
        ]);

        AutomationRule::create($validated + ['action_type' => 'send_email']);

        return back()->with('success', 'Automation rule created.');
    }

    public function portalIndex(): View
    {
        return view('app.portal.index', [
            'clients' => Client::with('portalDocuments')->orderBy('company_name')->get(),
            'documents' => PortalDocument::with('client')->latest()->get(),
            'forms' => Form::withCount('submissions')->get(),
        ]);
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:180'],
            'file' => ['required', 'file', 'max:10240'],
            'requires_signature' => ['nullable', 'boolean'],
        ]);

        $file = $request->file('file');
        $path = $file->store('portal_documents', 'public');

        PortalDocument::create([
            'client_id' => $validated['client_id'],
            'uploaded_by' => auth()->id(),
            'title' => $validated['title'],
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'direction' => 'practice_to_client',
            'requires_signature' => $request->boolean('requires_signature'),
        ]);

        if ($targetClient = Client::find($validated['client_id'])) {
            \App\Services\NotificationService::notifyClient(
                $targetClient,
                'shared_file',
                "New Shared Document: {$validated['title']}",
                "Your accounting team shared \"{$validated['title']}\" in your portal.",
                route('portal.documents')
            );
        }

        return back()->with('success', 'Document published to Client Portal.');
    }

    public function storeForm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'field_labels' => ['required', 'string'],
        ]);

        $fields = collect(preg_split('/\r\n|\r|\n/', $validated['field_labels']))
            ->map(fn ($label) => trim($label))
            ->filter()
            ->map(fn ($label) => ['label' => $label, 'type' => 'text', 'required' => true])
            ->values()
            ->all();

        Form::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'fields' => $fields,
            'is_active' => true,
        ]);

        return back()->with('success', 'Custom client form created.');
    }
}
