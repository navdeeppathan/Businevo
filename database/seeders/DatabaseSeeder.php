<?php

namespace Database\Seeders;

use App\Models\AmlCheck;
use App\Models\AutomationRule;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Deal;
use App\Models\DocumentTemplate;
use App\Models\EngagementLetter;
use App\Models\Form;
use App\Models\Integration;
use App\Models\Invoice;
use App\Models\JobChecklist;
use App\Models\Message;
use App\Models\Office;
use App\Models\PracticeJob;
use App\Models\PracticeSetting;
use App\Models\Proposal;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TimeLog;
use App\Models\User;
use App\Models\Workflow;
use App\Support\BusinevoCatalog;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::first();
        TenantContext::set($tenant?->id);

        if (PracticeSetting::exists()) {
            TenantContext::clear();
            return;
        }

        PracticeSetting::create([
            'practice_name' => 'Bisnoi Practice',
            'business_type' => 'Limited Company',
            'vat_registered' => true,
            'vat_number' => 'GB 333 2230 49',
            'company_number' => '11652499',
            'gradient_from' => '#073B3A',
            'gradient_to' => '#0F766E',
            'gradient_deg' => 135,
            'use_emojis' => true,
            'emojis' => ['👋', '🙌', '💪'],
            'core_values' => [
                'Calm, proactive communication',
                'Zero missed statutory deadlines',
                'Transparent fixed-fee value',
            ],
            'trial_starts_at' => now(),
            'trial_ends_at' => now()->addDays(28),
            'plan_status' => 'trial',
            'plan_clients_limit' => 250,
            'xero_sync_enabled' => false,
            'aml_credits' => 25,
            'module_defaults' => array_fill_keys(array_keys(BusinevoCatalog::MODULES), true),
        ]);

        $london = Office::create([
            'name' => 'London HQ',
            'legal_entity' => 'Bisnoi Accountancy Ltd',
            'address' => '24 Bishopsgate, London, EC2N 4BQ',
            'phone' => '020 7946 0192',
            'email' => 'london@bisnoiapp.test',
            'is_primary' => true,
        ]);

        $manchester = Office::create([
            'name' => 'Manchester Office',
            'legal_entity' => 'Bisnoi North LLP',
            'address' => '1 Spinningfields, Manchester, M3 3EB',
            'phone' => '0161 496 0421',
            'email' => 'manchester@bisnoiapp.test',
            'is_primary' => false,
        ]);

        $owner = User::create([
            'tenant_id' => $tenant?->id,
            'name' => 'Navdeep Bisnoi',
            'email' => 'admin@bisnoiapp.test',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'office_id' => $london->id,
            'job_title' => 'Managing Partner',
            'phone' => '07700 900101',
            'avatar_color' => '#073B3A',
            'is_active' => true,
        ]);

        $sarah = User::create([
            'tenant_id' => $tenant?->id,
            'name' => 'Sarah Jenkins',
            'email' => 'sarah@bisnoiapp.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'office_id' => $london->id,
            'job_title' => 'Client Onboarding Lead',
            'phone' => '07700 900102',
            'avatar_color' => '#0F766E',
            'is_active' => true,
        ]);

        $oliver = User::create([
            'tenant_id' => $tenant?->id,
            'name' => 'Oliver Grant',
            'email' => 'oliver@bisnoiapp.test',
            'password' => Hash::make('password'),
            'role' => 'staff',
            'office_id' => $manchester->id,
            'job_title' => 'Senior Bookkeeper',
            'phone' => '07700 900103',
            'avatar_color' => '#14B8A6',
            'is_active' => true,
        ]);

        $services = collect([
            ['name' => 'Annual Accounts', 'category' => 'Accounts', 'default_annual_fee' => 900, 'description' => 'Preparation and filing of statutory annual accounts with Companies House.'],
            ['name' => 'Corporation Tax Return (CT600)', 'category' => 'Tax', 'default_annual_fee' => 350, 'description' => 'Preparation and submission of Corporation Tax computation and CT600 to HMRC.'],
            ['name' => 'Confirmation Statement', 'category' => 'Secretarial', 'default_annual_fee' => 60, 'pricing_type' => 'fixed', 'description' => 'Annual Companies House confirmation statement filing.'],
            ['name' => 'VAT Returns (Quarterly)', 'category' => 'VAT', 'default_annual_fee' => 480, 'description' => 'MTD-compliant quarterly VAT return review and filing.'],
            ['name' => 'Monthly Payroll', 'category' => 'Payroll', 'default_annual_fee' => 360, 'description' => 'RTI payroll submissions, payslips, and pension auto-enrolment.'],
            ['name' => 'Bookkeeping', 'category' => 'Bookkeeping', 'default_annual_fee' => 1200, 'description' => 'Monthly bank reconciliation and ledger upkeep in cloud software.'],
            ['name' => 'Self Assessment Tax Return', 'category' => 'Tax', 'default_annual_fee' => 250, 'description' => 'Personal SA100 return preparation and HMRC filing.'],
            ['name' => 'MTD for Income Tax', 'category' => 'Tax', 'default_annual_fee' => 400, 'description' => 'Quarterly MTD ITSA submissions and final declaration.'],
        ])->map(fn ($s, $idx) => Service::create(array_merge($s, ['sort_order' => $idx + 1])));

        CustomField::create([
            'entity_type' => 'client',
            'name' => 'Bookkeeping Software',
            'field_key' => 'bookkeeping_software',
            'field_type' => 'select',
            'options' => ['Xero', 'QuickBooks', 'FreeAgent', 'Spreadsheets'],
        ]);

        CustomField::create([
            'entity_type' => 'client',
            'name' => 'Monthly Transactions',
            'field_key' => 'monthly_transactions',
            'field_type' => 'number',
        ]);

        $clients = collect([
            [
                'office_id' => $london->id, 'manager_id' => $owner->id, 'business_type' => 'Limited Company',
                'company_name' => 'Coffee and Cake Ltd', 'company_number' => '12489012', 'vat_number' => 'GB 412 8821 04',
                'contact_name' => 'Emma Thornton', 'contact_email' => 'emma@coffeeandcake.co.uk', 'contact_phone' => '020 7946 0310',
                'address' => '18 Clerkenwell Road, London, EC1M 5PS', 'turnover_band' => '£90,000 to £250,000',
                'annual_turnover' => 185000, 'year_end_date' => '2026-03-31', 'incorporation_date' => '2020-02-14',
                'confirmation_statement_date' => '2026-02-14', 'vat_quarter_end' => 'December', 'status' => 'active',
                'aml_risk_level' => 'low', 'aml_status' => 'verified',
                'custom_fields' => ['bookkeeping_software' => 'Xero', 'monthly_transactions' => 140],
            ],
            [
                'office_id' => $london->id, 'manager_id' => $sarah->id, 'business_type' => 'Limited Company',
                'company_name' => 'Crossroads Logistics Ltd', 'company_number' => '09841220', 'vat_number' => 'GB 291 1044 88',
                'contact_name' => 'Marcus Reid', 'contact_email' => 'marcus@crossroadslogistics.co.uk', 'contact_phone' => '020 7946 0884',
                'address' => '4 Docklands Way, London, E14 9YQ', 'turnover_band' => '£250,000 to £1 million',
                'annual_turnover' => 640000, 'year_end_date' => '2026-06-30', 'incorporation_date' => '2018-06-11',
                'confirmation_statement_date' => '2026-06-11', 'vat_quarter_end' => 'December', 'status' => 'onboarding',
                'aml_risk_level' => 'medium', 'aml_status' => 'pending',
                'custom_fields' => ['bookkeeping_software' => 'Xero', 'monthly_transactions' => 310],
            ],
            [
                'office_id' => $manchester->id, 'manager_id' => $oliver->id, 'business_type' => 'Limited Company',
                'company_name' => 'Titan Fitness Gyms Ltd', 'company_number' => '13920145', 'vat_number' => 'GB 508 7731 19',
                'contact_name' => 'Liam Mercer', 'contact_email' => 'liam@titanfitness.co.uk', 'contact_phone' => '0161 496 0712',
                'address' => '92 Deansgate, Manchester, M3 2GP', 'turnover_band' => '£250,000 to £1 million',
                'annual_turnover' => 490000, 'year_end_date' => '2026-03-31', 'incorporation_date' => '2022-04-02',
                'confirmation_statement_date' => '2026-04-02', 'vat_quarter_end' => 'March', 'status' => 'active',
                'aml_risk_level' => 'low', 'aml_status' => 'verified',
                'custom_fields' => ['bookkeeping_software' => 'QuickBooks', 'monthly_transactions' => 260],
            ],
            [
                'office_id' => $london->id, 'manager_id' => $owner->id, 'business_type' => 'Limited Company',
                'company_name' => 'Crestview Consulting Ltd', 'company_number' => '14108233',
                'contact_name' => 'Hannah Cole', 'contact_email' => 'hannah@crestviewconsulting.co.uk', 'contact_phone' => '020 7946 0940',
                'address' => '112 Farringdon St, London, EC4A 4BL', 'turnover_band' => '£90,000 to £250,000',
                'annual_turnover' => 210000, 'year_end_date' => '2026-12-31', 'incorporation_date' => '2022-05-19',
                'confirmation_statement_date' => '2026-05-19', 'vat_quarter_end' => 'December', 'status' => 'active',
                'aml_risk_level' => 'low', 'aml_status' => 'verified',
                'custom_fields' => ['bookkeeping_software' => 'Xero', 'monthly_transactions' => 85],
            ],
            [
                'office_id' => $manchester->id, 'manager_id' => $oliver->id, 'business_type' => 'Partnership',
                'company_name' => 'Sterling & Son', 'utr' => '7482910455',
                'contact_name' => 'Arthur Sterling', 'contact_email' => 'arthur@sterlingandson.co.uk', 'contact_phone' => '0161 496 0209',
                'address' => '14 King Street, Manchester, M2 6AG', 'turnover_band' => 'Under £90,000',
                'annual_turnover' => 82000, 'year_end_date' => '2026-04-05', 'status' => 'active',
                'aml_risk_level' => 'low', 'aml_status' => 'verified',
                'custom_fields' => ['bookkeeping_software' => 'FreeAgent', 'monthly_transactions' => 60],
            ],
            [
                'office_id' => $london->id, 'manager_id' => $sarah->id, 'business_type' => 'Sole Trader',
                'company_name' => 'Carter Bakery', 'utr' => '8192044510',
                'contact_name' => 'Daniel Carter', 'contact_email' => 'dan@carterbakery.co.uk', 'contact_phone' => '020 7946 0412',
                'address' => '7 Broadway Market, London, E8 4PH', 'turnover_band' => 'Under £90,000',
                'annual_turnover' => 62000, 'year_end_date' => '2026-04-05', 'status' => 'prospect',
                'aml_risk_level' => 'low', 'aml_status' => 'pending',
                'custom_fields' => ['bookkeeping_software' => 'Xero', 'monthly_transactions' => 110],
            ],
            [
                'office_id' => $london->id, 'manager_id' => $sarah->id, 'business_type' => 'Landlord',
                'company_name' => 'J Patel (Lettings)', 'utr' => '3391048219',
                'contact_name' => 'Jay Patel', 'contact_email' => 'jay.patel@example.co.uk', 'contact_phone' => '07700 900450',
                'address' => '45 Station Road, Harrow, HA1 2UA', 'turnover_band' => 'Under £90,000',
                'annual_turnover' => 34000, 'year_end_date' => '2026-04-05', 'status' => 'prospect',
                'aml_risk_level' => 'low', 'aml_status' => 'pending',
                'custom_fields' => ['bookkeeping_software' => 'Spreadsheets', 'monthly_transactions' => 25],
            ],
        ])->map(fn ($c) => Client::create($c));

        $deal1 = Deal::create([
            'client_id' => $clients[5]->id, 'assigned_to' => $sarah->id,
            'title' => 'Carter Bakery — Full Compliance & MTD', 'stage' => 'new',
            'annual_value' => 1380, 'catchup_value' => 250, 'probability' => 40, 'expected_close_date' => now()->addDays(14),
        ]);
        $deal2 = Deal::create([
            'client_id' => $clients[6]->id, 'assigned_to' => $sarah->id,
            'title' => 'J Patel — Landlord Self Assessment & MTD', 'stage' => 'qualified',
            'annual_value' => 650, 'catchup_value' => 0, 'probability' => 60, 'expected_close_date' => now()->addDays(10),
        ]);
        $deal3 = Deal::create([
            'client_id' => $clients[1]->id, 'assigned_to' => $owner->id,
            'title' => 'Crossroads Logistics — Retainer & Payroll', 'stage' => 'proposal_sent',
            'annual_value' => 3840, 'catchup_value' => 600, 'probability' => 75, 'expected_close_date' => now()->addDays(5),
        ]);
        Deal::create([
            'client_id' => $clients[2]->id, 'assigned_to' => $owner->id,
            'title' => 'Titan Fitness — Year-End & Advisory', 'stage' => 'signed',
            'annual_value' => 4200, 'catchup_value' => 0, 'probability' => 100, 'expected_close_date' => now()->subDays(3),
        ]);
        Deal::create([
            'client_id' => $clients[3]->id, 'assigned_to' => $owner->id,
            'title' => 'Crestview Consulting — Accounts, VAT & Payroll', 'stage' => 'signed',
            'annual_value' => 2640, 'catchup_value' => 0, 'probability' => 100, 'expected_close_date' => now()->subDays(8),
        ]);

        DocumentTemplate::create([
            'name' => 'Standard Limited Company Engagement Letter',
            'category' => 'loe',
            'subject' => 'Letter of Engagement — {{company_name}}',
            'content_html' => '<p>Thank you for choosing <strong>{{practice_name}}</strong> to act as your accountants and tax advisers for <strong>{{company_name}}</strong>.</p><p>This letter sets out the scope of services, responsibilities, fee structure, AML obligations, and data protection terms.</p>',
            'is_default' => true,
        ]);

        DocumentTemplate::create([
            'name' => 'Professional Clearance Request',
            'category' => 'clearance',
            'subject' => 'Professional Clearance — {{company_name}}',
            'content_html' => '<p>We have been approached to act as accountants for <strong>{{company_name}}</strong>. Please confirm whether there are any professional or ethical reasons why we should not accept appointment.</p>',
            'is_default' => true,
        ]);

        DocumentTemplate::create([
            'name' => 'Letter of Disengagement',
            'category' => 'disengagement',
            'subject' => 'Confirmation of Disengagement — {{company_name}}',
            'content_html' => '<p>We write to confirm that <strong>{{practice_name}}</strong> is ceasing to act as accountants and tax agents for <strong>{{company_name}}</strong> with immediate effect.</p>',
            'is_default' => true,
        ]);

        $propSigned = Proposal::create([
            'deal_id' => $deal3->id,
            'client_id' => $clients[3]->id,
            'created_by' => $owner->id,
            'reference' => 'PROP-2026-001',
            'title' => 'Crestview Consulting — Annual Compliance Retainer',
            'client_type' => 'Limited company',
            'turnover_band' => '£90,000 to £250,000',
            'annual_total' => 2640,
            'monthly_total' => 220,
            'catchup_total' => 0,
            'include_vat' => true,
            'status' => 'signed',
            'items' => [
                ['name' => 'Annual Accounts', 'annual' => 1125],
                ['name' => 'Corporation Tax Return (CT600)', 'annual' => 440],
                ['name' => 'VAT Returns (Quarterly)', 'annual' => 600],
                ['name' => 'Monthly Payroll', 'annual' => 415],
                ['name' => 'Confirmation Statement', 'annual' => 60],
            ],
            'sent_at' => now()->subDays(10),
            'signed_at' => now()->subDays(8),
            'signed_by_name' => 'Hannah Cole',
            'signed_ip' => '81.149.24.11',
        ]);

        $propPending = Proposal::create([
            'deal_id' => $deal3->id,
            'client_id' => $clients[1]->id,
            'created_by' => $sarah->id,
            'reference' => 'PROP-2026-002',
            'title' => 'Crossroads Logistics — Compliance & Catch-up Package',
            'client_type' => 'Limited company',
            'turnover_band' => '£250,000 to £1 million',
            'annual_total' => 3840,
            'monthly_total' => 320,
            'catchup_total' => 600,
            'include_vat' => true,
            'status' => 'sent',
            'items' => [
                ['name' => 'Annual Accounts', 'annual' => 1440],
                ['name' => 'Corporation Tax Return (CT600)', 'annual' => 560],
                ['name' => 'Bookkeeping', 'annual' => 1780],
                ['name' => 'Confirmation Statement', 'annual' => 60],
            ],
            'sent_at' => now()->subDays(2),
        ]);

        EngagementLetter::create([
            'proposal_id' => $propSigned->id,
            'client_id' => $clients[3]->id,
            'type' => 'engagement',
            'reference' => 'LOE-2026-001',
            'title' => 'Letter of Engagement — Crestview Consulting Ltd',
            'body_html' => '<h3>The services we will provide</h3><p>Annual accounts, CT600, quarterly VAT, monthly payroll, and confirmation statement.</p><h3>Our fees</h3><p>Total £2,640/year (£220/month by Direct Debit, excl. VAT).</p>',
            'annual_fee' => 2640,
            'monthly_fee' => 220,
            'status' => 'signed',
            'sent_at' => now()->subDays(10),
            'viewed_at' => now()->subDays(9),
            'signed_at' => now()->subDays(8),
            'signed_by' => 'Hannah Cole',
            'signed_ip' => '81.149.24.11',
        ]);

        EngagementLetter::create([
            'proposal_id' => $propPending->id,
            'client_id' => $clients[1]->id,
            'type' => 'engagement',
            'reference' => 'LOE-2026-002',
            'title' => 'Letter of Engagement — Crossroads Logistics Ltd',
            'body_html' => '<h3>The services we will provide</h3><p>Annual accounts, CT600, monthly bookkeeping, confirmation statement, plus £600 catch-up fee.</p><h3>Our fees</h3><p>Total £3,840/year (£320/month by Direct Debit, excl. VAT) + £600 initial catch-up.</p>',
            'annual_fee' => 3840,
            'monthly_fee' => 320,
            'status' => 'sent',
            'sent_at' => now()->subDays(2),
        ]);

        $wfAccounts = Workflow::create([
            'service_id' => $services[0]->id,
            'name' => 'Year-End Accounts & CT600',
            'frequency' => 'annual',
            'due_offset_days' => 270,
            'phases' => ['to_do', 'in_progress', 'waiting_on_client', 'ready_to_file', 'sent_to_client', 'completed'],
            'default_checklists' => ['Request year-end bank statements', 'Reconcile trial balance', 'Prepare statutory accounts & CT600', 'Partner review', 'Send to client for e-signature', 'File with Companies House & HMRC'],
        ]);

        $wfVat = Workflow::create([
            'service_id' => $services[3]->id,
            'name' => 'Quarterly VAT Return',
            'frequency' => 'quarterly',
            'due_offset_days' => 37,
            'phases' => ['to_do', 'in_progress', 'waiting_on_client', 'ready_to_file', 'completed'],
            'default_checklists' => ['Check receipts & Xero bank feed', 'Run VAT error check', 'Send VAT liability summary to client', 'Submit MTD return to HMRC'],
        ]);

        $job1 = PracticeJob::create([
            'client_id' => $clients[0]->id, 'workflow_id' => $wfAccounts->id, 'assigned_to' => $owner->id,
            'title' => 'Coffee and Cake Ltd — Self Assessment & Year-End', 'phase' => 'ready_to_file',
            'priority' => 'high', 'due_date' => now()->addDays(12), 'budget_minutes' => 240, 'logged_minutes' => 195,
            'period_label' => 'YE Mar 2026',
        ]);
        foreach ($wfAccounts->default_checklists as $idx => $item) {
            JobChecklist::create([
                'practice_job_id' => $job1->id, 'label' => $item,
                'is_completed' => $idx < 4, 'completed_by' => $idx < 4 ? $owner->id : null,
                'completed_at' => $idx < 4 ? now()->subDay() : null, 'sort_order' => $idx + 1,
            ]);
        }

        PracticeJob::create([
            'client_id' => $clients[2]->id, 'workflow_id' => $wfAccounts->id, 'assigned_to' => $oliver->id,
            'title' => 'Titan Fitness Gyms — Corporation Tax', 'phase' => 'ready_to_file',
            'priority' => 'normal', 'due_date' => now()->addDays(18), 'budget_minutes' => 180, 'logged_minutes' => 150,
            'period_label' => 'YE Mar 2026',
        ]);

        PracticeJob::create([
            'client_id' => $clients[4]->id, 'workflow_id' => $wfVat->id, 'assigned_to' => $oliver->id,
            'title' => 'Sterling & Son — Bookkeeping Month End', 'phase' => 'sent_to_client',
            'priority' => 'normal', 'due_date' => now()->addDays(6), 'budget_minutes' => 90, 'logged_minutes' => 85,
            'period_label' => 'Nov 2026',
        ]);

        PracticeJob::create([
            'client_id' => $clients[1]->id, 'workflow_id' => $wfAccounts->id, 'assigned_to' => $sarah->id,
            'title' => 'Crossroads Logistics — Onboarding & Records Request', 'phase' => 'waiting_on_client',
            'priority' => 'urgent', 'due_date' => now()->addDays(3), 'budget_minutes' => 120, 'logged_minutes' => 45,
            'period_label' => 'Q4 2026',
        ]);

        PracticeJob::create([
            'client_id' => $clients[3]->id, 'workflow_id' => $wfVat->id, 'assigned_to' => $sarah->id,
            'title' => 'Crestview Consulting — Q4 VAT Return', 'phase' => 'in_progress',
            'priority' => 'normal', 'due_date' => now()->addDays(25), 'budget_minutes' => 120, 'logged_minutes' => 30,
            'period_label' => 'QE Dec 2026',
        ]);

        PracticeJob::create([
            'client_id' => $clients[0]->id, 'workflow_id' => $wfVat->id, 'assigned_to' => $oliver->id,
            'title' => 'Coffee and Cake Ltd — Missing Bank Feed Query', 'phase' => 'help_needed',
            'priority' => 'high', 'due_date' => now()->addDays(4), 'budget_minutes' => 60, 'logged_minutes' => 20,
            'period_label' => 'QE Dec 2026',
        ]);

        TimeLog::create([
            'user_id' => $owner->id, 'client_id' => $clients[0]->id, 'practice_job_id' => $job1->id,
            'description' => 'Reviewed statutory accounts and CT600 computation',
            'started_at' => now()->subHours(3), 'ended_at' => now()->subHours(1),
            'duration_minutes' => 120, 'is_billable' => true, 'hourly_rate' => 95,
        ]);

        TimeLog::create([
            'user_id' => $oliver->id, 'client_id' => $clients[2]->id,
            'description' => 'Reconciled QuickBooks merchant payouts for Nov',
            'started_at' => now()->subHours(5), 'ended_at' => now()->subHours(4),
            'duration_minutes' => 60, 'is_billable' => true, 'hourly_rate' => 65,
        ]);

        Invoice::create([
            'client_id' => $clients[3]->id, 'proposal_id' => $propSigned->id, 'invoice_number' => 'INV-2026-1001',
            'issue_date' => now()->subDays(7), 'due_date' => now()->addDays(7),
            'subtotal' => 220, 'vat_amount' => 44, 'total' => 264, 'status' => 'paid',
            'payment_method' => 'Adfin Direct Debit', 'paid_at' => now()->subDays(5),
            'line_items' => [['description' => 'Monthly Compliance Retainer', 'amount' => 220]],
        ]);

        Invoice::create([
            'client_id' => $clients[0]->id, 'invoice_number' => 'INV-2026-1002',
            'issue_date' => now()->subDays(3), 'due_date' => now()->addDays(11),
            'subtotal' => 135.42, 'vat_amount' => 27.08, 'total' => 162.50, 'status' => 'sent',
            'payment_method' => 'Crezco Open Banking',
            'line_items' => [['description' => 'Monthly Accountancy Fee', 'amount' => 135.42]],
        ]);

        AmlCheck::create([
            'client_id' => $clients[0]->id, 'requested_by' => $owner->id,
            'check_type' => 'id_check', 'subject_name' => 'Emma Thornton (Director)',
            'credits_used' => 4, 'risk_score' => 'low', 'status' => 'passed',
            'findings' => ['sanctions' => 'Clear', 'pep' => 'No match', 'adverse_media' => 'Clear'],
            'completed_at' => now()->subDays(15),
        ]);

        AmlCheck::create([
            'client_id' => $clients[1]->id, 'requested_by' => $sarah->id,
            'check_type' => 'risk_assessment', 'subject_name' => 'Crossroads Logistics Ltd',
            'credits_used' => 0, 'risk_score' => 'medium', 'status' => 'flagged',
            'findings' => ['cash_intensive' => false, 'cross_border_haulage' => true, 'psc_verified' => true],
            'completed_at' => now()->subDay(),
        ]);

        $form = Form::create([
            'title' => 'New Limited Company Onboarding Questionnaire',
            'slug' => 'new-company-onboarding',
            'description' => 'Collect UTR, Companies House authentication code, and previous accountant details.',
            'fields' => [
                ['label' => 'Company Registration Number', 'type' => 'text', 'required' => true],
                ['label' => 'Companies House Auth Code', 'type' => 'text', 'required' => false],
                ['label' => 'Previous Accountant Name & Email', 'type' => 'text', 'required' => false],
                ['label' => 'Current Bookkeeping Software', 'type' => 'select', 'options' => ['Xero', 'QuickBooks', 'FreeAgent', 'Excel'], 'required' => true],
            ],
        ]);

        Message::create([
            'client_id' => $clients[0]->id, 'user_id' => $sarah->id, 'channel' => 'email',
            'subject' => 'Year-end records request — Coffee and Cake Ltd',
            'body' => 'Hi Emma, could you upload your March bank statements via your portal before Friday? @Navdeep Bisnoi will start the review immediately.',
            'mentions' => ['Navdeep Bisnoi'], 'status' => 'opened',
            'sent_at' => now()->subDays(2), 'opened_at' => now()->subDay(),
        ]);

        Message::create([
            'client_id' => $clients[3]->id, 'user_id' => $owner->id, 'channel' => 'bulk_email',
            'subject' => 'VAT Quarter Ending 31 December — Bookkeeping Reminder',
            'body' => 'Dear Hannah, please ensure all purchase invoices are uploaded to Xero ahead of your 31 December VAT quarter.',
            'status' => 'scheduled', 'scheduled_at' => now()->addDays(2),
        ]);

        AutomationRule::create([
            'name' => 'Self Assessment 30-Day Reminder',
            'trigger_event' => 'deadline_30_days_before',
            'condition_summary' => 'All Sole Trader & Individual clients with incomplete SA job',
            'action_type' => 'send_email',
            'template_subject' => 'Action needed: 30 days until Self Assessment deadline',
            'template_body' => 'Hi {{contact_name}}, your Self Assessment records are due soon so we can file ahead of 31 January.',
            'is_active' => true,
            'runs_count' => 14,
            'last_run_at' => now()->subDays(3),
        ]);

        AutomationRule::create([
            'name' => 'Welcome Portal Invite on LoE Signature',
            'trigger_event' => 'loe_signed',
            'condition_summary' => 'When client completes e-signature on Letter of Engagement',
            'action_type' => 'activate_client_and_invite_portal',
            'template_subject' => 'Welcome to {{practice_name}} — Your Client Portal',
            'template_body' => 'Thank you for signing! Scan your QR code or open your portal to upload records securely.',
            'is_active' => true,
            'runs_count' => 9,
            'last_run_at' => now()->subDays(8),
        ]);

        foreach (BusinevoCatalog::integrationsList() as $item) {
            Integration::create([
                'key' => $item['key'],
                'name' => $item['name'],
                'category' => $item['category'],
                'description' => $item['description'],
                'is_connected' => in_array($item['key'], ['companies_house', 'taxcalc', 'hmrc'], true),
                'last_synced_at' => in_array($item['key'], ['companies_house', 'taxcalc'], true) ? now()->subHours(4) : null,
            ]);
        }

        TenantContext::clear();
    }
}
