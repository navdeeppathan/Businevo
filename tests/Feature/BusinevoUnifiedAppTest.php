<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\EngagementLetter;
use App\Models\PracticeSetting;
use App\Models\User;
use App\Support\BusinevoCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinevoUnifiedAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pricing_tiers_match_businevo_schedule(): void
    {
        $this->assertSame(9, BusinevoCatalog::calculateMonthlyPrice(5)['total_price']);
        $this->assertSame(89, BusinevoCatalog::calculateMonthlyPrice(250)['total_price']);
        $this->assertSame(93, BusinevoCatalog::calculateMonthlyPrice(250, true)['total_price']);
        $this->assertSame(249, BusinevoCatalog::calculateMonthlyPrice(1000)['total_price']);
        $this->assertSame(6034, BusinevoCatalog::calculateMonthlyPrice(30000)['total_price']);
        $this->assertTrue(BusinevoCatalog::calculateMonthlyPrice(30001)['enterprise']);
    }

    public function test_all_public_marketing_and_tool_routes_render(): void
    {
        foreach ([
            '/',
            '/features',
            '/features/aml',
            '/features/pipeline',
            '/integrations',
            '/pricing',
            '/tools',
            '/tools/company-deadlines-calculator',
            '/tools/mtd-income-tax-checker',
            '/tools/engagement-letter-builder',
            '/watch-demo',
            '/claude',
            '/contact-us',
            '/free-trial',
            '/register',
            '/login',
            '/api/loginScreenDetails/practice',
            '/api/diag',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_free_trial_registration_activates_28_day_trial_in_unified_site(): void
    {
        $response = $this->post('/register', [
            'business_type' => 'Limited Company',
            'business_name' => 'Nexteck Accounting',
            'is_vat_registered' => '1',
            'name' => 'Test Partner',
            'email' => 'partner@nexteck-demo.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'plan_clients_limit' => 250,
        ]);

        $response->assertRedirect('/app/dashboard');
        $this->assertAuthenticated();
        $this->assertSame('Nexteck Accounting', PracticeSetting::current()->practice_name);
        $this->assertGreaterThanOrEqual(27, PracticeSetting::current()->trialDaysRemaining());
    }

    public function test_authenticated_workspace_pages_load_and_e_signature_works(): void
    {
        $admin = User::where('email', 'admin@bisnoiapp.test')->firstOrFail();

        $this->actingAs($admin);

        foreach ([
            '/app/home',
            '/app/dashboard',
            '/app/clients',
            '/app/clients/add?type=Limited%20Company',
            '/app/deals',
            '/app/proposals',
            '/app/jobs',
            '/app/workflows',
            '/app/time-logs',
            '/app/invoicing',
            '/app/aml',
            '/app/communications',
            '/app/portal',
            '/app/settings',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }

        $letter = EngagementLetter::where('status', 'sent')->firstOrFail();
        $this->get('/sign/' . $letter->signing_token)->assertOk();

        $this->post('/sign/' . $letter->signing_token, [
            'signed_by' => 'Marcus Reid',
            'agree_terms' => '1',
        ])->assertRedirect();

        $letter->refresh();
        $this->assertSame('signed', $letter->status);
        $this->assertSame('Marcus Reid', $letter->signed_by);
        $this->assertSame('active', $letter->client->fresh()->status);

        $client = Client::firstOrFail();
        $this->get('/portal-qr/' . $client->portal_qr_token)->assertOk();

        // 10-step client wizard save
        $this->post('/app/clients', [
            'business_type' => 'Limited Company',
            'client_subtype' => 'Limited by Shares',
            'status' => 'active',
            'company_name' => 'Nexteck Limited',
            'company_number' => '14589210',
            'ard_month' => 'Jun',
            'ard_day' => 30,
            'cs01_month' => 'Jan',
            'cs01_day' => 1,
            'services_json' => json_encode([['name' => 'Bookkeeping', 'fee' => 1200, 'state' => 'active']]),
            'terms_json' => json_encode(['paymentDueDays' => '7']),
            'total_annual_fee' => 1200,
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', [
            'company_name' => 'Nexteck Limited',
            'client_subtype' => 'Limited by Shares',
        ]);

        // Companies House search & profile import endpoints
        $this->getJson('/app/companies-house/search?q=15786838')
            ->assertOk()
            ->assertJsonFragment([
                'company_number' => '15786838',
                'title' => 'NEXTECK LIMITED',
            ]);

        $this->getJson('/app/companies-house/company/15786838')
            ->assertOk()
            ->assertJsonFragment([
                'company_name' => 'NEXTECK LIMITED',
                'date_of_creation' => '2024-06-18',
            ]);

        // Global client quick-search & Deals create/export
        $this->getJson('/app/clients/quick-search?q=Coffee')
            ->assertOk()
            ->assertJsonFragment(['company_name' => 'Coffee and Cake Ltd']);

        $this->post('/app/deals', [
            'title' => 'Monthly Retainer Deal',
            'assigned_to' => $admin->id,
            'stage' => 'new',
            'priority' => 'high',
            'fee_mode' => 'manual',
            'fee_period' => 'monthly',
            'manual_fee' => 150,
            'next_follow_up_date' => now()->addDay()->toDateString(),
            'expected_close_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('deals', [
            'title' => 'Monthly Retainer Deal',
            'annual_value' => 1800,
            'fee_period' => 'monthly',
        ]);

        $this->get('/app/deals/export')->assertOk();
    }
}
