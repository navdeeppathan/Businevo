<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\PortalDocument;
use App\Models\PracticeJob;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    private function context(): array
    {
        $portalUser = Auth::guard('client_portal')->user();
        $client = Client::withoutGlobalScope('tenant')
            ->with(['manager', 'office'])
            ->where('id', $portalUser->client_id)
            ->where('tenant_id', $portalUser->tenant_id)
            ->firstOrFail();
        $tenant = Tenant::findOrFail($portalUser->tenant_id);

        return [$portalUser, $client, $tenant];
    }

    public function dashboard(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $pendingDocs = EngagementDocument::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->whereIn('status', ['requested', 'rejected'])
            ->count();

        $unsignedLetters = EngagementLetter::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->where('status', '!=', 'signed')
            ->count();

        $upcomingDeadlines = EngagementDeadline::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->where('status', '!=', 'completed')
            ->orderBy('due_date')
            ->take(5)
            ->get();

        $unpaidInvoices = Invoice::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->whereIn('status', ['sent', 'overdue'])
            ->sum('total');

        $engagements = ClientEngagement::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->latest()
            ->get();

        $recentMessages = Message::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->where('channel', '!=', 'internal_note')
            ->latest()
            ->take(4)
            ->get();

        return view('portal.dashboard', compact(
            'portalUser',
            'client',
            'tenant',
            'pendingDocs',
            'unsignedLetters',
            'upcomingDeadlines',
            'unpaidInvoices',
            'engagements',
            'recentMessages'
        ));
    }

    public function services(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $engagements = ClientEngagement::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->latest()
            ->get();

        $jobs = PracticeJob::withoutGlobalScope('tenant')
            ->with('checklists')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->latest()
            ->get();

        return view('portal.services', compact('portalUser', 'client', 'tenant', 'engagements', 'jobs'));
    }

    public function documents(Request $request): View
    {
        [$portalUser, $client, $tenant] = $this->context();
        \App\Services\ClientFolderInitializer::ensureDefaultFolders($client);

        $requestedDocs = EngagementDocument::withoutGlobalScope('tenant')
            ->with('engagement')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->orderBy('due_date')
            ->get();

        $currentFolder = null;
        if ($folderId = $request->get('folder')) {
            $currentFolder = \App\Models\ClientFolder::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('client_id', $client->id)
                ->where('shared_with_client', true)
                ->find($folderId);
        }

        $sharedFolders = \App\Models\ClientFolder::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->where('parent_id', $currentFolder?->id)
            ->where('shared_with_client', true)
            ->withCount('documents')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $sharedFiles = PortalDocument::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->when($currentFolder, fn ($q) => $q->where('folder_id', $currentFolder->id))
            ->when(! $currentFolder, fn ($q) => $q->whereNull('folder_id'))
            ->latest()
            ->get();

        return view('portal.documents', compact('portalUser', 'client', 'tenant', 'requestedDocs', 'sharedFolders', 'currentFolder', 'sharedFiles'));
    }

    public function uploadFolderFile(Request $request, \App\Models\ClientFolder $folder): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($folder->client_id === $client->id && $folder->tenant_id === $tenant->id && $folder->shared_with_client, 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'file' => ['required', 'file', 'max:2048'],
        ], [
            'file.max' => 'The document must not be larger than 2 MB.',
        ]);

        $file = $request->file('file');
        $path = $file->store("client-files/{$tenant->id}/{$client->id}/{$folder->id}", 'public');
        $title = ! empty($validated['title']) ? trim($validated['title']) : $file->getClientOriginalName();

        PortalDocument::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'folder_id' => $folder->id,
            'title' => $title,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'direction' => 'client_to_practice',
        ]);

        \App\Services\NotificationService::notifyFirm(
            $tenant->id,
            $client->id,
            $client->manager_id,
            'portal_file_uploaded',
            "File Uploaded: {$client->company_name}",
            "{$client->contact_name} uploaded \"{$title}\" to folder {$folder->name}.",
            route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $folder->id])
        );

        return back()->with('success', "File \"{$title}\" uploaded to {$folder->name}.");
    }

    public function downloadPortalFile(PortalDocument $document)
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($document->client_id === $client->id && $document->tenant_id === $tenant->id, 403);
        if ($document->folder_id) {
            $folder = \App\Models\ClientFolder::withoutGlobalScope('tenant')->find($document->folder_id);
            abort_unless($folder && $folder->shared_with_client, 403);
        }
        abort_if(! $document->file_path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->response($document->file_path, basename($document->file_path));
    }

    public function uploadDocument(Request $request, EngagementDocument $document): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($document->client_id === $client->id && $document->tenant_id === $tenant->id, 403);

        $maxMb = min(2, max(1, (int) ($document->max_file_size_mb ?: 2)));
        $maxKb = $maxMb * 1024;
        $allowedArray = collect($document->accepted_formats ?? ['pdf', 'xlsx', 'csv', 'jpg', 'png'])
            ->map(fn ($ext) => strtolower(trim((string) $ext)))
            ->filter()
            ->values()
            ->all();
        $allowedFormats = implode(',', $allowedArray);

        $rules = ['required', 'file', "max:{$maxKb}"];
        if ($allowedFormats !== '') {
            $rules[] = "mimes:{$allowedFormats}";
        }

        $request->validate(['file' => $rules], [
            'file.required' => 'Please select a document to upload.',
            'file.max' => "The document must not be larger than {$maxMb} MB.",
            'file.mimes' => 'Invalid file format. Allowed formats: ' . strtoupper(implode(', ', $allowedArray)) . '.',
        ]);

        $path = $request->file('file')->store("engagement-docs/{$tenant->id}/{$client->id}", 'public');

        $document->update([
            'file_path' => $path,
            'status' => $document->requires_verification ? 'uploaded' : 'verified',
            'verified_at' => $document->requires_verification ? null : now(),
            'rejection_reason' => null,
        ]);

        \App\Services\NotificationService::notifyFirm(
            $tenant->id,
            $client->id,
            $client->manager_id,
            'document_uploaded',
            "Document Uploaded: {$client->company_name}",
            "{$client->contact_name} uploaded \"{$document->document_name}\" via Client Portal.",
            route('app.clients.hub', ['client' => $client->id, 'section' => 'engagements'])
        );

        return back()->with('success', "Document \"{$document->document_name}\" uploaded successfully.");
    }

    public function downloadDocument(EngagementDocument $document)
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($document->client_id === $client->id && $document->tenant_id === $tenant->id, 403);
        abort_if(! $document->file_path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($document->file_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->response(
            $document->file_path,
            basename($document->file_path)
        );
    }

    public function agreements(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $letters = EngagementLetter::withoutGlobalScope('tenant')
            ->with('proposal')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->latest()
            ->get();

        return view('portal.agreements', compact('portalUser', 'client', 'tenant', 'letters'));
    }

    public function signAgreement(Request $request, EngagementLetter $letter): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($letter->client_id === $client->id && $letter->tenant_id === $tenant->id, 403);

        if ($letter->status === 'signed') {
            return back()->with('success', 'This agreement is already signed.');
        }

        $validated = $request->validate([
            'signed_by' => ['required', 'string', 'max:120'],
            'agree_terms' => ['accepted'],
        ]);

        $letter->update([
            'status' => 'signed',
            'signed_at' => now(),
            'signed_by' => $validated['signed_by'],
            'signed_ip' => $request->ip(),
            'signature_data' => $validated['signed_by'],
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

        $client->update(['status' => 'active', 'terms_accepted' => true]);

        \App\Services\NotificationService::notifyFirm(
            $tenant->id,
            $client->id,
            $client->manager_id,
            'agreement_signed',
            "Agreement Signed: {$client->company_name}",
            "{$validated['signed_by']} signed {$letter->reference} in the Client Portal.",
            route('app.clients.hub', ['client' => $client->id, 'section' => 'proposals'])
        );

        return back()->with('success', "Agreement {$letter->reference} signed electronically.");
    }

    public function deadlines(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $deadlines = EngagementDeadline::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->orderBy('due_date')
            ->get();

        $statutoryDeadlines = $deadlines->where('deadline_category', 'statutory');
        $submissionDeadlines = $deadlines->where('deadline_category', '!=', 'statutory');

        return view('portal.deadlines', compact('portalUser', 'client', 'tenant', 'statutoryDeadlines', 'submissionDeadlines'));
    }

    public function invoices(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $invoices = Invoice::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->latest('issue_date')
            ->get();

        return view('portal.invoices', compact('portalUser', 'client', 'tenant', 'invoices'));
    }

    public function messages(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $messages = Message::withoutGlobalScope('tenant')
            ->with('user')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->where('channel', '!=', 'internal_note')
            ->latest()
            ->get();

        return view('portal.messages', compact('portalUser', 'client', 'tenant', 'messages'));
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        Message::create([
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'user_id' => $client->manager_id,
            'channel' => 'portal',
            'subject' => "[Client] {$validated['subject']}",
            'body' => $validated['body'],
            'status' => 'received',
            'sent_at' => now(),
        ]);

        \App\Services\NotificationService::notifyFirm(
            $tenant->id,
            $client->id,
            $client->manager_id,
            'portal_message',
            "New Message from {$client->company_name}",
            $validated['subject'],
            route('app.clients.hub', ['client' => $client->id, 'section' => 'communication'])
        );

        return back()->with('success', 'Your message has been sent to your accounting team.');
    }

    public function forms(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        $forms = Form::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        $submissions = FormSubmission::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('client_id', $client->id)
            ->pluck('submitted_at', 'form_id');

        return view('portal.forms', compact('portalUser', 'client', 'tenant', 'forms', 'submissions'));
    }

    public function submitForm(Request $request, Form $form): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($form->tenant_id === $tenant->id && $form->is_active, 403);

        $validated = $request->validate([
            'responses' => ['required', 'array'],
        ]);

        FormSubmission::create([
            'tenant_id' => $tenant->id,
            'form_id' => $form->id,
            'client_id' => $client->id,
            'responses' => $validated['responses'],
            'submitted_at' => now(),
        ]);

        \App\Services\NotificationService::notifyFirm(
            $tenant->id,
            $client->id,
            $client->manager_id,
            'form_submitted',
            "Form Submitted: {$client->company_name}",
            "{$client->contact_name} submitted \"{$form->title}\" via Client Portal.",
            route('app.clients.hub', ['client' => $client->id, 'section' => 'portal'])
        );

        return back()->with('success', "Form \"{$form->title}\" submitted securely.");
    }

    public function profile(): View
    {
        [$portalUser, $client, $tenant] = $this->context();

        return view('portal.profile', compact('portalUser', 'client', 'tenant'));
    }

    public function openNotification(AppNotification $notification): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless(
            $notification->client_id === $client->id
            && $notification->tenant_id === $tenant->id
            && $notification->audience === AppNotification::AUDIENCE_CLIENT,
            403
        );

        if (is_null($notification->read_at)) {
            $notification->update(['read_at' => now()]);
        }

        return redirect($notification->link_url ?: route('portal.dashboard'));
    }

    public function markNotificationsRead(): RedirectResponse
    {
        [$portalUser, $client, $tenant] = $this->context();

        AppNotification::withoutGlobalScope('tenant')
            ->forClient($client->id)
            ->unread()
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function downloadInvoicePdf(\App\Models\Invoice $invoice, \App\Services\InvoiceDeliveryService $delivery)
    {
        [$portalUser, $client, $tenant] = $this->context();

        abort_unless($invoice->client_id === $client->id && $invoice->tenant_id === $tenant->id, 403);

        return response($delivery->generatePdfBytes($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$invoice->invoice_number}.pdf\"",
        ]);
    }
}
