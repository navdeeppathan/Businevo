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
            'users' => User::where('is_active', true)->orderBy('name')->get(),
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

        return view('app.clients.create', [
            'clientType' => $type,
            'offices' => Office::orderBy('name')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'services' => Service::where('is_active', true)->orderBy('sort_order')->get(),
            'existingNames' => Client::pluck('company_name')->map(fn ($n) => strtolower(trim($n)))->values()->all(),
            'sicCatalog' => \App\Support\BusinevoCatalog::ukSicCodes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:180'],
            'business_type' => ['required', 'string', 'max:60'],
            'client_subtype' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:prospect,onboarding,active,archived,disengaged'],
            'company_number' => ['nullable', 'string', 'max:30'],
            'auth_code' => ['nullable', 'string', 'max:40'],
            'e_reminders' => ['nullable', 'boolean'],
            'sic_codes' => ['nullable', 'array'],
            'engage_date' => ['nullable', 'date'],
            'incorporation_date' => ['nullable', 'date'],
            'year_end_date' => ['nullable', 'date'],
            'marketing_source' => ['nullable', 'string', 'max:100'],
            'trade' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'office_id' => ['nullable', 'exists:offices,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'addresses_json' => ['nullable', 'string'],
            'individuals_json' => ['nullable', 'string'],
            'businesses_json' => ['nullable', 'string'],
            'services_json' => ['nullable', 'string'],
            'catchup_json' => ['nullable', 'string'],
            'external_json' => ['nullable', 'string'],
            'terms_json' => ['nullable', 'string'],
            'ard_month' => ['nullable', 'string', 'max:10'],
            'ard_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'cs01_month' => ['nullable', 'string', 'max:10'],
            'cs01_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'total_annual_fee' => ['nullable', 'numeric', 'min:0'],
            'terms_accepted' => ['nullable', 'boolean'],
        ]);

        $addresses = json_decode($request->input('addresses_json') ?: '[]', true) ?: [];
        $individuals = json_decode($request->input('individuals_json') ?: '[]', true) ?: [];
        $businesses = json_decode($request->input('businesses_json') ?: '[]', true) ?: [];
        $servicesPricing = json_decode($request->input('services_json') ?: '[]', true) ?: [];
        $catchupFees = json_decode($request->input('catchup_json') ?: '[]', true) ?: [];
        $externalSystems = json_decode($request->input('external_json') ?: '[]', true) ?: [];
        $termsData = json_decode($request->input('terms_json') ?: '[]', true) ?: [];

        $yearEndDate = $validated['year_end_date'] ?? null;
        if (! $yearEndDate && ! empty($validated['ard_month']) && ! empty($validated['ard_day'])) {
            $monthNum = date('m', strtotime($validated['ard_month'] . ' 1'));
            $yearEndDate = now()->year . '-' . $monthNum . '-' . str_pad((string) $validated['ard_day'], 2, '0', STR_PAD_LEFT);
        }

        $cs01Date = null;
        if (! empty($validated['cs01_month']) && ! empty($validated['cs01_day'])) {
            $monthNum = date('m', strtotime($validated['cs01_month'] . ' 1'));
            $cs01Date = now()->year . '-' . $monthNum . '-' . str_pad((string) $validated['cs01_day'], 2, '0', STR_PAD_LEFT);
        }

        $primaryContact = $individuals[0]['name'] ?? ($validated['contact_name'] ?? $validated['company_name']);

        $client = Client::create([
            'office_id' => $validated['office_id'] ?? Office::first()?->id,
            'manager_id' => $validated['manager_id'] ?? auth()->id(),
            'business_type' => $validated['business_type'],
            'client_subtype' => $validated['client_subtype'] ?? 'Limited by Shares',
            'company_name' => $validated['company_name'],
            'company_number' => $validated['company_number'] ?? null,
            'auth_code' => $validated['auth_code'] ?? null,
            'e_reminders' => $request->boolean('e_reminders'),
            'sic_codes' => $validated['sic_codes'] ?? [],
            'contact_name' => $primaryContact,
            'contact_title' => $individuals[0]['title'] ?? null,
            'contact_surname' => $individuals[0]['surname'] ?? null,
            'contact_email' => $individuals[0]['email'] ?? ($validated['contact_email'] ?? null),
            'contact_phone' => $individuals[0]['phone'] ?? ($validated['contact_phone'] ?? null),
            'address' => $addresses[0]['details'] ?? null,
            'addresses' => $addresses,
            'related_individuals' => $individuals,
            'related_businesses' => $businesses,
            'services_pricing' => $servicesPricing,
            'catchup_fees' => $catchupFees,
            'external_systems' => $externalSystems,
            'custom_fields' => ['terms' => $termsData],
            'total_annual_fee' => $validated['total_annual_fee'] ?? 0,
            'terms_accepted' => $request->boolean('terms_accepted', true),
            'engage_date' => $validated['engage_date'] ?? now()->toDateString(),
            'incorporation_date' => $validated['incorporation_date'] ?? null,
            'year_end_date' => $yearEndDate,
            'confirmation_statement_date' => $cs01Date,
            'marketing_source' => $validated['marketing_source'] ?? 'default: not set',
            'trade' => $validated['trade'] ?? 'default: TBC',
            'status' => $validated['status'],
        ]);

        return redirect()->route('app.clients.hub', ['client' => $client->id, 'section' => 'overview'])
            ->with('success', "Client {$client->company_name} created.");
    }

    public function show(Request $request, Client $client, ?string $section = null): View
    {
        $client->load([
            'office', 'manager', 'deals', 'proposals', 'engagementLetters',
            'jobs.assignee', 'jobs.checklists', 'timeLogs.user', 'invoices', 'amlChecks',
            'portalDocuments', 'messages.user',
        ]);

        $section = $section ?: $request->get('section', 'overview');

        return view('app.clients.show', [
            'client' => $client,
            'activeSection' => $section,
            'offices' => Office::orderBy('name')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'services' => Service::where('is_active', true)->orderBy('sort_order')->get(),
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

        return back()->with('success', 'Client record updated.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('app.clients.index')->with('success', 'Client removed.');
    }
}
