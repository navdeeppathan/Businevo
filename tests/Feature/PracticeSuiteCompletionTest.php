<?php

namespace Tests\Feature;

use App\Models\AutomationRule;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\Integration;
use App\Models\PracticeJob;
use App\Models\Tenant;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PracticeSuiteCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_import_roles_approvals_scheduler_calendar_tm_billing_sync_and_reports(): void
    {
        Mail::fake();

        $tenant = Tenant::create(['name' => 'Complete Practice', 'slug' => 'complete-practice', 'status' => 'active']);
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Partner Owner',
            'email' => 'owner@complete.test',
            'password' => bcrypt('password123'),
            'role' => 'owner',
            'approval_level' => 3,
            'hourly_cost_rate' => 60,
            'is_active' => true,
        ]);
        $junior = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Junior Staff',
            'email' => 'junior@complete.test',
            'password' => bcrypt('password123'),
            'role' => 'jr_accountant',
            'approval_level' => 1,
            'hourly_cost_rate' => 25,
            'is_active' => true,
        ]);

        // 1. Bulk CSV Onboarding
        $this->actingAs($owner)->get('/app/clients/import')->assertOk();
        $this->actingAs($owner)->get('/app/clients/import/template')->assertOk();

        $csv = "company_name,business_type,company_number,contact_name,contact_email,status\n"
            . "Alpha One Ltd,Limited Company,11112222,John Alpha,john@alpha.test,active\n"
            . "Alpha Duplicate Ltd,Limited Company,11112222,John Dup,dup@alpha.test,active\n";
        $file = UploadedFile::fake()->createWithContent('clients.csv', $csv);

        $this->actingAs($owner)->post('/app/clients/import', [
            'csv_file' => $file,
            'send_portal_invites' => '1',
        ])->assertRedirect();

        $this->assertSame(1, Client::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count());
        $client = Client::withoutGlobalScope('tenant')->where('company_name', 'Alpha One Ltd')->firstOrFail();

        // 2. Granular Role Creation & Multi-level Job Approval
        $this->actingAs($owner)->post('/app/settings/users', [
            'name' => 'Senior Manager',
            'email' => 'manager@complete.test',
            'role' => 'manager',
            'approval_level' => 2,
            'hourly_cost_rate' => 45,
            'password' => 'password123',
        ])->assertRedirect();
        $manager = User::where('email', 'manager@complete.test')->firstOrFail();

        $job = PracticeJob::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'assigned_to' => $junior->id,
            'title' => 'Annual Accounts Review',
            'phase' => 'ready_to_file',
            'priority' => 'normal',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        // Junior (level 1, jr_accountant) cannot L2 approve
        $this->actingAs($junior)->patch("/app/jobs/{$job->id}/approve", ['decision' => 'l2_approve'])->assertForbidden();

        // Manager performs L1 review, Owner performs L2 final approval
        $this->actingAs($manager)->patch("/app/jobs/{$job->id}/approve", ['decision' => 'l1_approve'])->assertRedirect();
        $this->assertSame('l1_approved', $job->fresh()->approval_status);

        $this->actingAs($owner)->patch("/app/jobs/{$job->id}/approve", ['decision' => 'l2_approve'])->assertRedirect();
        $this->assertSame('approved', $job->fresh()->approval_status);
        $this->assertSame('sent_to_client', $job->fresh()->phase);

        // 3. Automated Reminders & Recurring Job Scheduler + Calendar
        AutomationRule::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'Deadline Chaser',
            'trigger_event' => 'deadline_due',
            'condition_summary' => '7 days before due date',
            'is_active' => true,
        ]);
        $eng = ClientEngagement::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'reference' => 'ENG-REC-01',
            'service_name' => 'Monthly Bookkeeping',
            'billing_frequency' => 'monthly',
            'pricing_model' => 'fixed',
            'base_fee' => 200,
            'agreed_fee' => 200,
            'total_fee' => 200,
            'status' => 'active',
        ]);
        EngagementDeadline::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'client_engagement_id' => $eng->id,
            'client_id' => $client->id,
            'title' => 'VAT Q1 Submission',
            'deadline_category' => 'statutory',
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($owner)->post('/app/automations/run')->assertRedirect();
        $this->assertDatabaseHas('practice_jobs', [
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'period_label' => now()->format('M Y'),
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'client_id' => $client->id,
            'audience' => 'client',
            'type' => 'deadline_reminder',
        ]);

        $this->actingAs($owner)->get('/app/jobs/calendar')->assertOk()->assertSee('Annual Accounts Review');

        // 3b. Jobs Filters & Adjustments (group_by, view_mode=list, ignore_holdups, export)
        $this->actingAs($owner)->get('/app/jobs?group_by=staff&order_by=priority&due_state=due_7&q=Annual')
            ->assertOk()
            ->assertSee('Filters & adjustments', false)
            ->assertSee('Annual Accounts Review');
        $this->actingAs($owner)->get('/app/jobs?view_mode=list&ignore_holdups=1')
            ->assertOk()
            ->assertSee('Switch to Kanban');
        $this->actingAs($owner)->get('/app/jobs?export=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // 4. Time & Billing (Convert unbilled time logs to invoice)
        $log = TimeLog::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'user_id' => $junior->id,
            'client_id' => $client->id,
            'description' => 'Bookkeeping reconciliation',
            'duration_minutes' => 120,
            'is_billable' => true,
            'is_invoiced' => false,
            'hourly_rate' => 80,
            'is_running' => false,
        ]);

        $this->actingAs($owner)->post('/app/invoicing/from-time-logs', [
            'client_id' => $client->id,
            'include_vat' => '1',
        ])->assertRedirect();

        $this->assertTrue((bool) $log->fresh()->is_invoiced);
        $this->assertDatabaseHas('invoices', [
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'subtotal' => 160.00,
        ]);

        $invoice = \App\Models\Invoice::withoutGlobalScope('tenant')->where('client_id', $client->id)->firstOrFail();
        Mail::assertSent(\App\Mail\InvoiceIssuedMail::class, function ($mail) use ($client, $invoice) {
            return $mail->hasTo($client->contact_email)
                && $mail->invoice->id === $invoice->id
                && count($mail->attachments()) === 1
                && str_starts_with($mail->pdfBytes, '%PDF');
        });

        $this->actingAs($owner)
            ->get("/app/invoicing/{$invoice->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $portalUser = \App\Models\ClientPortalUser::where('client_id', $client->id)->firstOrFail();
        $this->actingAs($portalUser, 'client_portal')
            ->get("/portal/invoices/{$invoice->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // 5. Accounting Integration Two-Way Sync (Xero)
        $xero = Integration::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'key' => 'xero',
            'name' => 'Xero',
            'category' => 'Accounting & Bookkeeping',
            'is_connected' => false,
        ]);
        $this->actingAs($owner)->post("/app/settings/integrations/{$xero->id}/configure", [
            'client_id' => 'demo-client-id',
        ])->assertRedirect();
        $this->actingAs($owner)->post("/app/settings/integrations/{$xero->id}/sync")->assertRedirect();
        $this->assertTrue((bool) $xero->fresh()->is_connected);
        $this->assertNotNull($xero->fresh()->last_synced_at);

        // 6. Performance Dashboard, Employee Engagement Report & AI Practice Status
        $this->actingAs($owner)->get('/app/reports')
            ->assertOk()
            ->assertSee('Employee Engagement & Capacity Report')
            ->assertSee('Practice Health Score')
            ->assertSee('Partner Owner')
            ->assertSee('Junior Staff');
    }
}
