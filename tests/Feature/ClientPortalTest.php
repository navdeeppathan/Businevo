<?php

namespace Tests\Feature;

use App\Mail\ClientWelcomeMail;
use App\Models\Client;
use App\Models\ClientPortalUser;
use App\Models\EngagementDocument;
use App\Models\Service;
use App\Services\ClientPortalProvisioner;
use App\Services\TenantProvisioner;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_onboarding_sends_welcome_email_with_services_and_portal_login_works(): void
    {
        Mail::fake();
        Storage::fake('public');

        $owner = app(TenantProvisioner::class)->provision([
            'name' => 'Practice Admin',
            'email' => 'admin@portaltest.test',
            'password' => 'password123',
        ]);

        $this->actingAs($owner);
        TenantContext::set($owner->tenant_id);

        $service = Service::create([
            'tenant_id' => $owner->tenant_id,
            'name' => 'Annual Statutory Accounts',
            'code' => 'ACC-01',
            'category' => 'Accounts',
            'frequency' => 'annually',
            'pricing_model' => 'fixed',
            'base_price' => 600,
            'default_annual_fee' => 600,
            'tax_rate' => 20,
            'currency' => 'GBP',
            'is_active' => true,
        ]);

        $service->documentRequirements()->create([
            'name' => 'Bank Statements',
            'requirement_type' => 'mandatory',
            'accepted_formats' => ['pdf'],
            'max_file_size_mb' => 5,
            'requires_verification' => true,
            'due_offset_days' => 14,
        ]);

        $this->post('/app/clients', [
            'business_type' => 'Limited Company',
            'company_name' => 'Portal Ready Ltd',
            'company_number' => '77665544',
            'contact_name' => 'Client Director',
            'contact_email' => 'client@portalready.test',
            'status' => 'active',
            'service_ids' => [$service->id],
            'activate_immediately' => '1',
        ])->assertRedirect();

        $capturedPassword = null;
        Mail::assertSent(ClientWelcomeMail::class, function (ClientWelcomeMail $mail) use (&$capturedPassword) {
            $capturedPassword = $mail->plainPassword;

            return $mail->hasTo('client@portalready.test')
                && $mail->client->company_name === 'Portal Ready Ltd'
                && count($mail->engagements) === 1
                && str_contains($mail->loginUrl, '/portal/login')
                && strlen($mail->plainPassword) >= 8;
        });

        $this->assertNotNull($capturedPassword);

        $client = Client::where('company_name', 'Portal Ready Ltd')->firstOrFail();
        $portalUser = ClientPortalUser::where('client_id', $client->id)->firstOrFail();
        $this->assertTrue($portalUser->must_change_password);

        // Log out staff user and log in as Client Portal user with emailed credentials
        $this->post('/logout');
        TenantContext::clear();

        $this->get('/portal')->assertRedirect('/portal/login');

        $this->post('/portal/login', [
            'email' => 'client@portalready.test',
            'password' => $capturedPassword,
        ])->assertRedirect('/portal');

        $this->assertAuthenticated('client_portal');

        // Force password change flow
        $this->post('/portal/password', [
            'password' => 'NewSecurePass99',
            'password_confirmation' => 'NewSecurePass99',
        ])->assertRedirect();

        $this->assertFalse($portalUser->fresh()->must_change_password);

        // Portal sections load
        foreach (['/portal', '/portal/services', '/portal/documents', '/portal/agreements', '/portal/deadlines', '/portal/invoices', '/portal/messages', '/portal/forms', '/portal/profile'] as $uri) {
            $this->get($uri)->assertOk();
        }

        // Client uploads required document (reject > 2 MB with clear message)
        $doc = EngagementDocument::withoutGlobalScope('tenant')->where('client_id', $client->id)->firstOrFail();
        $this->from('/portal/documents')
            ->post("/portal/documents/{$doc->id}/upload", [
                'file' => UploadedFile::fake()->create('too_big.pdf', 2500, 'application/pdf'),
            ])
            ->assertRedirect('/portal/documents')
            ->assertSessionHasErrors(['file' => 'The document must not be larger than 2 MB.']);

        $this->post("/portal/documents/{$doc->id}/upload", [
            'file' => UploadedFile::fake()->create('statements.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $doc->refresh();
        $this->assertSame('uploaded', $doc->status);
        $this->get('/portal/documents')
            ->assertOk()
            ->assertSee(basename($doc->file_path))
            ->assertSee('View / Download');
        $this->get("/portal/documents/{$doc->id}/download")->assertOk();

        // Client signs engagement letter
        $letter = $client->engagementLetters()->withoutGlobalScope('tenant')->firstOrFail();
        $this->post("/portal/agreements/{$letter->id}/sign", [
            'signed_by' => 'Client Director',
            'agree_terms' => '1',
        ])->assertRedirect();

        $this->assertSame('signed', $letter->fresh()->status);

        // Cross-client isolation check: another client's document cannot be uploaded by this portal user
        $otherClient = Client::withoutGlobalScope('tenant')->create([
            'tenant_id' => $owner->tenant_id,
            'business_type' => 'Sole Trader',
            'company_name' => 'Other Client',
            'contact_name' => 'Other Person',
            'contact_email' => 'other@portaltest.test',
            'status' => 'active',
        ]);
        app(ClientPortalProvisioner::class)->provisionAndSendWelcome($otherClient);

        $otherDoc = EngagementDocument::withoutGlobalScope('tenant')->create([
            'tenant_id' => $owner->tenant_id,
            'client_engagement_id' => $client->engagements()->withoutGlobalScope('tenant')->first()->id,
            'client_id' => $otherClient->id,
            'document_name' => 'Private Doc',
            'status' => 'requested',
        ]);

        $this->post("/portal/documents/{$otherDoc->id}/upload", [
            'file' => UploadedFile::fake()->create('hack.pdf', 100, 'application/pdf'),
        ])->assertForbidden();

        $this->get("/portal/documents/{$otherDoc->id}/download")->assertForbidden();

        // Staff side: can see, download, and gets 2 MB validation error on oversized upload
        $this->post('/portal/logout');
        $this->actingAs($owner)
            ->get("/app/clients/hub/{$client->id}/engagements")
            ->assertOk()
            ->assertSee(basename($doc->file_path))
            ->assertSee('View / Download');

        $this->actingAs($owner)
            ->get("/app/clients/{$client->id}/documents/{$doc->id}/download")
            ->assertOk();

        $this->actingAs($owner)
            ->from("/app/clients/hub/{$client->id}/engagements")
            ->post("/app/clients/{$client->id}/documents/{$doc->id}/upload", [
                'file' => UploadedFile::fake()->create('staff_too_big.pdf', 2500, 'application/pdf'),
            ])
            ->assertRedirect("/app/clients/hub/{$client->id}/engagements")
            ->assertSessionHasErrors(['file' => 'The document must not be larger than 2 MB.']);
    }
}
