<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('name');
            $table->string('frequency')->default('annual');
            $table->integer('due_offset_days')->default(270);
            $table->boolean('is_active')->default(true);
            $table->json('phases')->nullable();
            $table->json('default_checklists')->nullable();
            $table->timestamps();
        });

        Schema::create('practice_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('workflow_id')->nullable()->constrained('workflows')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('phase')->default('to_do');
            $table->string('priority')->default('normal');
            $table->date('due_date')->nullable();
            $table->unsignedInteger('budget_minutes')->default(120);
            $table->unsignedInteger('logged_minutes')->default(0);
            $table->string('period_label')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_job_id')->constrained('practice_jobs')->cascadeOnDelete();
            $table->string('label');
            $table->boolean('is_completed')->default(false);
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('practice_job_id')->nullable()->constrained('practice_jobs')->nullOnDelete();
            $table->string('description');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->boolean('is_billable')->default(true);
            $table->decimal('hourly_rate', 8, 2)->default(75.00);
            $table->boolean('is_running')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_logs');
        Schema::dropIfExists('job_checklists');
        Schema::dropIfExists('practice_jobs');
        Schema::dropIfExists('workflows');
    }
};
