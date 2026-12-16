<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CustomField;
use App\Models\DocumentTemplate;
use App\Models\Integration;
use App\Models\Office;
use App\Models\PracticeSetting;
use App\Models\Service;
use App\Models\User;
use App\Support\BusinevoCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $tenantId = auth()->user()->tenant_id;

        return view('app.settings.index', [
            'practice' => PracticeSetting::current(),
            'modules' => BusinevoCatalog::MODULES,
            'offices' => Office::orderBy('name')->get(),
            'users' => User::with('office')->where('tenant_id', $tenantId)->orderBy('name')->get(),
            'services' => Service::orderBy('sort_order')->get(),
            'customFields' => CustomField::all(),
            'templates' => DocumentTemplate::all(),
            'integrations' => Integration::orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function updatePractice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'practice_name' => ['required', 'string', 'max:150'],
            'business_type' => ['required', 'string', 'max:80'],
            'gradient_from' => ['required', 'string', 'max:20'],
            'gradient_to' => ['required', 'string', 'max:20'],
            'gradient_deg' => ['required', 'integer', 'min:0', 'max:360'],
            'use_emojis' => ['nullable', 'boolean'],
            'core_values_text' => ['nullable', 'string'],
            'xero_sync_enabled' => ['nullable', 'boolean'],
            'plan_clients_limit' => ['required', 'integer', 'min:5', 'max:30000'],
        ]);

        $coreValues = collect(preg_split('/\r\n|\r|\n/', $validated['core_values_text'] ?? ''))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        PracticeSetting::current()->update([
            'practice_name' => $validated['practice_name'],
            'business_type' => $validated['business_type'],
            'gradient_from' => $validated['gradient_from'],
            'gradient_to' => $validated['gradient_to'],
            'gradient_deg' => $validated['gradient_deg'],
            'use_emojis' => $request->boolean('use_emojis'),
            'core_values' => $coreValues,
            'xero_sync_enabled' => $request->boolean('xero_sync_enabled'),
            'plan_clients_limit' => $validated['plan_clients_limit'],
        ]);

        return back()->with('success', 'Practice settings updated.');
    }

    public function updateModuleAccess(Request $request): RedirectResponse
    {
        $enabled = $request->input('defaults', []);
        $defaults = [];

        foreach (array_keys(BusinevoCatalog::MODULES) as $key) {
            $defaults[$key] = in_array($key, $enabled, true);
        }

        PracticeSetting::current()->update(['module_defaults' => $defaults]);

        return back()->with('success', 'Practice-wide module access updated.');
    }

    public function storeOffice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'legal_entity' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:250'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        Office::create($validated);

        return back()->with('success', 'New office branch added.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:' . implode(',', array_keys(User::ROLES))],
            'approval_level' => ['nullable', 'integer', 'in:1,2,3'],
            'hourly_cost_rate' => ['nullable', 'numeric', 'min:0'],
            'office_id' => ['nullable', 'exists:offices,id'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $defaultLevel = match ($validated['role']) {
            'owner' => 3,
            'manager', 'admin' => 2,
            default => 1,
        };

        User::create([
            'tenant_id' => auth()->user()->tenant_id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'approval_level' => (int) ($validated['approval_level'] ?? $defaultLevel),
            'hourly_cost_rate' => (float) ($validated['hourly_cost_rate'] ?? 35.00),
            'office_id' => $validated['office_id'] ?? null,
            'job_title' => $validated['job_title'] ?? null,
            'password' => Hash::make($validated['password']),
            'avatar_color' => '#0F766E',
            'is_active' => true,
        ]);

        return back()->with('success', 'Team member invited (unlimited users included at £0 extra).');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'default_annual_fee' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        Service::create($validated + ['is_custom' => true, 'is_active' => true]);

        return back()->with('success', 'Custom service created.');
    }

    public function storeCustomField(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'field_type' => ['required', 'in:text,number,date,select,boolean'],
        ]);

        CustomField::create([
            'entity_type' => 'client',
            'name' => $validated['name'],
            'field_key' => Str::slug($validated['name'], '_'),
            'field_type' => $validated['field_type'],
        ]);

        return back()->with('success', 'Custom client field added.');
    }

    public function toggleIntegration(Integration $integration): RedirectResponse
    {
        $next = ! $integration->is_connected;
        $integration->update([
            'is_connected' => $next,
            'last_synced_at' => $next ? now() : null,
        ]);

        return back()->with('success', "{$integration->name} " . ($next ? 'connected' : 'disconnected') . '.');
    }

    public function configureIntegration(Request $request, Integration $integration): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'string', 'max:200'],
            'client_secret' => ['nullable', 'string', 'max:200'],
            'realm_id' => ['nullable', 'string', 'max:120'],
            'access_token' => ['nullable', 'string', 'max:1000'],
        ]);

        $integration->update([
            'config' => array_merge($integration->config ?? [], array_filter($validated, fn ($v) => $v !== null && $v !== '')),
        ]);

        return back()->with('success', "{$integration->name} credentials updated.");
    }

    public function syncIntegration(Integration $integration, \App\Services\AccountingSyncService $sync): RedirectResponse
    {
        $result = $sync->sync($integration);

        return back()->with('success', $result['message']);
    }
}
