<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_id')->nullable()->constrained('offices')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('business_type')->default('Limited Company');
            $table->string('company_name');
            $table->string('company_number')->nullable();
            $table->string('vat_number')->nullable();
            $table->string('utr')->nullable();
            $table->string('contact_name');
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('address')->nullable();
            $table->string('turnover_band')->default('Under £90,000');
            $table->decimal('annual_turnover', 14, 2)->nullable();
            $table->date('year_end_date')->nullable();
            $table->date('incorporation_date')->nullable();
            $table->date('confirmation_statement_date')->nullable();
            $table->string('vat_quarter_end')->nullable();
            $table->string('status')->default('prospect');
            $table->string('aml_risk_level')->default('low');
            $table->string('aml_status')->default('pending');
            $table->json('custom_fields')->nullable();
            $table->boolean('portal_enabled')->default(true);
            $table->string('portal_qr_token', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('Compliance');
            $table->text('description')->nullable();
            $table->decimal('default_annual_fee', 10, 2)->default(0);
            $table->string('pricing_type')->default('turnover_scaled');
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type')->default('client');
            $table->string('name');
            $table->string('field_key')->unique();
            $table->string('field_type')->default('text');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_fields');
        Schema::dropIfExists('services');
        Schema::dropIfExists('clients');
    }
};
