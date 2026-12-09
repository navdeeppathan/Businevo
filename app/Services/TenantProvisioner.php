<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\DocumentTemplate;
use App\Models\Integration;
use App\Models\Office;
use App\Models\PracticeSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\BusinevoCatalog;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioner
{
    public function provision(array $data): User
    {
        $previousTenantId = TenantContext::id();

        try {
            return DB::transaction(function () use ($data) {
            $firmName = trim((string) ($data['firm_name'] ?? '')) ?: ($data['name'] . "'s Practice");
            $baseSlug = Str::slug($firmName) ?: 'practice';
            $slug = $baseSlug . '-' . strtolower(Str::random(5));

            $tenant = Tenant::create([
                'name' => $firmName,
                'slug' => $slug,
                'country' => 'United Kingdom',
                'jurisdiction' => 'England & Wales',
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'financial_year_end_month' => 3,
                'financial_year_end_day' => 31,
                'currency' => 'GBP',
                'timezone' => 'Europe/London',
                'trial_starts_at' => now(),
                'trial_ends_at' => now()->addDays(28),
                'plan_status' => 'trial',
                'plan_clients_limit' => 250,
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'owner',
                'job_title' => 'Managing Partner',
                'avatar_color' => '#0F8B8D',
                'is_active' => true,
                'last_login_at' => now(),
            ]);

            $tenant->update(['owner_user_id' => $user->id]);

            TenantContext::set($tenant->id);

            $office = Office::create([
                'tenant_id' => $tenant->id,
                'name' => 'Head Office',
                'legal_entity' => $firmName,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_primary' => true,
            ]);

            $user->update(['office_id' => $office->id]);

            PracticeSetting::create([
                'tenant_id' => $tenant->id,
                'practice_name' => $firmName,
                'business_type' => 'Limited Company',
                'contact_email' => $data['email'],
                'contact_phone' => $data['phone'] ?? null,
                'gradient_from' => '#172B4D',
                'gradient_to' => '#0F8B8D',
                'gradient_deg' => 135,
                'use_emojis' => false,
                'emojis' => [],
                'core_values' => [
                    'Calm, proactive communication',
                    'Zero missed statutory deadlines',
                    'Transparent fixed-fee value',
                ],
                'trial_starts_at' => now(),
                'trial_ends_at' => now()->addDays(28),
                'plan_status' => 'trial',
                'plan_clients_limit' => 250,
                'aml_credits' => 25,
                'module_defaults' => array_fill_keys(array_keys(BusinevoCatalog::MODULES), true),
            ]);

            foreach (BusinevoCatalog::integrationsList() as $int) {
                Integration::create([
                    'tenant_id' => $tenant->id,
                    'key' => $int['key'],
                    'name' => $int['name'],
                    'category' => $int['category'],
                    'description' => $int['description'],
                    'is_connected' => false,
                ]);
            }

            DocumentTemplate::create([
                'tenant_id' => $tenant->id,
                'name' => 'Standard Letter of Engagement',
                'category' => 'loe',
                'subject' => 'Your Engagement Letter & Schedule of Services',
                'content_html' => '<p>Thank you for appointing {{practice_name}} to act for {{client_name}}.</p><p>This engagement letter confirms the agreed services, scope of work, fee schedule, and regulatory terms.</p>',
                'is_default' => true,
            ]);

            AutomationRule::create([
                'tenant_id' => $tenant->id,
                'name' => 'Document Request Reminder (7 Days)',
                'trigger_event' => 'document_due_soon',
                'condition_summary' => '7 days before client document submission deadline',
                'action_type' => 'send_email',
                'template_subject' => 'Action Required: Outstanding Documents for {{client_name}}',
                'template_body' => 'Please upload your requested records via the Businevo Client Portal.',
                'is_active' => true,
            ]);

                return $user;
            });
        } finally {
            TenantContext::set($previousTenantId);
        }
    }
}
