<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('practice_settings', function (Blueprint $table) {
            $table->string('contact_email')->nullable()->after('company_number');
            $table->string('contact_phone')->nullable()->after('contact_email');
            $table->string('countdown_label')->nullable()->after('core_values');
            $table->date('countdown_date')->nullable()->after('countdown_label');
            $table->json('quick_notes')->nullable()->after('countdown_date');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('client_subtype')->default('Limited by Shares')->after('business_type');
            $table->string('auth_code')->nullable()->after('company_number');
            $table->boolean('e_reminders')->default(false)->after('auth_code');
            $table->json('sic_codes')->nullable()->after('e_reminders');
            $table->date('engage_date')->nullable()->after('incorporation_date');
            $table->string('marketing_source')->default('default: not set')->after('vat_quarter_end');
            $table->string('trade')->default('default: TBC')->after('marketing_source');
            $table->string('contact_title')->nullable()->after('contact_name');
            $table->string('contact_middle_name')->nullable()->after('contact_title');
            $table->string('contact_surname')->nullable()->after('contact_middle_name');
            $table->json('addresses')->nullable()->after('address');
            $table->json('related_individuals')->nullable()->after('addresses');
            $table->json('related_businesses')->nullable()->after('related_individuals');
            $table->json('services_pricing')->nullable()->after('related_businesses');
            $table->json('catchup_fees')->nullable()->after('services_pricing');
            $table->json('external_systems')->nullable()->after('catchup_fees');
            $table->boolean('terms_accepted')->default(false)->after('external_systems');
            $table->decimal('total_annual_fee', 10, 2)->default(0)->after('annual_turnover');
        });
    }

    public function down(): void
    {
        Schema::table('practice_settings', function (Blueprint $table) {
            $table->dropColumn(['contact_email', 'contact_phone', 'countdown_label', 'countdown_date', 'quick_notes']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'client_subtype', 'auth_code', 'e_reminders', 'sic_codes', 'engage_date',
                'marketing_source', 'trade', 'contact_title', 'contact_middle_name', 'contact_surname',
                'addresses', 'related_individuals', 'related_businesses', 'services_pricing',
                'catchup_fees', 'external_systems', 'terms_accepted', 'total_annual_fee',
            ]);
        });
    }
};
