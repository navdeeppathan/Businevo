<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\PracticeJob;
use App\Models\Service;
use App\Models\User;
use App\Services\ServicePricingCalculator;
use App\Services\TenantProvisioner;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantPracticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_tenant_registration_profile_and_strict_isolation(): void
    {
        $provisioner = app(TenantProvisioner::class);

        $ownerA = $provisioner->provision([
            'name' => 'Alice Firm A',
            'email' => 'alice@firma.test',
            'password' => 'password123',
        ]);
        $ownerB = $provisioner->provision([
            'name' => 'Bob Firm B',
            'email' => 'bob@firmb.test',
            'password' => 'password123',
        ]);

        $this->assertNotSame($ownerA->tenant_id, $ownerB->tenant_id);

        // Firm A completes profile & creates a client
        $this->actingAs($ownerA);
        TenantContext::set($ownerA->tenant_id);

        $this->put('/app/company-profile', [
            'name' => 'Alice & Co Accountants',
            'country' => 'United Kingdom',
            'jurisdiction' => 'England & Wales',
            'currency' => 'GBP',
            'timezone' => 'Europe/London',
            'financial_year_end_month' => 3,
            'financial_year_end_day' => 31,
            'regulatory_body' => 'ICAEW',
        ])->assertRedirect('/app/services');

        $this->post('/app/clients', [
            'company_name' => 'Alpha Tech Ltd',
            'business_type' => 'Limited Company',
            'status' => 'active',
            'company_number' => '15786838',
            'contact_name' => 'Alpha Director',
        ])->assertRedirect();

        // Duplicate CH number in Firm A must fail
        $this->post('/app/clients', [
            'company_name' => 'Alpha Tech Duplicate',
            'business_type' => 'Limited Company',
            'status' => 'active',
            'company_number' => '15786838',
            'contact_name' => 'Alpha Director',
        ])->assertSessionHasErrors('company_number');

        // Firm B logs in -> must NOT see Firm A's client or services, and CAN onboard same CH number in its own tenant
        $this->actingAs($ownerB);
        TenantContext::set($ownerB->tenant_id);

        $this->assertSame(0, Client::count());
        $this->assertSame(0, Service::count());

        $this->post('/app/clients', [
            'company_name' => 'Alpha Tech Ltd',
            'business_type' => 'Limited Company',
            'status' => 'active',
            'company_number' => '15786838',
            'contact_name' => 'Bob Client Contact',
        ])->assertRedirect();

        $this->assertSame(1, Client::count());
        TenantContext::clear();
    }

    public function test_dynamic_service_pricing_overlap_validation_and_engagement_immutability(): void
    {
        $owner = app(TenantProvisioner::class)->provision([
            'name' => 'Sarah Partner',
            'email' => 'sarah@practice.test',
            'password' => 'password123',
        ]);

        $this->actingAs($owner);
        TenantContext::set($owner->tenant_id);

        // Overlapping slabs must be rejected
        $this->post('/app/services', [
            'name' => 'Monthly Bookkeeping',
            'code' => 'BK-01',
            'category' => 'Bookkeeping',
            'frequency' => 'monthly',
            'pricing_model' => 'progressive_slab',
            'currency' => 'GBP',
            'tax_rate' => 20,
            'slabs' => [
                ['min_value' => 0, 'max_value' => 100, 'flat_fee' => 50, 'unit_price' => 1],
                ['min_value' => 80, 'max_value' => 200, 'flat_fee' => 0, 'unit_price' => 2],
            ],
        ])->assertSessionHasErrors('slabs');

        // Valid service with progressive slabs, conditional docs, internal & statutory deadlines, and workflow stages
        $this->post('/app/services', [
            'name' => 'Monthly Bookkeeping',
            'code' => 'BK-01',
            'category' => 'Bookkeeping',
            'frequency' => 'monthly',
            'pricing_model' => 'progressive_slab',
            'currency' => 'GBP',
            'tax_rate' => 20,
            'slabs' => [
                ['min_value' => 0, 'max_value' => 100, 'flat_fee' => 50, 'unit_price' => 1],
                ['min_value' => 100, 'max_value' => 250, 'flat_fee' => 0, 'unit_price' => 0.8],
            ],
            'documents' => [
                [
                    'name' => 'Bank Statements',
                    'requirement_type' => 'mandatory',
                    'due_offset_days' => 7,
                ],
                [
                    'name' => 'Certificate of Incorporation',
                    'requirement_type' => 'conditional',
                    'condition_entity_types' => ['Limited Company'],
                    'due_offset_days' => 7,
                ],
                [
                    'name' => 'Self Assessment UTR Letter',
                    'requirement_type' => 'conditional',
                    'condition_entity_types' => ['Sole Trader'],
                    'due_offset_days' => 7,
                ],
            ],
            'deadlines' => [
                ['title' => 'Internal Bookkeeping Close', 'deadline_category' => 'internal_processing', 'day_type' => 'working', 'offset_days' => 10],
                ['title' => 'VAT Return Statutory Filing', 'deadline_category' => 'statutory', 'day_type' => 'calendar', 'offset_days' => 37],
            ],
            'stages' => [
                ['name' => 'Document Collection', 'due_offset_days' => 5],
                ['name' => 'Reconciliation & Review', 'due_offset_days' => 12],
            ],
        ])->assertRedirect();

        $service = Service::firstOrFail();

        // Verify progressive slab pricing calculation: 150 items => 50 + 100*1 + 50*0.8 = 190 net, 228 total (20% VAT)
        $calc = app(ServicePricingCalculator::class)->calculate($service, 150);
        $this->assertSame(190.0, $calc['net_fee']);
        $this->assertSame(228.0, $calc['total_fee']);

        // Create Limited Company client & activate engagement
        $client = Client::create([
            'tenant_id' => $owner->tenant_id,
            'business_type' => 'Limited Company',
            'company_name' => 'Beta Ltd',
            'contact_name' => 'Beta Director',
            'status' => 'active',
        ]);

        $this->post("/app/clients/{$client->id}/engagements", [
            'service_ids' => [$service->id],
            'metrics' => [$service->id => 150],
            'activate_immediately' => '1',
        ])->assertRedirect();

        $engagement = ClientEngagement::firstOrFail();
        $this->assertSame('active', $engagement->status);
        $this->assertSame(190.0, (float) $engagement->agreed_fee);

        // Conditional document filtering: Limited Company gets Bank Statements + Certificate of Incorporation (NOT Sole Trader UTR)
        $this->assertSame(2, EngagementDocument::where('client_engagement_id', $engagement->id)->count());
        $this->assertSame(2, EngagementDeadline::where('client_engagement_id', $engagement->id)->count());
        $this->assertSame(1, PracticeJob::where('client_id', $client->id)->count());

        // Updating service template later MUST NOT change existing engagement price/name
        $service->update(['name' => 'Renamed Bookkeeping v2', 'base_price' => 999]);
        $engagement->refresh();
        $this->assertSame('Monthly Bookkeeping', $engagement->service_name);
        $this->assertSame(190.0, (float) $engagement->agreed_fee);

        // Creating a new client WITH service_ids selected directly on Client Create page
        $this->post('/app/clients', [
            'business_type' => 'Limited Company',
            'company_name' => 'Gamma Services Ltd',
            'company_number' => '99887766',
            'contact_name' => 'Gamma Director',
            'status' => 'active',
            'service_ids' => [$service->id],
            'metrics' => [$service->id => 100],
            'activate_immediately' => '1',
        ])->assertRedirect();

        $gamma = Client::where('company_name', 'Gamma Services Ltd')->firstOrFail();
        $this->assertSame(1, $gamma->engagements()->count());
        $this->assertSame('active', $gamma->engagements()->first()->status);

        TenantContext::clear();
    }
}
