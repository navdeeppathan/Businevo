<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\PracticeSetting;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    public function edit(): View
    {
        $tenant = Tenant::findOrFail(auth()->user()->tenant_id);
        $practice = PracticeSetting::current();

        return view('app.company-profile.edit', [
            'tenant' => $tenant,
            'practice' => $practice,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = Tenant::findOrFail(auth()->user()->tenant_id);
        $wasIncomplete = ! $tenant->isProfileCompleted();

        $validated = $request->validate([
            // Mandatory Firm Info
            'name' => ['required', 'string', 'max:180'],
            'country' => ['required', 'string', 'max:100'],
            'jurisdiction' => ['required', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'max:80'],
            'financial_year_end_month' => ['required', 'integer', 'min:1', 'max:12'],
            'financial_year_end_day' => ['required', 'integer', 'min:1', 'max:31'],

            // Optional Registration, Contact & Regulatory Info
            'entity_type' => ['nullable', 'string', 'max:80'],
            'company_registration_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'string', 'max:255'],
            'tax_registration_number' => ['nullable', 'string', 'max:60'],
            'vat_number' => ['nullable', 'string', 'max:40'],
            'regulatory_body' => ['nullable', 'string', 'max:100'],
            'membership_number' => ['nullable', 'string', 'max:80'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'preferences' => ['nullable', 'array'],
        ]);

        $logoPath = $tenant->logo_path;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('tenant-logos', 'public');
        }

        $tenant->update([
            'name' => $validated['name'],
            'country' => $validated['country'],
            'jurisdiction' => $validated['jurisdiction'],
            'currency' => $validated['currency'],
            'timezone' => $validated['timezone'],
            'financial_year_end_month' => $validated['financial_year_end_month'],
            'financial_year_end_day' => $validated['financial_year_end_day'],
            'entity_type' => $validated['entity_type'] ?? null,
            'company_registration_number' => $validated['company_registration_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'website' => $validated['website'] ?? null,
            'tax_registration_number' => $validated['tax_registration_number'] ?? null,
            'vat_number' => $validated['vat_number'] ?? null,
            'regulatory_body' => $validated['regulatory_body'] ?? null,
            'membership_number' => $validated['membership_number'] ?? null,
            'logo_path' => $logoPath,
            'preferences' => array_merge($tenant->preferences ?? [], $validated['preferences'] ?? []),
            'profile_completed_at' => $tenant->profile_completed_at ?? now(),
        ]);

        PracticeSetting::current()->update([
            'practice_name' => $validated['name'],
            'business_type' => $validated['entity_type'] ?? 'Limited Company',
            'company_number' => $validated['company_registration_number'] ?? null,
            'vat_number' => $validated['vat_number'] ?? null,
            'vat_registered' => ! empty($validated['vat_number']),
            'contact_email' => $validated['email'] ?? null,
            'contact_phone' => $validated['phone'] ?? null,
            'logo_path' => $logoPath,
        ]);

        if ($wasIncomplete) {
            return redirect()->route('app.services.index')
                ->with('success', 'Accounting firm profile saved! Now define the services your practice offers.');
        }

        return back()->with('success', 'Accounting firm profile updated.');
    }
}
