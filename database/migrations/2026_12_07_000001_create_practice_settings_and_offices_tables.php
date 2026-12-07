<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('legal_entity')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('practice_settings', function (Blueprint $table) {
            $table->id();
            $table->string('practice_name')->default('Bisnoi Practice');
            $table->string('business_type')->default('Limited Company');
            $table->boolean('vat_registered')->default(false);
            $table->string('vat_number')->nullable();
            $table->string('company_number')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('gradient_from')->default('#073B3A');
            $table->string('gradient_to')->default('#0F766E');
            $table->unsignedSmallInteger('gradient_deg')->default(135);
            $table->boolean('use_emojis')->default(true);
            $table->json('emojis')->nullable();
            $table->json('core_values')->nullable();
            $table->timestamp('trial_starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('plan_status')->default('trial');
            $table->unsignedInteger('plan_clients_limit')->default(250);
            $table->boolean('xero_sync_enabled')->default(false);
            $table->unsignedInteger('aml_credits')->default(25);
            $table->json('module_defaults')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('staff')->after('email');
            $table->foreignId('office_id')->nullable()->after('role')->constrained('offices')->nullOnDelete();
            $table->string('job_title')->nullable()->after('office_id');
            $table->string('phone')->nullable()->after('job_title');
            $table->string('avatar_color')->default('#0F766E')->after('phone');
            $table->boolean('is_active')->default(true)->after('avatar_color');
            $table->json('module_overrides')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('module_overrides');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('office_id');
            $table->dropColumn([
                'role',
                'job_title',
                'phone',
                'avatar_color',
                'is_active',
                'module_overrides',
                'last_login_at',
            ]);
        });

        Schema::dropIfExists('practice_settings');
        Schema::dropIfExists('offices');
    }
};
