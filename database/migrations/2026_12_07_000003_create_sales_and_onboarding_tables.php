<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('stage')->default('new');
            $table->decimal('annual_value', 10, 2)->default(0);
            $table->decimal('catchup_value', 10, 2)->default(0);
            $table->unsignedTinyInteger('probability')->default(50);
            $table->date('expected_close_date')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('title');
            $table->string('client_type')->default('Limited company');
            $table->string('turnover_band')->default('Under £90,000');
            $table->decimal('annual_total', 10, 2)->default(0);
            $table->decimal('monthly_total', 10, 2)->default(0);
            $table->decimal('catchup_total', 10, 2)->default(0);
            $table->boolean('include_vat')->default(false);
            $table->string('status')->default('draft');
            $table->json('items')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_by_name')->nullable();
            $table->string('signed_ip')->nullable();
            $table->text('signature_data')->nullable();
            $table->timestamps();
        });

        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('loe');
            $table->string('subject')->nullable();
            $table->longText('content_html');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('engagement_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->nullable()->constrained('proposals')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('type')->default('engagement');
            $table->string('reference')->unique();
            $table->string('title');
            $table->longText('body_html');
            $table->decimal('annual_fee', 10, 2)->default(0);
            $table->decimal('monthly_fee', 10, 2)->default(0);
            $table->string('status')->default('draft');
            $table->string('signing_token', 64)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_by')->nullable();
            $table->string('signed_ip')->nullable();
            $table->text('signature_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_letters');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('proposals');
        Schema::dropIfExists('deals');
    }
};
