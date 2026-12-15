<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_notifications', function (Blueprint $table) {
            $table->string('audience', 20)->default('firm')->after('client_id');
            $table->index(['tenant_id', 'audience', 'read_at'], 'app_notif_tenant_aud_read_idx');
            $table->index(['client_id', 'audience', 'read_at'], 'app_notif_client_aud_read_idx');
        });
    }

    public function down(): void
    {
        Schema::table('app_notifications', function (Blueprint $table) {
            $table->dropIndex('app_notif_tenant_aud_read_idx');
            $table->dropIndex('app_notif_client_aud_read_idx');
            $table->dropColumn('audience');
        });
    }
};
