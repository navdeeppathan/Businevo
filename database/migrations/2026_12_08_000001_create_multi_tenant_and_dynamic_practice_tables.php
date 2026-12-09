<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Accounting Firm Tenants Table
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('country')->default('United Kingdom');
            $table->string('jurisdiction')->default('England & Wales');
            $table->string('company_registration_number')->nullable();
            $table->string('entity_type')->nullable();
            $table->text('address')->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('tax_registration_number')->nullable();
            $table->string('vat_number', 30)->nullable();
            $table->string('regulatory_body')->nullable();
            $table->string('membership_number', 60)->nullable();
            $table->string('logo_path')->nullable();
            $table->unsignedTinyInteger('financial_year_end_month')->default(3);
            $table->unsignedTinyInteger('financial_year_end_day')->default(31);
            $table->string('currency', 10)->default('GBP');
            $table->string('timezone', 60)->default('Europe/London');
            $table->json('preferences')->nullable();
            $table->timestamp('trial_starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('plan_status', 30)->default('trial');
            $table->unsignedInteger('plan_clients_limit')->default(250);
            $table->timestamp('profile_completed_at')->nullable();
            $table->timestamps();
        });

        // Create default Tenant #1 if existing practice_settings or users exist
        $existingPractice = Schema::hasTable('practice_settings')
            ? DB::table('practice_settings')->first()
            : null;

        $defaultTenantId = DB::table('tenants')->insertGetId([
            'name' => $existingPractice->practice_name ?? 'Businevo Practice',
            'slug' => 'businevo-practice-1',
            'country' => 'United Kingdom',
            'jurisdiction' => 'England & Wales',
            'entity_type' => $existingPractice->business_type ?? 'Limited Company',
            'email' => $existingPractice->contact_email ?? null,
            'phone' => $existingPractice->contact_phone ?? null,
            'vat_number' => $existingPractice->vat_number ?? null,
            'company_registration_number' => $existingPractice->company_number ?? null,
            'trial_starts_at' => $existingPractice->trial_starts_at ?? now(),
            'trial_ends_at' => $existingPractice->trial_ends_at ?? now()->addDays(28),
            'plan_status' => $existingPractice->plan_status ?? 'trial',
            'plan_clients_limit' => $existingPractice->plan_clients_limit ?? 250,
            'profile_completed_at' => $existingPractice ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Add tenant_id to all tenant-scoped tables & backfill existing rows
        $tenantTables = [
            'users',
            'practice_settings',
            'offices',
            'clients',
            'services',
            'custom_fields',
            'deals',
            'proposals',
            'document_templates',
            'engagement_letters',
            'workflows',
            'practice_jobs',
            'time_logs',
            'invoices',
            'aml_checks',
            'forms',
            'form_submissions',
            'portal_documents',
            'messages',
            'automation_rules',
            'integrations',
        ];

        foreach ($tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->cascadeOnDelete();
                });

                DB::table($tableName)->whereNull('tenant_id')->update(['tenant_id' => $defaultTenantId]);
            }
        }

        // Fix unique constraints that must be per-tenant rather than global
        if (Schema::hasTable('custom_fields')) {
            Schema::table('custom_fields', function (Blueprint $table) {
                $table->dropUnique(['field_key']);
                $table->unique(['tenant_id', 'field_key']);
            });
        }
        if (Schema::hasTable('integrations')) {
            Schema::table('integrations', function (Blueprint $table) {
                $table->dropUnique(['key']);
                $table->unique(['tenant_id', 'key']);
            });
        }

        // 3. Extend clients table for full Companies House API + sync tracking
        Schema::table('clients', function (Blueprint $table) {
            $table->string('jurisdiction', 60)->nullable()->after('business_type');
            $table->string('postal_code', 20)->nullable()->after('address');
            $table->string('company_status', 40)->nullable()->after('company_number');
            $table->date('accounts_next_due')->nullable()->after('year_end_date');
            $table->date('accounts_last_made_up_to')->nullable()->after('accounts_next_due');
            $table->date('confirmation_next_due')->nullable()->after('confirmation_statement_date');
            $table->json('previous_names')->nullable()->after('sic_codes');
            $table->json('officers_data')->nullable()->after('previous_names');
            $table->json('filing_history')->nullable()->after('officers_data');
            $table->string('ch_source', 30)->default('manual')->after('filing_history');
            $table->timestamp('ch_last_synced_at')->nullable()->after('ch_source');

            $table->index(['tenant_id', 'company_number']);
            $table->index(['tenant_id', 'status']);
        });

        // 4. Extend services table for full dynamic Service Definition
        Schema::table('services', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('tenant_id')->constrained('services')->nullOnDelete();
            $table->string('code', 40)->nullable()->after('name');
            $table->string('subcategory', 80)->nullable()->after('category');
            $table->text('scope_of_work')->nullable()->after('description');
            $table->json('included_activities')->nullable()->after('scope_of_work');
            $table->json('excluded_activities')->nullable()->after('included_activities');
            $table->json('deliverables')->nullable()->after('excluded_activities');
            $table->string('frequency', 30)->default('annually')->after('deliverables');
            $table->text('additional_chargeable_work')->nullable()->after('frequency');
            $table->string('pricing_model', 30)->default('fixed')->after('pricing_type');
            $table->string('unit_name', 40)->nullable()->after('pricing_model');
            $table->decimal('base_price', 10, 2)->default(0)->after('unit_name');
            $table->decimal('hourly_rate', 10, 2)->default(0)->after('base_price');
            $table->decimal('percentage_rate', 6, 3)->default(0)->after('hourly_rate');
            $table->decimal('min_charge', 10, 2)->nullable()->after('percentage_rate');
            $table->decimal('max_charge', 10, 2)->nullable()->after('min_charge');
            $table->decimal('default_discount_pct', 5, 2)->default(0)->after('max_charge');
            $table->decimal('tax_rate', 5, 2)->default(20.00)->after('default_discount_pct');
            $table->string('currency', 10)->default('GBP')->after('tax_rate');
            $table->boolean('allow_client_override')->default(true)->after('currency');

            $table->unique(['tenant_id', 'code']);
        });

        // 5. Service Pricing Slabs (Range / Progressive / Quantity tiers)
        Schema::create('service_pricing_slabs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->decimal('min_value', 14, 2)->default(0);
            $table->decimal('max_value', 14, 2)->nullable();
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('flat_fee', 10, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 6. Service Document Requirements
        Schema::create('service_document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('requirement_type', 20)->default('mandatory'); // mandatory, optional, conditional
            $table->json('condition_entity_types')->nullable();
            $table->json('accepted_formats')->nullable();
            $table->unsignedInteger('max_file_size_mb')->default(10);
            $table->boolean('allow_multiple')->default(false);
            $table->boolean('requires_verification')->default(true);
            $table->boolean('track_expiry')->default(false);
            $table->unsignedInteger('validity_days')->nullable();
            $table->integer('due_offset_days')->default(14);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 7. Service Deadlines Template (Internal vs Statutory strictly separated)
        Schema::create('service_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('title');
            $table->string('deadline_category', 30)->default('internal_processing'); // client_document, internal_processing, service_completion, statutory
            $table->string('day_type', 20)->default('calendar'); // calendar, working
            $table->integer('offset_days')->default(30);
            $table->boolean('is_recurring')->default(true);
            $table->string('recurrence_rule', 40)->nullable();
            $table->unsignedInteger('reminder_days_before')->default(7);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 8. Service Workflow Stages Template
        Schema::create('service_workflow_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('default_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('due_offset_days')->default(7);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 9. Client Service Engagements (Immutable snapshot of selected service & agreed pricing)
        Schema::create('client_engagements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('proposal_id')->nullable()->constrained('proposals')->nullOnDelete();
            $table->foreignId('engagement_letter_id')->nullable()->constrained('engagement_letters')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('service_name');
            $table->string('service_code', 40)->nullable();
            $table->text('scope_of_work')->nullable();
            $table->string('pricing_model', 30)->default('fixed');
            $table->decimal('agreed_fee', 10, 2)->default(0);
            $table->string('billing_frequency', 30)->default('annually');
            $table->decimal('tax_rate', 5, 2)->default(20.00);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_fee', 10, 2)->default(0);
            $table->string('status', 30)->default('draft'); // draft, quoted, pending_signature, active, paused, completed, cancelled
            $table->json('pricing_snapshot')->nullable();
            $table->json('service_snapshot')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'client_id']);
            $table->index(['tenant_id', 'status']);
        });

        // 10. Engagement Document Checklist & Requests
        Schema::create('engagement_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_engagement_id')->constrained('client_engagements')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('document_name');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('requirement_type', 20)->default('mandatory');
            $table->json('accepted_formats')->nullable();
            $table->unsignedInteger('max_file_size_mb')->default(10);
            $table->boolean('allow_multiple')->default(false);
            $table->boolean('requires_verification')->default(true);
            $table->string('status', 30)->default('requested'); // requested, uploaded, verified, rejected, expired
            $table->string('file_path')->nullable();
            $table->date('due_date')->nullable();
            $table->date('expires_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        // 11. Engagement Deadlines (Internal vs Statutory tracked separately)
        Schema::create('engagement_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_engagement_id')->constrained('client_engagements')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('deadline_category', 30)->default('internal_processing');
            $table->date('due_date');
            $table->date('extended_due_date')->nullable();
            $table->string('extension_reason')->nullable();
            $table->string('status', 30)->default('pending'); // pending, in_progress, completed, overdue
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'due_date', 'deadline_category']);
        });

        // 12. In-App Notifications
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('type', 40)->default('info');
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link_url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('engagement_deadlines');
        Schema::dropIfExists('engagement_documents');
        Schema::dropIfExists('client_engagements');
        Schema::dropIfExists('service_workflow_stages');
        Schema::dropIfExists('service_deadlines');
        Schema::dropIfExists('service_document_requirements');
        Schema::dropIfExists('service_pricing_slabs');
        Schema::dropIfExists('tenants');
    }
};
