<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\ClientPortalUser;
use App\Models\EngagementDocument;
use App\Models\Form;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ClientPortalProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BidirectionalNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_firm_activities_notify_client_and_client_activities_notify_firm(): void
    {
        Mail::fake();
        Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Bidirectional Practice', 'slug' => 'bi-practice', 'status' => 'active']);
        $firmUser = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Firm Admin',
            'email' => 'admin@bi.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $service = Service::create([
            'tenant_id' => $tenant->id,
            'name' => 'VAT Filing',
            'code' => 'VAT-01',
            'category' => 'Tax',
            'frequency' => 'quarterly',
            'pricing_model' => 'fixed',
            'base_price' => 300,
            'is_active' => true,
        ]);
        $service->documentRequirements()->create([
            'name' => 'VAT Receipts',
            'requirement_type' => 'mandatory',
            'accepted_formats' => ['pdf'],
            'max_file_size_mb' => 2,
            'requires_verification' => true,
        ]);

        // 1. Firm creates client -> Client gets onboarding notification
        $this->actingAs($firmUser)->post('/app/clients', [
            'business_type' => 'Limited Company',
            'company_name' => 'Notify Client Ltd',
            'contact_name' => 'Alice Client',
            'contact_email' => 'alice@notify.test',
            'status' => 'active',
            'service_ids' => [$service->id],
            'activate_immediately' => '1',
        ])->assertRedirect();

        $client = Client::withoutGlobalScope('tenant')->where('company_name', 'Notify Client Ltd')->firstOrFail();

        $this->assertDatabaseHas('app_notifications', [
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'audience' => AppNotification::AUDIENCE_CLIENT,
            'type' => 'client_onboarded',
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'audience' => AppNotification::AUDIENCE_CLIENT,
            'type' => 'engagement_activated',
        ]);

        // 2. Firm issues an invoice -> Client gets invoice_issued notification
        $this->actingAs($firmUser)->post('/app/invoicing', [
            'client_id' => $client->id,
            'description' => 'Q1 VAT Return',
            'subtotal' => 300,
            'due_days' => 14,
        ])->assertRedirect();

        $this->assertDatabaseHas('app_notifications', [
            'client_id' => $client->id,
            'audience' => AppNotification::AUDIENCE_CLIENT,
            'type' => 'invoice_issued',
        ]);

        // 3. Client logs into Portal -> sees ONLY client notifications, NOT firm notifications
        $portalUser = ClientPortalUser::where('client_id', $client->id)->firstOrFail();
        $this->actingAs($portalUser, 'client_portal');

        $this->get('/portal')
            ->assertOk()
            ->assertSee('New Invoice')
            ->assertDontSee('Engagement Activated: Notify Client Ltd');

        // Client opens a notification -> marks it read
        $clientNotif = AppNotification::withoutGlobalScope('tenant')
            ->forClient($client->id)
            ->where('type', 'invoice_issued')
            ->firstOrFail();
        $this->get("/portal/notifications/{$clientNotif->id}/open")
            ->assertRedirect(route('portal.invoices'));
        $this->assertNotNull($clientNotif->fresh()->read_at);

        // 4. Client uploads document & submits form -> Firm gets notifications
        $doc = EngagementDocument::withoutGlobalScope('tenant')->where('client_id', $client->id)->firstOrFail();
        $this->post("/portal/documents/{$doc->id}/upload", [
            'file' => UploadedFile::fake()->create('vat.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $form = Form::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'title' => 'Quarterly Questionnaire',
            'slug' => 'quarterly-questionnaire',
            'fields' => [['label' => 'Any new assets?']],
            'is_active' => true,
        ]);
        $this->post("/portal/forms/{$form->id}/submit", [
            'responses' => ['Any new assets?' => 'No'],
        ])->assertRedirect();

        $this->assertDatabaseHas('app_notifications', [
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'audience' => AppNotification::AUDIENCE_FIRM,
            'type' => 'document_uploaded',
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'audience' => AppNotification::AUDIENCE_FIRM,
            'type' => 'form_submitted',
        ]);

        // 5. Firm user sees firm notifications, opens one, and marks all read
        $this->post('/portal/logout');
        $this->actingAs($firmUser);

        $this->get('/app/dashboard')
            ->assertOk()
            ->assertSee('Form Submitted: Notify Client Ltd')
            ->assertDontSee('New Invoice INV-');

        // Verify client cannot open a firm notification (403)
        $firmNotif = AppNotification::withoutGlobalScope('tenant')
            ->forFirm()
            ->where('type', 'form_submitted')
            ->firstOrFail();
        $this->actingAs($portalUser, 'client_portal')
            ->get("/portal/notifications/{$firmNotif->id}/open")
            ->assertForbidden();

        // Firm marks all read
        $this->actingAs($firmUser)
            ->post('/app/notifications/read')
            ->assertRedirect();
        $this->assertSame(0, AppNotification::withoutGlobalScope('tenant')->forFirm()->unread()->count());
    }
}
