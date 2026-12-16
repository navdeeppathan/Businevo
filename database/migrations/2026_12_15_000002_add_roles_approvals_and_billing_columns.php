<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('approval_level')->default(1)->after('role');
            $table->decimal('hourly_cost_rate', 8, 2)->default(35.00)->after('approval_level');
        });

        Schema::table('practice_jobs', function (Blueprint $table) {
            $table->string('approval_status', 30)->default('none')->after('phase');
            $table->foreignId('l1_approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('l1_approved_at')->nullable()->after('l1_approved_by');
            $table->foreignId('l2_approved_by')->nullable()->after('l1_approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('l2_approved_at')->nullable()->after('l2_approved_by');
        });

        Schema::table('time_logs', function (Blueprint $table) {
            $table->boolean('is_invoiced')->default(false)->after('is_billable');
            $table->foreignId('invoice_id')->nullable()->after('is_invoiced')->constrained('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('time_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropColumn('is_invoiced');
        });

        Schema::table('practice_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('l2_approved_by');
            $table->dropConstrainedForeignId('l1_approved_by');
            $table->dropColumn(['approval_status', 'l1_approved_at', 'l2_approved_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['approval_level', 'hourly_cost_rate']);
        });
    }
};
