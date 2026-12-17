<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Office;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $query = Client::with(['office', 'manager']);

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%")
                    ->orWhere('company_number', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($officeId = $request->get('office_id')) {
            $query->where('office_id', $officeId);
        }
        if ($managerId = $request->get('manager_id')) {
            $query->where('manager_id', $managerId);
        }
        if ($vatQuarter = $request->get('vat_quarter')) {
            $query->where('vat_quarter_end', $vatQuarter);
        }

        return view('app.clients.index', [
            'clients' => $query->orderBy('id')->paginate(25)->withQueryString(),
            'totalClientsCount' => Client::count(),
            'offices' => Office::orderBy('name')->get(),
            'users' => User::where('tenant_id', auth()->user()->tenant_id)->where('is_active', true)->orderBy('name')->get(),
            'customFields' => CustomField::where('entity_type', 'client')->get(),
        ]);
    }

    public function quickSearch(Request $request): \Illuminate\Http\JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }

        $clients = Client::where('status', '!=', 'archived')
            ->where(function ($query) use ($q) {
                $query->where('company_name', 'like', "%{$q}%")
                    ->orWhere('contact_name', 'like', "%{$q}%")
                    ->orWhere('contact_email', 'like', "%{$q}%")
                    ->orWhere('contact_phone', 'like', "%{$q}%")
                    ->orWhere('utr', 'like', "%{$q}%")
                    ->orWhere('vat_number', 'like', "%{$q}%")
                    ->orWhere('company_number', 'like', "%{$q}%");
            })
            ->orderBy('company_name')
            ->limit(10)
            ->get(['id', 'company_name', 'business_type', 'status', 'contact_name', 'contact_email', 'contact_phone']);

        return response()->json($clients);
    }

    public function create(Request $request): View
    {
        $type = $request->get('type', 'Limited Company');
        $tenantId = auth()->user()->tenant_id;

        return view('app.clients.create', [
            'clientType' => $type,
            'offices' => Office::orderBy('name')->get(),
            'users' => User::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'services' => Service::with('pricingSlabs')->where('is_active', true)->orderBy('category')->orderBy('sort_order')->orderBy('name')->get(),
            'existingCompanyNumbers' => Client::whereNotNull('company_number')->pluck('company_number')->map(fn ($n) => strtoupper(trim($n)))->values()->all(),
            'sicCatalog' => \App\Support\BusinevoCatalog::ukSicCodes(),
        ]);
    }

    public function store(
        Request $request,
        \App\Services\EngagementActivator $activator,
        \App\Services\ClientPortalProvisioner $portalProvisioner
    ): RedirectResponse {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:180'],
            'business_type' => ['required', 'string', 'max:60'],
            'jurisdiction' => ['nullable', 'string', 'max:60'],
            'client_subtype' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:prospect,onboarding,active,archived,disengaged'],
            'company_number' => ['nullable', 'string', 'max:30'],
            'company_status' => ['nullable', 'string', 'max:40'],
            'auth_code' => ['nullable', 'string', 'max:40'],
            'e_reminders' => ['nullable', 'boolean'],
            'sic_codes' => ['nullable', 'array'],
            'engage_date' => ['nullable', 'date'],
            'incorporation_date' => ['nullable', 'date'],
            'year_end_date' => ['nullable', 'date'],
            'accounts_next_due' => ['nullable', 'date'],
            'accounts_last_made_up_to' => ['nullable', 'date'],
            'confirmation_statement_date' => ['nullable', 'date'],
            'confirmation_next_due' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'utr' => ['nullable', 'string', 'max:30'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'office_id' => ['nullable', 'exists:offices,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'previous_names_json' => ['nullable', 'string'],
            'officers_json' => ['nullable', 'string'],
            'filing_history_json' => ['nullable', 'string'],
            'ch_source' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['exists:services,id'],
            'metrics' => ['nullable', 'array'],
            'overrides' => ['nullable', 'array'],
            'discounts' => ['nullable', 'array'],
            'generate_proposal' => ['nullable', 'boolean'],
            'activate_immediately' => ['nullable', 'boolean'],
        ]);

        $companyNumber = ! empty($validated['company_number'])
            ? strtoupper(trim($validated['company_number']))
            : null;

        if ($companyNumber && Client::where('tenant_id', $tenantId)->where('company_number', $companyNumber)->exists()) {
            return back()->withInput()->withErrors([
                'company_number' => "A client with Companies House number {$companyNumber} already exists in your practice.",
            ]);
        }

        $previousNames = json_decode($request->input('previous_names_json') ?: '[]', true) ?: [];
        $officers = json_decode($request->input('officers_json') ?: '[]', true) ?: [];
        $filingHistory = json_decode($request->input('filing_history_json') ?: '[]', true) ?: [];

        $individuals = collect($officers)->map(fn ($o) => [
            'name' => $o['name'] ?? '',
            'role' => $o['role'] ?? 'Director',
            'email' => '',
        ])->values()->all();

        $chSource = $validated['ch_source'] ?? ($companyNumber ? 'companies_house_api' : 'manual');

        $client = Client::create([
            'tenant_id' => $tenantId,
            'office_id' => $validated['office_id'] ?? Office::first()?->id,
            'manager_id' => $validated['manager_id'] ?? auth()->id(),
            'business_type' => $validated['business_type'],
            'jurisdiction' => $validated['jurisdiction'] ?? 'England & Wales',
            'client_subtype' => $validated['client_subtype'] ?? 'Limited by Shares',
            'company_name' => $validated['company_name'],
            'company_number' => $companyNumber,
            'company_status' => $validated['company_status'] ?? 'active',
            'auth_code' => $validated['auth_code'] ?? null,
            'e_reminders' => $request->boolean('e_reminders'),
            'sic_codes' => $validated['sic_codes'] ?? [],
            'previous_names' => $previousNames,
            'officers_data' => $officers,
            'filing_history' => $filingHistory,
            'ch_source' => $chSource,
            'ch_last_synced_at' => $chSource !== 'manual' ? now() : null,
            'vat_number' => $validated['vat_number'] ?? null,
            'utr' => $validated['utr'] ?? null,
            'contact_name' => $validated['contact_name'],
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'addresses' => ! empty($validated['address']) ? [['type' => 'Registered Office', 'details' => $validated['address'], 'default' => true]] : [],
            'related_individuals' => $individuals,
            'engage_date' => $validated['engage_date'] ?? now()->toDateString(),
            'incorporation_date' => $validated['incorporation_date'] ?? null,
            'year_end_date' => $validated['year_end_date'] ?? null,
            'accounts_next_due' => $validated['accounts_next_due'] ?? null,
            'accounts_last_made_up_to' => $validated['accounts_last_made_up_to'] ?? null,
            'confirmation_statement_date' => $validated['confirmation_statement_date'] ?? null,
            'confirmation_next_due' => $validated['confirmation_next_due'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $selectedServiceIds = $validated['service_ids'] ?? [];
        $createdEngagements = [];
        if (! empty($selectedServiceIds)) {
            $createdEngagements = $activator->createFromServices(
                $client,
                $selectedServiceIds,
                $validated['metrics'] ?? [],
                $validated['overrides'] ?? [],
                $validated['discounts'] ?? [],
                $request->boolean('generate_proposal', true),
                $request->boolean('activate_immediately', false)
            );
        }

        $inviteResult = $portalProvisioner->provisionAndSendWelcome($client, $createdEngagements);
        \App\Services\ClientFolderInitializer::ensureDefaultFolders($client);

        \App\Services\NotificationService::notifyClient(
            $client,
            'client_onboarded',
            'Welcome to Your Client Portal',
            'Your account has been created' . (! empty($selectedServiceIds) ? ' with ' . count($selectedServiceIds) . ' service(s).' : '.'),
            route('portal.dashboard')
        );

        $flash = "Client {$client->company_name} created"
            . (! empty($selectedServiceIds) ? ' with ' . count($selectedServiceIds) . ' service engagement(s)' : '')
            . ($inviteResult ? " and portal login credentials sent to {$client->contact_email}." : '.');

        return redirect()->route('app.clients.hub', ['client' => $client->id, 'section' => ! empty($selectedServiceIds) ? 'engagements' : 'overview'])
            ->with('success', $flash);
    }

    public function sendPortalInvite(Client $client, \App\Services\ClientPortalProvisioner $portalProvisioner): RedirectResponse
    {
        if (empty($client->contact_email)) {
            return back()->withErrors(['contact_email' => 'Please add a contact email address before sending portal credentials.']);
        }

        $engagements = $client->engagements()->get()->all();
        $result = $portalProvisioner->provisionAndSendWelcome($client, $engagements);

        \App\Services\NotificationService::notifyClient(
            $client,
            'portal_invite',
            'Portal Login Credentials Sent',
            "New portal login credentials were sent to {$client->contact_email}.",
            route('portal.dashboard')
        );

        return back()->with('success', "Client portal welcome email & new temporary password sent to {$client->contact_email}."
            . ($result && ! $result['mail_sent'] ? ' (Logged in Communication timeline — verify SMTP config for live email delivery.)' : ''));
    }

    public function refreshFromCompaniesHouse(Client $client, \App\Services\CompaniesHouseService $ch): RedirectResponse
    {
        if (empty($client->company_number)) {
            return back()->withErrors(['company_number' => 'This client does not have a Companies House number to sync.']);
        }

        $profile = $ch->getCompanyProfile($client->company_number);
        if (! $profile || ! empty($profile['error'])) {
            return back()->withErrors(['company_number' => $profile['error'] ?? 'Company not found on Companies House.']);
        }

        $client->update([
            'company_name' => $profile['company_name'] ?: $client->company_name,
            'company_status' => $profile['company_status'] ?? $client->company_status,
            'jurisdiction' => $profile['jurisdiction'] ?? $client->jurisdiction,
            'address' => $profile['address_single'] ?: $client->address,
            'postal_code' => $profile['postal_code'] ?: $client->postal_code,
            'sic_codes' => $profile['sic_codes'] ?: $client->sic_codes,
            'previous_names' => $profile['previous_names'] ?? $client->previous_names,
            'officers_data' => $profile['officers'] ?? $client->officers_data,
            'filing_history' => $profile['filing_history'] ?? $client->filing_history,
            'incorporation_date' => $profile['date_of_creation'] ?: $client->incorporation_date,
            'accounts_next_due' => $profile['accounts_next_due'] ?: $client->accounts_next_due,
            'accounts_last_made_up_to' => $profile['accounts_last_made_up_to'] ?: $client->accounts_last_made_up_to,
            'confirmation_next_due' => $profile['confirmation_next_due'] ?: $client->confirmation_next_due,
            'ch_source' => $profile['mode'],
            'ch_last_synced_at' => now(),
        ]);

        \App\Services\NotificationService::notifyClient(
            $client,
            'ch_synced',
            'Company Profile Synced',
            'Your Companies House details were refreshed by your accounting team.',
            route('portal.profile')
        );

        return back()->with('success', 'Company details refreshed from Companies House.');
    }

    public function show(Request $request, Client $client, ?string $section = null): View
    {
        $tenantId = auth()->user()->tenant_id;

        $client->load([
            'office', 'manager', 'deals', 'proposals', 'engagementLetters',
            'jobs.assignee', 'jobs.checklists', 'timeLogs.user', 'invoices', 'amlChecks',
            'portalDocuments.folder', 'messages.user',
            'engagements.documents', 'engagements.deadlines',
            'engagementDocuments', 'engagementDeadlines.assignee',
        ]);

        \App\Services\ClientFolderInitializer::ensureDefaultFolders($client);

        $currentFolder = null;
        $breadcrumbs = collect();
        if ($folderId = $request->get('folder')) {
            $currentFolder = \App\Models\ClientFolder::where('client_id', $client->id)->find($folderId);
            $cursor = $currentFolder;
            while ($cursor) {
                $breadcrumbs->prepend($cursor);
                $cursor = $cursor->parent;
            }
        }

        $folders = \App\Models\ClientFolder::where('client_id', $client->id)
            ->where('parent_id', $currentFolder?->id)
            ->withCount(['children', 'documents'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $folderFiles = $currentFolder
            ? $currentFolder->documents()->with('uploader')->get()
            : collect();

        $section = $section ?: $request->get('section', 'overview');

        return view('app.clients.show', [
            'client' => $client,
            'activeSection' => $section,
            'currentFolder' => $currentFolder,
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders,
            'folderFiles' => $folderFiles,
            'filesViewMode' => $request->get('view', 'grid'),
            'offices' => Office::orderBy('name')->get(),
            'users' => User::where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'services' => Service::with('pricingSlabs')->where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'customFields' => CustomField::where('entity_type', 'client')->get(),
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:180'],
            'business_type' => ['required', 'string', 'max:60'],
            'client_subtype' => ['nullable', 'string', 'max:80'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_title' => ['nullable', 'string', 'max:40'],
            'contact_middle_name' => ['nullable', 'string', 'max:80'],
            'contact_surname' => ['nullable', 'string', 'max:80'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'office_id' => ['nullable', 'exists:offices,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'company_number' => ['nullable', 'string', 'max:30'],
            'auth_code' => ['nullable', 'string', 'max:40'],
            'e_reminders' => ['nullable', 'boolean'],
            'vat_number' => ['nullable', 'string', 'max:30'],
            'utr' => ['nullable', 'string', 'max:30'],
            'turnover_band' => ['nullable', 'string', 'max:80'],
            'annual_turnover' => ['nullable', 'numeric', 'min:0'],
            'year_end_date' => ['nullable', 'date'],
            'incorporation_date' => ['nullable', 'date'],
            'engage_date' => ['nullable', 'date'],
            'confirmation_statement_date' => ['nullable', 'date'],
            'vat_quarter_end' => ['nullable', 'string', 'max:30'],
            'marketing_source' => ['nullable', 'string', 'max:100'],
            'trade' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:prospect,onboarding,active,archived,disengaged'],
            'aml_risk_level' => ['nullable', 'in:low,medium,high'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'sic_codes' => ['nullable', 'array'],
            'custom_fields' => ['nullable', 'array'],
        ]);

        if ($request->has('e_reminders')) {
            $validated['e_reminders'] = $request->boolean('e_reminders');
        }

        if ($request->has('custom_fields')) {
            $validated['custom_fields'] = array_merge($client->custom_fields ?? [], $validated['custom_fields']);
        }

        $client->update($validated);

        \App\Services\NotificationService::notifyClient(
            $client,
            'profile_updated',
            'Account Details Updated',
            'Your accounting team updated your company profile.',
            route('portal.profile')
        );

        return back()->with('success', 'Client record updated.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('app.clients.index')->with('success', 'Client removed.');
    }
}
